<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Booking;
use App\Models\CampLot;
use App\Models\Campsite;
use App\Models\Payment;
use App\Services\ToyyibPayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function create(Campsite $campsite, CampLot $lot)
    {
        if ($campsite->status !== 'published' || $lot->campsite_id !== $campsite->id) {
            abort(404);
        }

        $checkIn = Carbon::parse(request('check_in', now()->addDay()->toDateString()))->startOfDay();
        $checkOut = Carbon::parse(request('check_out', now()->addDays(2)->toDateString()))->startOfDay();

        return view('bookings.create', [
            'campsite' => $campsite,
            'lot' => $lot->load(['category', 'facilities']),
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'nights' => max(1, $checkIn->diffInDays($checkOut)),
            'subtotal' => $lot->price_per_night * max(1, $checkIn->diffInDays($checkOut)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'campsite_id' => ['required', 'exists:campsites,id'],
            'lot_id' => ['required', 'exists:camp_lots,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['required', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $campsite = Campsite::findOrFail($data['campsite_id']);
        $lot = CampLot::findOrFail($data['lot_id']);

        if ($campsite->status !== 'published' || $lot->campsite_id !== $campsite->id || $lot->status !== 'active') {
            abort(422, __('booking.unavailable'));
        }

        if ((int) $data['guests'] > $lot->capacity) {
            return back()->withInput()->with('error', __('booking.too_many_guests'));
        }

        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();
        $nights = $checkIn->diffInDays($checkOut);

        $available = CampLot::whereKey($lot->id)
            ->availableBetween($checkIn->toDateString(), $checkOut->toDateString())
            ->exists();

        if (! $available) {
            return back()->withInput()->with('error', __('booking.unavailable'));
        }

        $subtotal = $nights * (float) $lot->price_per_night;
        $deposit = (float) $lot->deposit_amount;
        $feePercent = (float) AppSetting::get('platform_fee_percent', 0);
        $feeFixed = (float) AppSetting::get('platform_fee_fixed', 0);
        $fees = round($subtotal * $feePercent / 100 + $feeFixed, 2);

        $booking = DB::transaction(function () use ($data, $campsite, $lot, $checkIn, $checkOut, $nights, $subtotal, $deposit, $fees) {
            return Booking::create([
                'reference' => 'LC-'.strtoupper(Str::random(8)),
                'campsite_id' => $campsite->id,
                'camp_lot_id' => $lot->id,
                'user_id' => auth()->id(),
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'guests' => $data['guests'],
                'subtotal' => $subtotal,
                'deposit' => $deposit,
                'fees' => $fees,
                'total' => $subtotal + $deposit + $fees,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('booking.created'));
    }

    public function show(Booking $booking)
    {
        if ($booking->user_id !== auth()->id() && ! auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        return view('bookings.show', [
            'booking' => $booking->load(['campsite', 'lot', 'payments']),
            'gateway' => new ToyyibPayService,
        ]);
    }

    public function pay(Booking $booking, ToyyibPayService $gateway)
    {
        if ($booking->user_id !== auth()->id() && ! auth()->user()->isSuperAdmin()) {
            abort(403);
        }

        if ($booking->isPaid()) {
            return redirect()->route('bookings.show', $booking);
        }

        $result = $gateway->createBill($booking);

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        $booking->update(['toyyibpay_bill_code' => $result['bill_code']]);

        Payment::updateOrCreate(
            ['bill_code' => $result['bill_code']],
            ['booking_id' => $booking->id, 'amount' => $booking->total, 'status' => 'pending']
        );

        return redirect()->away($gateway->paymentUrl($result['bill_code']));
    }
}
