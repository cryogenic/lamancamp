<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ToyyibPayService
{
    public function mode(): string
    {
        $mode = AppSetting::get('toyyibpay_mode', config('toyyibpay.mode', 'sandbox'));

        return $mode === 'live' ? 'live' : 'sandbox';
    }

    public function credentials(): array
    {
        $mode = $this->mode();
        $settings = config('toyyibpay.'.$mode);

        return [
            'secret' => AppSetting::get('toyyibpay_'.$mode.'_secret', $settings['secret']),
            'category' => AppSetting::get('toyyibpay_'.$mode.'_category', $settings['category']),
            'api_url' => $settings['api_url'],
            'host' => $settings['host'],
        ];
    }

    public function isConfigured(): bool
    {
        $credentials = $this->credentials();

        return filled($credentials['secret']) && filled($credentials['category']);
    }

    public function paymentUrl(string $billCode): string
    {
        return rtrim($this->credentials()['host'], '/').'/'.$billCode;
    }

    /**
     * Create a single combined bill for multiple cart bookings.
     *
     * @param  \Illuminate\Support\Collection|array  $bookings
     * @return array{success: bool, bill_code?: string, message?: string, raw?: string}
     */
    public function createCartBill($bookings): array
    {
        $bookings = collect($bookings);
        if ($bookings->isEmpty()) {
            return ['success' => false, 'message' => __('payment.booking_not_found')];
        }

        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => __('payment.not_configured')];
        }

        $credentials = $this->credentials();
        $first = $bookings->first();
        $reference = $first->reference;
        $total = (float) $bookings->sum(fn ($booking) => $booking->payableAmount());

        $response = $this->post('createBill', [
            'userSecretKey' => $credentials['secret'],
            'categoryCode' => $credentials['category'],
            'billName' => $this->safeText(__('payment.bill_name', ['ref' => $reference]), 30),
            'billDescription' => $this->safeText(__('payment.bill_description_cart', ['count' => $bookings->count()]), 100),
            'billPriceSetting' => 1,
            'billPayorInfo' => 1,
            'billAmount' => (int) round($total * 100),
            'billReturnUrl' => route('payments.return'),
            'billCallbackUrl' => route('payments.callback'),
            'billExternalReferenceNo' => $reference,
            'billTo' => $first->guest_name,
            'billEmail' => $first->guest_email,
            'billPhone' => $this->safePhone($first->guest_phone),
            'billSplitPayment' => 0,
            'billSplitPaymentArgs' => '',
            'billPaymentChannel' => '0',
            'billExpiryDays' => 3,
        ]);

        $data = $response['data'];

        if (is_array($data) && isset($data[0]['BillCode'])) {
            return ['success' => true, 'bill_code' => $data[0]['BillCode'], 'raw' => $response['raw']];
        }

        return ['success' => false, 'message' => $this->errorMessage($response), 'raw' => $response['raw']];
    }

    /**
     * Create a fixed-amount bill and return the BillCode.
     *
     * @return array{success: bool, bill_code?: string, message?: string, raw?: string}
     */
    public function createBill(Booking $booking): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => __('payment.not_configured')];
        }

        $credentials = $this->credentials();
        $reference = $booking->reference;

        $response = $this->post('createBill', [
            'userSecretKey' => $credentials['secret'],
            'categoryCode' => $credentials['category'],
            'billName' => $this->safeText(__('payment.bill_name', ['ref' => $reference]), 30),
            'billDescription' => $this->safeText(__('payment.bill_description', ['site' => $booking->campsite->name, 'lot' => $booking->lot->code]), 100),
            'billPriceSetting' => 1,
            'billPayorInfo' => 1,
            'billAmount' => (int) round($booking->payableAmount() * 100),
            'billReturnUrl' => route('payments.return'),
            'billCallbackUrl' => route('payments.callback'),
            'billExternalReferenceNo' => $reference,
            'billTo' => $booking->guest_name,
            'billEmail' => $booking->guest_email,
            'billPhone' => $this->safePhone($booking->guest_phone),
            'billSplitPayment' => 0,
            'billSplitPaymentArgs' => '',
            'billPaymentChannel' => '0',
            'billExpiryDays' => 3,
        ]);

        $data = $response['data'];

        if (is_array($data) && isset($data[0]['BillCode'])) {
            return ['success' => true, 'bill_code' => $data[0]['BillCode'], 'raw' => $response['raw']];
        }

        return ['success' => false, 'message' => $this->errorMessage($response), 'raw' => $response['raw']];
    }

    /**
     * Validate ToyyibPay callback hash: MD5(secret + status + order_id + refno + "ok").
     */
    public function verifyCallback(Request $request): bool
    {
        $secret = $this->credentials()['secret'];
        $status = (string) $request->input('status', '');
        $orderId = (string) $request->input('order_id', '');
        $refno = (string) $request->input('refno', '');
        $hash = (string) $request->input('hash', '');

        if (! $secret || ! $hash) {
            return false;
        }

        return hash_equals(md5($secret.$status.$orderId.$refno.'ok'), $hash);
    }

    /**
     * Server-side source of truth: fetch bill transactions.
     *
     * @return array{success: bool, transactions: array, message?: string}
     */
    public function getTransactions(string $billCode): array
    {
        $credentials = $this->credentials();

        $response = $this->post('getBillTransactions', [
            'billCode' => $billCode,
            'userSecretKey' => $credentials['secret'],
        ]);

        if (is_array($response['data'])) {
            return ['success' => true, 'transactions' => $response['data']];
        }

        return ['success' => false, 'transactions' => [], 'message' => $this->errorMessage($response)];
    }

    public function isPaid(array $transactions): bool
    {
        foreach ($transactions as $transaction) {
            if (isset($transaction['billpaymentStatus']) && (string) $transaction['billpaymentStatus'] === '1') {
                return true;
            }
        }

        return false;
    }

    private function post(string $endpoint, array $data): array
    {
        $response = Http::asForm()->timeout(20)->post($this->credentials()['api_url'].$endpoint, $data);

        return [
            'status' => $response->status(),
            'raw' => $response->body(),
            'data' => json_decode($response->body(), true),
        ];
    }

    private function errorMessage(array $response): string
    {
        $data = $response['data'];

        if (is_array($data)) {
            $first = $data[0] ?? null;

            return $data['msg'] ?? $data['message']
                ?? (is_array($first) ? ($first['msg'] ?? $first['message'] ?? null) : (is_string($first) ? $first : null))
                ?? __('payment.gateway_error');
        }

        return trim((string) $response['raw']) ?: __('payment.gateway_error');
    }

    private function safeText(string $value, int $max): string
    {
        $value = preg_replace('/[^A-Za-z0-9 _-]/', ' ', $value) ?? '';

        return Str::limit(trim($value), $max, '');
    }

    private function safePhone(?string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        return $phone ?: '0123456789';
    }
}
