<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\CampLotCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $campsite = view()->shared('currentCampsite');

        return view('owner.categories.index', [
            'campsite' => $campsite,
            'categories' => $campsite->categories,
        ]);
    }

    public function store(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $data = $this->validateData($request);
        $data['sort_order'] = ($campsite->categories()->max('sort_order') ?? 0) + 1;
        $campsite->categories()->create($data);

        return back()->with('success', __('common.saved'));
    }

    public function edit(CampLotCategory $category)
    {
        $this->ensureOwnership($category);

        return view('owner.categories.edit', compact('category'));
    }

    public function update(Request $request, CampLotCategory $category)
    {
        $this->ensureOwnership($category);
        $category->update($this->validateData($request));

        return redirect()->route('owner.categories.index')->with('success', __('common.saved'));
    }

    public function destroy(CampLotCategory $category)
    {
        $this->ensureOwnership($category);
        $category->delete();

        return back()->with('success', __('common.deleted'));
    }

    public function reorder(Request $request)
    {
        $campsite = view()->shared('currentCampsite');
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        foreach (array_values($ids) as $index => $id) {
            CampLotCategory::where('id', $id)->where('campsite_id', $campsite->id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['ok' => true]);
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:80'],
            'name_ms' => ['nullable', 'string', 'max:80'],
            'description_en' => ['nullable', 'string'],
            'description_ms' => ['nullable', 'string'],
        ]);

        return $data;
    }

    private function ensureOwnership(CampLotCategory $category): void
    {
        if ($category->campsite_id !== view()->shared('currentCampsite')->id) {
            abort(404);
        }
    }
}
