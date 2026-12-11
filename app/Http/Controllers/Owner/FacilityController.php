<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\FacilityIcons;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FacilityController extends Controller
{
    public function index()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.facilities.index', [
            'campsite' => $campsite,
            'facilities' => Facility::availableFor($campsite)->withCount('lots')->orderBy('sort_order')->orderBy('name_en')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $data = $this->validateData($request);
        $data['sort_order'] = ($campsite->facilities()->max('sort_order') ?? 0) + 1;
        $campsite->facilities()->create($data);

        return back()->with('success', __('common.saved'));
    }

    public function edit(Facility $facility)
    {
        $this->ensureOwnership($facility);

        return view('owner.facilities.edit', compact('facility'));
    }

    public function update(Request $request, Facility $facility)
    {
        $this->ensureOwnership($facility);
        $facility->update($this->validateData($request));

        return redirect()->route('owner.facilities.index')->with('success', __('common.saved'));
    }

    public function destroy(Facility $facility)
    {
        $this->ensureOwnership($facility);
        $facility->delete();

        return back()->with('success', __('common.deleted'));
    }

    public function reorder(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        foreach (array_values($ids) as $index => $id) {
            Facility::where('id', $id)->where('campsite_id', $campsite->id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['ok' => true]);
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:80'],
            'name_ms' => ['nullable', 'string', 'max:80'],
            'icon' => ['nullable', 'string', Rule::in(FacilityIcons::keys())],
        ]);

        return $data;
    }

    private function ensureOwnership(Facility $facility): void
    {
        if ($facility->campsite_id !== view()->shared('currentCampsite')->id) {
            abort(404);
        }
    }
}
