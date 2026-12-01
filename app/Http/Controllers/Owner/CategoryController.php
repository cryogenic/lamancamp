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
        $data = $this->validateData($request);
        view()->shared('currentCampsite')->categories()->create($data);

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

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:80'],
            'name_ms' => ['nullable', 'string', 'max:80'],
            'description_en' => ['nullable', 'string'],
            'description_ms' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $data['sort_order'] ??= 0;

        return $data;
    }

    private function ensureOwnership(CampLotCategory $category): void
    {
        if ($category->campsite_id !== view()->shared('currentCampsite')->id) {
            abort(404);
        }
    }
}
