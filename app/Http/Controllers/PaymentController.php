<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ToyyibPayService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function return(Request $request, ToyyibPayService $gateway)
    {
        $booking = $this->findBooking($request);

        if (! $booking) {
            return redirect()->route('home')->with('error', __('payment.booking_not_found'));
        }

        if ((string) $request->input('status_id') === '1') {
            $this->confirmFromGateway($booking, $gateway);
        }

        return redirect()->route('bookings.show', $booking)->with('success', __('payment.status_checked'));
    }

    public function callback(Request $request, ToyyibPayService $gateway)
    {
        if (! $gateway->verifyCallback($request)) {
            AuditLog::create([
                'action' => 'toyyibpay_invalid_callback',
                'description' => 'Invalid callback hash',
                'meta' => $request->except(['hash']),
                'ip' => $request->ip(),
            ]);

            return response(__('payment.invalid_callback'), 400);
        }

        $booking = $this->findBooking($request);

        if (! $booking) {
            return response(__('payment.booking_not_found'), 404);
        }

        $this->confirmFromGateway($booking, $gateway, $request->all());

        return response('OK', 200);
    }

    public function checkStatus(Booking $booking, ToyyibPayService $gateway)
    {
        if ($booking->user_id !== auth()->id() && ! auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        if (! $booking->toyyibpay_bill_code) {
            return back()->with('error', __('payment.no_bill'));
        }

        $this->confirmFromGateway($booking, $gateway);

        return back()->with('success', __('payment.status_checked'));
    }

    private function findBooking(Request $request): ?Booking
    {
        $reference = $request->input('order_id');
        $billCode = $request->input('billcode') ?: $request->input('billCode');

        if ($reference) {
            $booking = Booking::where('reference', $reference)->first();
            if ($booking) {
                return $booking;
            }
        }

        return $billCode ? Booking::where('toyyibpay_bill_code', $billCode)->first() : null;
    }

    private function confirmFromGateway(Booking $booking, ToyyibPayService $gateway, array $payload = []): void
    {
        if (! $booking->toyyibpay_bill_code) {
            return;
        }

        $bookings = Booking::where('toyyibpay_bill_code', $booking->toyyibpay_bill_code)
            ->where('user_id', $booking->user_id)
            ->get();

        if ($bookings->isEmpty() || $bookings->every(fn ($item) => $item->isPaid())) {
            return;
        }

        $result = $gateway->getTransactions($booking->toyyibpay_bill_code);

        if (! $result['success'] || ! $gateway->isPaid($result['transactions'])) {
            return;
        }

        $refno = $result['transactions'][0]['billpaymentInvoiceNo'] ?? null;

        foreach ($bookings as $item) {
            if ($item->isPaid()) {
                continue;
            }

            $paidAmount = $item->payableAmount();
            $isDepositOnly = $item->payment_option === 'deposit' && $paidAmount < (float) $item->total;

            $item->update([
                'payment_status' => $isDepositOnly ? 'deposit_paid' : 'paid',
                'paid_amount' => $paidAmount,
                'status' => 'confirmed',
                'toyyibpay_refno' => $refno,
            ]);

            AuditLog::create([
                'actor_id' => $item->user_id,
                'action' => 'payment_confirmed',
                'subject_type' => Booking::class,
                'subject_id' => $item->id,
                'description' => 'Payment confirmed for '.$item->reference,
                'meta' => ['bill_code' => $item->toyyibpay_bill_code],
            ]);
        }

        Payment::updateOrCreate(
            ['bill_code' => $booking->toyyibpay_bill_code],
            [
                'booking_id' => $bookings->first()->id,
                'reference' => $refno,
                'amount' => $bookings->sum(fn ($item) => $item->payableAmount()),
                'status' => 'paid',
                'payload' => $payload ?: $result['transactions'],
                'paid_at' => now(),
            ]
        );
    }
}
