<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Campsite;
use App\Models\CampsiteMembership;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'owners' => User::where('role', 'owner')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'campsites' => Campsite::count(),
            'published' => Campsite::where('status', 'published')->count(),
            'revoked' => CampsiteMembership::where('status', 'revoked')->count(),
            'bookings' => Booking::count(),
            'paidBookings' => Booking::where('payment_status', 'paid')->count(),
            'revenue' => Booking::where('payment_status', 'paid')->sum('total'),
            'recentBookings' => Booking::with(['campsite', 'lot', 'user'])->latest()->take(8)->get(),
            'recentCampsites' => Campsite::with('owner')->latest()->take(6)->get(),
        ]);
    }
}
