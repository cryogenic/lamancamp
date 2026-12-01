<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\CampLot;
use App\Models\Facility;
use Illuminate\Http\Request;

class LotController extends Controller
{
    public function index()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.index', [
            'campsite' => $campsite,
            'lots' => $campsite->lots()->with(['category', 'facilities'])->get(),
        ]);
    }

    public function create()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.form', [
            'lot' => new CampLot,
            'campsite' => $campsite,
            'categories' => $campsite->categories,
            'facilities' => Facility::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $lot = view()->shared('currentCampsite')->lots()->create($data);
        $lot->facilities()->sync($request->input('facilities', []));

        return redirect()->route('owner.lots.index')->with('success', __('common.saved'));
    }

    public function edit(CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.form', [
            'lot' => $lot->load('facilities'),
            'campsite' => $campsite,
            'categories' => $campsite->categories,
            'facilities' => Facility::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $lot->update($this->validateData($request));
        $lot->facilities()->sync($request->input('facilities', []));

        return redirect()->route('owner.lots.index')->with('success', __('common.saved'));
    }

    public function destroy(CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $lot->delete();

        return back()->with('success', __('common.deleted'));
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'exists:camp_lot_categories,id'],
            'code' => ['required', 'string', 'max:30'],
            'name_en' => ['required', 'string', 'max:100'],
            'name_ms' => ['nullable', 'string', 'max:100'],
            'description_en' => ['nullable', 'string'],
            'description_ms' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'size_sqm' => ['nullable', 'string', 'max:30'],
            'shape' => ['required', 'in:rect,polygon'],
            'status' => ['required', 'in:active,maintenance'],
            'sort_order' => ['nullable', 'integer'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['exists:facilities,id'],
        ]);

        $data['deposit_amount'] ??= 0;
        $data['sort_order'] ??= 0;

        return $data;
    }

    private function ensureOwnership(CampLot $lot): void
    {
        if ($lot->campsite_id !== view()->shared('currentCampsite')->id) {
            abort(404);
        }
    }
}
