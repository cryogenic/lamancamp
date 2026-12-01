<?php

namespace App\Http\Controllers;

use App\Models\Campsite;
use App\Models\Facility;

class CampsiteController extends Controller
{
    public function show(Campsite $campsite)
    {
        if ($campsite->status !== 'published' && ! (auth()->check() && auth()->user()->canAccessCampsite($campsite))) {
            abort(404);
        }

        $lots = $campsite->lots()->with(['category', 'facilities'])->get();

        return view('campsites.show', [
            'campsite' => $campsite->load('images'),
            'lots' => $lots,
            'categories' => $campsite->categories,
            'facilities' => Facility::orderBy('sort_order')->get(),
        ]);
    }
}
