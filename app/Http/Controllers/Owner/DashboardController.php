<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Campsite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function select(Request $request)
    {
        $ownerId = session('impersonated_owner_id') ?: auth()->id();
        $campsites = Campsite::where('owner_id', $ownerId)->get();

        if ($campsites->count() === 1) {
            return redirect()->route('owner.dashboard', ['campsite' => $campsites->first()->slug]);
        }

        return view('owner.select', compact('campsites'));
    }

    public function index(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $bookings = $campsite->bookings()->with(['lot', 'user'])->latest()->take(8)->get();
        $paid = $campsite->bookings()->whereIn('payment_status', ['paid', 'deposit_paid']);

        return view('owner.dashboard', [
            'lotsCount' => $campsite->lots()->count(),
            'activeLots' => $campsite->lots()->where('status', 'active')->count(),
            'bookingsCount' => $campsite->bookings()->count(),
            'upcoming' => $campsite->bookings()->whereIn('status', ['confirmed', 'checked_in'])->where('check_out', '>=', now())->count(),
            'revenue' => (float) (clone $paid)->sum(DB::raw('CASE WHEN paid_amount > 0 THEN paid_amount ELSE total END')),
            'bookings' => $bookings,
            'categories' => $campsite->categories,
        ]);
    }
}
