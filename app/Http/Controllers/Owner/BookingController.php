<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.bookings', [
            'campsite' => $campsite,
            'bookings' => $campsite->bookings()->with(['lot', 'user'])->latest()->get(),
        ]);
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
}
