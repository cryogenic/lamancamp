<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CampLot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $monthInput = $request->input('month', now()->month);
        $yearInput = $request->input('year', now()->year);

        if (is_string($monthInput) && str_contains($monthInput, '-')) {
            [$yearPart, $monthPart] = explode('-', $monthInput, 2);
            $yearInput = $yearPart;
            $monthInput = $monthPart;
        }

        $selectedMonth = max(1, min(12, (int) $monthInput));
        $selectedYear = (int) $yearInput;
        $calendarMonth = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();

        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'date_desc');

        $query = $campsite->bookings()->with(['lot', 'user']);

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', '%'.$search.'%')
                    ->orWhere('guest_name', 'like', '%'.$search.'%')
                    ->orWhere('guest_email', 'like', '%'.$search.'%')
                    ->orWhereHas('lot', function ($lotQuery) use ($search) {
                        $lotQuery->where('code', 'like', '%'.$search.'%')
                            ->orWhere('name', 'like', '%'.$search.'%');
                    });
            });
        }

        switch ($sort) {
            case 'date_asc':
                $query->orderBy('check_in')->orderBy('check_out');
                break;
            case 'status':
                $query->orderBy('status')->orderBy('check_in');
                break;
            case 'name':
                $query->orderBy('guest_name')->orderBy('check_in');
                break;
            case 'reference':
                $query->orderBy('reference');
                break;
            case 'email':
                $query->orderBy('guest_email');
                break;
            default:
                $query->orderByDesc('check_in')->orderByDesc('created_at');
                break;
        }

        return view('owner.bookings', [
            'campsite' => $campsite,
            'bookings' => $query->get(),
            'lots' => $campsite->lots()->where('status', 'active')->orderBy('sort_order')->get(),
            'calendarMonth' => $calendarMonth,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function store(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $data = $request->validate([
            'lot_id' => ['required', 'exists:camp_lots,id'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['required', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:pending_payment,confirmed,checked_in,completed'],
            'payment_status' => ['required', 'in:unpaid,deposit_paid,paid'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $lot = $campsite->lots()->where('status', 'active')->find($data['lot_id']);

        if (! $lot) {
            return back()->withInput()->with('error', __('booking.unavailable'));
        }

        if ((int) $data['guests'] > $lot->capacity) {
            return back()->withInput()->with('error', __('booking.too_many_guests'));
        }

        $checkIn = Carbon::parse($data['check_in'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out'])->startOfDay();
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $available = CampLot::whereKey($lot->id)
            ->availableBetween($checkIn->toDateString(), $checkOut->toDateString())
            ->exists();

        if (! $available) {
            return back()->withInput()->with('error', __('booking.unavailable'));
        }

        $subtotal = $nights * (float) $lot->price_per_night;
        $deposit = $request->filled('deposit')
            ? round((float) $data['deposit'], 2)
            : $campsite->depositAmountFor($lot, $subtotal);
        $fees = 0.0;
        $total = $campsite->totalFor($lot, $subtotal, $fees, $deposit);

        $paymentStatus = $data['payment_status'];
        if ($paymentStatus === 'deposit_paid') {
            $paymentOption = 'deposit';
            $payableAmount = min($total, $deposit);
            $paidAmount = $payableAmount;
        } elseif ($paymentStatus === 'paid') {
            $paymentOption = 'full';
            $payableAmount = $total;
            $paidAmount = $total;
        } else {
            $paymentOption = 'full';
            $payableAmount = $total;
            $paidAmount = 0.0;
        }

        $booking = DB::transaction(function () use ($data, $campsite, $lot, $checkIn, $checkOut, $nights, $subtotal, $deposit, $fees, $total, $paymentStatus, $paymentOption, $payableAmount, $paidAmount) {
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
                'status' => $data['status'],
                'payment_status' => $paymentStatus,
                'payment_option' => $paymentOption,
                'payable_amount' => $payableAmount,
                'paid_amount' => $paidAmount,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'manual_booking_created',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'description' => 'Created manual booking '.$booking->reference.' for '.$lot->code,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('owner.bookings.index', ['month' => $checkIn->month, 'year' => $checkIn->year])
            ->with('success', __('owner.manual_booking_created', ['reference' => $booking->reference]));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $campsite = view()->shared('currentCampsite');

        if ($booking->campsite_id !== $campsite->id) {
            abort(404);
        }

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,checked_in,completed,cancelled,refunded'],
        ]);

        $booking->update(['status' => $data['status']]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'booking_status_changed',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'description' => 'Status set to '.$data['status'],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }

    public function markPaid(Request $request, Booking $booking)
    {
        $campsite = view()->shared('currentCampsite');

        if ($booking->campsite_id !== $campsite->id) {
            abort(404);
        }

        $booking->update([
            'payment_status' => 'paid',
            'paid_amount' => $booking->total,
            'payable_amount' => $booking->total,
            'status' => $booking->status === 'pending_payment' ? 'confirmed' : $booking->status,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'booking_marked_paid',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'description' => 'Marked booking '.$booking->reference.' as paid in full',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }
}