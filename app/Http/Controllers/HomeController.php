<?php

namespace App\Http\Controllers;

use App\Models\Campsite;

class HomeController extends Controller
{
    public function index()
    {
        $campsites = Campsite::with(['owner', 'publishedLots', 'images'])
            ->published()
            ->latest()
            ->get();

        return view('home', [
            'campsites' => $campsites,
            'totalLots' => $campsites->sum(fn ($c) => $c->publishedLots->count()),
            'totalOwners' => $campsites->pluck('owner_id')->unique()->count(),
        ]);
    }
}
