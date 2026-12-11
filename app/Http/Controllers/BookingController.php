<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Booking;
use App\Models\CampLot;
use App\Models\Campsite;
use App\Models\Payment;
use App\Services\ToyyibPayService;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $nights = max(1, $checkIn->diffInDays($checkOut));
        $subtotal = $lot->price_per_night * $nights;
        $deposit = $campsite->depositAmountFor($lot, $subtotal);
        $total = $campsite->totalFor($lot, $subtotal);

        return view('bookings.create', [
            'campsite' => $campsite,
            'lot' => $lot->load(['category', 'facilities']),
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'nights' => $nights,
            'subtotal' => $subtotal,
            'deposit' => $deposit,
            'total' => $total,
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
            'payment_option' => ['nullable', 'in:full,deposit'],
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
        $deposit = $campsite->depositAmountFor($lot, $subtotal);
        $feePercent = (float) AppSetting::get('platform_fee_percent', 0);
        $feeFixed = (float) AppSetting::get('platform_fee_fixed', 0);
        $fees = round($subtotal * $feePercent / 100 + $feeFixed, 2);
        $total = $campsite->totalFor($lot, $subtotal, $fees);

        $paymentOption = ($data['payment_option'] ?? 'full') === 'deposit' && $campsite->allowsDepositChoice($lot)
            ? 'deposit'
            : 'full';
        $payableAmount = $paymentOption === 'deposit'
            ? min($total, round($deposit + $fees, 2))
            : $total;

        $booking = DB::transaction(function () use ($data, $campsite, $lot, $checkIn, $checkOut, $nights, $subtotal, $deposit, $fees, $total, $paymentOption, $payableAmount) {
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
                'total' => $total,
                'payment_option' => $paymentOption,
                'payable_amount' => $payableAmount,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return redirect()->route('bookings.show', $booking)->with('success', __('booking.created'));
    }

    public function show(Booking $booking)
    {
        $user = auth()->user();

        if ($booking->user_id !== $user->id
            && ! $user->isSuperAdmin()
            && ! ($user->isOwner() && $user->canAccessCampsite($booking->campsite))) {
            abort(403);
        }

        return view('bookings.show', [
            'booking' => $booking->load(['campsite', 'lot', 'payments']),
            'gateway' => new ToyyibPayService,
        ]);
    }

    public function receipt(Booking $booking)
    {
        $user = auth()->user();

        if ($booking->user_id !== $user->id
            && ! $user->isSuperAdmin()
            && ! ($user->isOwner() && $user->canAccessCampsite($booking->campsite))) {
            abort(403);
        }

        if (! $booking->isPaid()) {
            abort(404);
        }

        $booking->load(['campsite', 'lot', 'payments']);
        $payment = $booking->payments->where('status', 'paid')->sortByDesc('paid_at')->first()
            ?? $booking->payments->first();

        $logoPath = public_path('assets/brand/logo.jfif');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        return Pdf::loadView('bookings.receipt-pdf', [
            'booking' => $booking,
            'payment' => $payment,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4')->download('receipt-'.$booking->reference.'.pdf');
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
