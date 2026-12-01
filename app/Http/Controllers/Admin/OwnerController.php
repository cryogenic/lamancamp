<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Campsite;
use App\Models\User;
use Illuminate\Http\Request;

class OwnerController extends Controller
{
    public function index()
    {
        $owners = User::where('role', 'owner')->with(['campsites', 'memberships'])->latest()->get();

        return view('admin.owners', compact('owners'));
    }

    public function toggle(Request $request, User $user)
    {
        if (! $user->isOwner()) {
            abort(404);
        }

        $user->update(['is_active' => ! $user->is_active]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'owner_toggled',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'description' => 'Owner set to '.($user->is_active ? 'active' : 'inactive'),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }

    public function impersonate(Request $request, Campsite $campsite)
    {
        $request->session()->put([
            'impersonated_owner_id' => $campsite->owner_id,
            'impersonated_campsite_id' => $campsite->id,
            'impersonation_readonly' => $request->boolean('readonly'),
            'current_campsite_slug' => $campsite->slug,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'impersonation_start',
            'subject_type' => Campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'Started '.($request->boolean('readonly') ? 'read-only ' : '').'impersonation',
            'meta' => ['owner_id' => $campsite->owner_id],
            'ip' => $request->ip(),
        ]);

        return redirect()->route('owner.dashboard', ['campsite' => $campsite->slug]);
    }

    public function stopImpersonation(Request $request)
    {
        $campsiteId = $request->session()->get('impersonated_campsite_id');

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'impersonation_stop',
            'subject_type' => Campsite::class,
            'subject_id' => $campsiteId,
            'description' => 'Stopped impersonation',
            'ip' => $request->ip(),
        ]);

        $request->session()->forget([
            'impersonated_owner_id', 'impersonated_campsite_id', 'impersonation_readonly', 'current_campsite_slug',
        ]);

        return redirect()->route('admin.dashboard')->with('success', __('common.saved'));
    }
}
