<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CampLot;
use App\Models\Campsite;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\ToyyibPayService;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function index()
    {
        $items = $this->items();
        $lots = collect();
        foreach ($items as $item) {
            $lots->push(CampLot::with('campsite', 'category')->find($item['lot_id']));
        }

        return view('cart.index', [
            'items' => $items,
            'lots' => $lots,
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'campsite_id' => ['required', 'exists:campsites,id'],
            'lot_id' => ['required', 'exists:camp_lots,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
        ]);

        $campsite = Campsite::findOrFail($data['campsite_id']);
        $lot = CampLot::findOrFail($data['lot_id']);
        if ($lot->campsite_id !== $campsite->id || $lot->status !== 'active') {
            return back()->with('error', __('booking.unavailable'));
        }
        if ((int) $data['guests'] > $lot->capacity) {
            return back()->with('error', __('booking.too_many_guests'));
        }

        $checkIn = Carbon::parse($data['check_in'])->toDateString();
        $checkOut = Carbon::parse($data['check_out'])->toDateString();
        $available = CampLot::whereKey($lot->id)->availableBetween($checkIn, $checkOut)->exists();
        if (! $available) {
            return back()->with('error', __('booking.unavailable'));
        }

        $cart = session()->get('cart', []);
        $cart[] = [
            'campsite_id' => $campsite->id,
            'lot_id' => $lot->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => (int) $data['guests'],
        ];
        session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', __('cart.added'));
    }

    public function update(Request $request, int $index)
    {
        $cart = session()->get('cart', []);
        if (! isset($cart[$index])) {
            abort(404);
        }

        $data = $request->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
        ]);

        $lot = CampLot::findOrFail($cart[$index]['lot_id']);
        if ((int) $data['guests'] > $lot->capacity) {
            return back()->with('error', __('booking.too_many_guests'));
        }
        $checkIn = Carbon::parse($data['check_in'])->toDateString();
        $checkOut = Carbon::parse($data['check_out'])->toDateString();
        $available = CampLot::whereKey($lot->id)->availableBetween($checkIn, $checkOut)->exists();
        if (! $available) {
            return back()->with('error', __('booking.unavailable'));
        }

        $cart[$index]['check_in'] = $checkIn;
        $cart[$index]['check_out'] = $checkOut;
        $cart[$index]['guests'] = (int) $data['guests'];
        session()->put('cart', $cart);

        return back()->with('success', __('common.saved'));
    }

    public function remove(int $index)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$index])) {
            array_splice($cart, $index, 1);
            session()->put('cart', array_values($cart));
        }

        return back()->with('success', __('common.deleted'));
    }

    public function clear()
    {
        session()->forget('cart');

        return back()->with('success', __('common.deleted'));
    }

    public function checkout(Request $request)
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', __('cart.empty'));
        }

        $checkoutData = $request->validate([
            'payment_option' => ['nullable', 'in:full,deposit'],
        ]);
        $requestedOption = $checkoutData['payment_option'] ?? 'full';

        $user = $request->user();
        $created = [];

        foreach ($cart as $item) {
            $campsite = Campsite::findOrFail($item['campsite_id']);
            $lot = CampLot::findOrFail($item['lot_id']);

            if ($campsite->status !== 'published' || $lot->campsite_id !== $campsite->id || $lot->status !== 'active') {
                return back()->with('error', __('booking.unavailable'));
            }
            if ((int) $item['guests'] > $lot->capacity) {
                return back()->with('error', __('booking.too_many_guests'));
            }

            $checkIn = Carbon::parse($item['check_in'])->startOfDay();
            $checkOut = Carbon::parse($item['check_out'])->startOfDay();
            $nights = $checkIn->diffInDays($checkOut);
            if ($nights < 1) {
                return back()->with('error', __('booking.unavailable'));
            }

            $available = CampLot::whereKey($lot->id)
                ->availableBetween($checkIn->toDateString(), $checkOut->toDateString())
                ->exists();
            if (! $available) {
                return back()->with('error', __('booking.unavailable'));
            }

            $subtotal = $nights * (float) $lot->price_per_night;
            $deposit = $campsite->depositAmountFor($lot, $subtotal);
            $feePercent = (float) \App\Models\AppSetting::get('platform_fee_percent', 0);
            $feeFixed = (float) \App\Models\AppSetting::get('platform_fee_fixed', 0);
            $fees = round($subtotal * $feePercent / 100 + $feeFixed, 2);
            $total = $campsite->totalFor($lot, $subtotal, $fees);

            $paymentOption = $requestedOption === 'deposit' && $campsite->allowsDepositChoice($lot)
                ? 'deposit'
                : 'full';
            $payableAmount = $paymentOption === 'deposit'
                ? min($total, round($deposit + $fees, 2))
                : $total;

            $booking = \Illuminate\Support\Facades\DB::transaction(function () use ($item, $campsite, $lot, $checkIn, $checkOut, $nights, $subtotal, $deposit, $fees, $total, $paymentOption, $payableAmount, $user) {
                return Booking::create([
                    'reference' => 'LC-'.strtoupper(Str::random(8)),
                    'campsite_id' => $campsite->id,
                    'camp_lot_id' => $lot->id,
                    'user_id' => $user->id,
                    'guest_name' => $user->name,
                    'guest_email' => $user->email,
                    'guest_phone' => $user->phone,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'nights' => $nights,
                    'guests' => $item['guests'],
                    'subtotal' => $subtotal,
                    'deposit' => $deposit,
                    'fees' => $fees,
                    'total' => $total,
                    'payment_option' => $paymentOption,
                    'payable_amount' => $payableAmount,
                    'paid_amount' => 0,
                    'notes' => null,
                ]);
            });

            $created[] = $booking->id;
        }

        session()->forget('cart');
        session()->put('last_checkout_bookings', $created);

        return redirect()->route('cart.success');
    }

    public function success()
    {
        $ids = session()->get('last_checkout_bookings', []);
        $bookings = Booking::with(['campsite', 'lot'])->whereIn('id', $ids)->where('user_id', auth()->id())->get();

        return view('cart.success', [
            'bookings' => $bookings,
            'gateway' => new ToyyibPayService,
        ]);
    }

    public function pay(Request $request, ToyyibPayService $gateway)
    {
        $ids = session()->get('last_checkout_bookings', []);
        $bookings = Booking::with(['campsite', 'lot'])->whereIn('id', $ids)->where('user_id', $request->user()->id)->get();

        if ($bookings->isEmpty()) {
            return redirect()->route('cart.index')->with('error', __('cart.empty'));
        }

        if ($bookings->every(fn ($booking) => $booking->isPaid())) {
            return redirect()->route('cart.success');
        }

        $billCode = $bookings->first()->toyyibpay_bill_code;

        if (! $billCode) {
            $result = $gateway->createCartBill($bookings);

            if (! $result['success']) {
                return redirect()->route('cart.success')->with('error', $result['message']);
            }

            $billCode = $result['bill_code'];

            foreach ($bookings as $booking) {
                $booking->update(['toyyibpay_bill_code' => $billCode]);
            }

            Payment::updateOrCreate(
                ['bill_code' => $billCode],
                [
                    'booking_id' => $bookings->first()->id,
                    'amount' => $bookings->sum(fn ($booking) => $booking->payableAmount()),
                    'status' => 'pending',
                ]
            );
        }

        return redirect()->away($gateway->paymentUrl($billCode));
    }

    private function items(): array
    {
        return session()->get('cart', []);
    }
}
