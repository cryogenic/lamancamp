<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CampLot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MapController extends Controller
{
    public function edit()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.map', [
            'campsite' => $campsite,
            'lots' => $campsite->lots()->orderBy('sort_order')->get(),
            'planUrl' => $campsite->plan_path ? asset('storage/'.ltrim($campsite->plan_path, '/')) : null,
        ]);
    }

    public function uploadPlan(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $data = $request->validate([
            'plan' => ['required', 'file', 'mimes:jpg,jpeg,png,svg,webp', 'max:8192'],
        ]);

        $file = $data['plan'];
        $path = $file->storeAs('plans/'.$campsite->id, 'plan-'.time().'.'.$file->getClientOriginalExtension(), 'local');

        $dimensions = @getimagesize($file->getRealPath());

        $campsite->update([
            'plan_path' => $path,
            'plan_width' => $dimensions[0] ?? null,
            'plan_height' => $dimensions[1] ?? null,
            'plan_version' => $campsite->plan_version + 1,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'plan_uploaded',
            'subject_type' => $campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Uploaded site plan v'.$campsite->plan_version,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('map.uploaded'));
    }

    public function saveLots(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $lots = $request->input('lots');
        if (is_string($lots)) {
            $lots = json_decode($lots, true);
        }

        if (! is_array($lots)) {
            return back()->withErrors(['lots' => __('map.invalid_lots')])->withInput();
        }

        $request->merge(['lots' => $lots]);

        $data = $request->validate([
            'lots' => ['array'],
            'lots.*.id' => ['required', 'integer'],
            'lots.*.shape' => ['required', 'in:rect,polygon,circle'],
            'lots.*.color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'lots.*.coordinates' => ['required', 'array'],
        ]);

        foreach ($data['lots'] as $item) {
            CampLot::where('id', $item['id'])
                ->where('campsite_id', $campsite->id)
                ->update([
                    'shape' => $item['shape'],
                    'color' => strtoupper($item['color'] ?? '#C09030'),
                    'coordinates' => $item['coordinates'],
                ]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'map_lots_saved',
            'subject_type' => $campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Saved '.count($data['lots']).' lot overlays',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('map.saved'));
    }
}
