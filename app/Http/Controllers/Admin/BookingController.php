<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with(['campsite', 'lot', 'user'])->latest()->take(200)->get();

        return view('admin.bookings', compact('bookings'));
    }
}
