<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\CampLot;
use App\Models\CampLotBlock;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LotController extends Controller
{
    public function index()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.index', [
            'campsite' => $campsite,
            'lots' => $campsite->lots()->with(['category', 'facilities'])->withCount('blocks')->get(),
        ]);
    }

    public function create()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.form', [
            'lot' => new CampLot,
            'campsite' => $campsite,
            'categories' => $campsite->categories,
            'facilities' => Facility::availableFor($campsite)->orderBy('sort_order')->orderBy('name_en')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $data = $this->validateData($request);
        $data['sort_order'] = ($campsite->lots()->max('sort_order') ?? 0) + 1;
        $lot = $campsite->lots()->create($data);
        $lot->facilities()->sync($request->input('facilities', []));

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $path = $file->storeAs('lots/'.$campsite->id, uniqid('lot_').'.'.$file->getClientOriginalExtension(), 'public');
            $lot->update(['photo_path' => $path]);
        }

        return redirect()->route('owner.lots.index')->with('success', __('common.saved'));
    }

    public function edit(CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $campsite = view()->shared('currentCampsite');

        return view('owner.lots.form', [
            'lot' => $lot->load(['facilities', 'blocks']),
            'campsite' => $campsite,
            'categories' => $campsite->categories,
            'facilities' => Facility::availableFor($campsite)->orderBy('sort_order')->orderBy('name_en')->get(),
        ]);
    }

    public function update(Request $request, CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $campsite = view()->shared('currentCampsite');
        $lot->update($this->validateData($request));
        $lot->facilities()->sync($request->input('facilities', []));

        if ($request->hasFile('photo')) {
            if ($lot->photo_path) {
                Storage::disk('public')->delete($lot->photo_path);
            }
            $file = $request->file('photo');
            $path = $file->storeAs('lots/'.$campsite->id, uniqid('lot_').'.'.$file->getClientOriginalExtension(), 'public');
            $lot->update(['photo_path' => $path]);
        }

        return redirect()->route('owner.lots.index')->with('success', __('common.saved'));
    }

    public function destroy(CampLot $lot)
    {
        $this->ensureOwnership($lot);
        if ($lot->photo_path) {
            Storage::disk('public')->delete($lot->photo_path);
        }
        $lot->delete();

        return back()->with('success', __('common.deleted'));
    }

    public function toggle(CampLot $lot)
    {
        $this->ensureOwnership($lot);
        $lot->update(['status' => $lot->status === 'active' ? 'maintenance' : 'active']);

        return back()->with('success', __('common.saved'));
    }

    public function storeBlock(Request $request, CampLot $lot)
    {
        $this->ensureOwnership($lot);

        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        $lot->blocks()->create($data);

        return back()->with('success', __('owner.block_saved'));
    }

    public function destroyBlock(CampLot $lot, CampLotBlock $block)
    {
        $this->ensureOwnership($lot);
        if ($block->camp_lot_id !== $lot->id) {
            abort(404);
        }
        $block->delete();

        return back()->with('success', __('common.deleted'));
    }

    public function reorder(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        foreach (array_values($ids) as $index => $id) {
            CampLot::where('id', $id)->where('campsite_id', $campsite->id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['ok' => true]);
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
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['exists:facilities,id'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $data['deposit_amount'] ??= 0;
        unset($data['photo']);

        return $data;
    }

    private function ensureOwnership(CampLot $lot): void
    {
        if ($lot->campsite_id !== view()->shared('currentCampsite')->id) {
            abort(404);
        }
    }
}
