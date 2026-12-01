<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CampsiteImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CampsiteController extends Controller
{
    public function edit()
    {
        return view('owner.campsite', [
            'campsite' => view()->shared('currentCampsite')->load('images'),
        ]);
    }

    public function update(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', 'unique:campsites,slug,'.$campsite->id],
            'name_en' => ['required', 'string', 'max:120'],
            'name_ms' => ['nullable', 'string', 'max:120'],
            'tagline_en' => ['nullable', 'string', 'max:160'],
            'tagline_ms' => ['nullable', 'string', 'max:160'],
            'description_en' => ['nullable', 'string'],
            'description_ms' => ['nullable', 'string'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:255'],
            'policies_en' => ['nullable', 'string'],
            'policies_ms' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,published,suspended'],
        ]);

        $campsite->update($data);
        session(['current_campsite_slug' => $campsite->slug]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'campsite_updated',
            'subject_type' => $campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Updated campsite '.$campsite->slug.' ('.$data['status'].')',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }

    public function storeImages(Request $request)
    {
        $campsite = view()->shared('currentCampsite');

        $data = $request->validate([
            'images' => ['required', 'array', 'max:12'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:120'],
        ]);

        if ($campsite->images()->count() + count($data['images']) > 20) {
            return back()->with('error', __('owner.gallery_limit'));
        }

        $sort = (int) $campsite->images()->max('sort_order');

        foreach ($data['images'] as $file) {
            $path = $file->storeAs(
                'campsites/'.$campsite->id.'/gallery',
                uniqid('img_').'.'.$file->getClientOriginalExtension(),
                'public'
            );

            $sort++;

            $campsite->images()->create([
                'path' => $path,
                'caption' => $data['caption'] ?? null,
                'alt' => $campsite->name,
                'sort_order' => $sort,
            ]);
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'gallery_images_uploaded',
            'subject_type' => $campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Uploaded '.count($data['images']).' gallery image(s)',
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('owner.gallery_uploaded'));
    }

    public function destroyImage(Request $request, CampsiteImage $image)
    {
        $campsite = view()->shared('currentCampsite');

        if ($image->campsite_id !== $campsite->id) {
            abort(404);
        }

        Storage::disk('public')->delete($image->path);
        $image->delete();

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'gallery_image_deleted',
            'subject_type' => $campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Deleted gallery image '.$image->id,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('owner.gallery_deleted'));
    }
}
