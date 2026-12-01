<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CampsiteMembership;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function index()
    {
        $memberships = CampsiteMembership::with(['campsite', 'user', 'revokedBy'])->latest()->get();

        return view('admin.memberships', compact('memberships'));
    }

    public function revoke(Request $request, CampsiteMembership $membership)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $membership->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_by' => auth()->id(),
            'reason' => $data['reason'] ?? null,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'access_revoked',
            'subject_type' => CampsiteMembership::class,
            'subject_id' => $membership->id,
            'description' => 'Revoked '.$membership->user->name.' from '.$membership->campsite->name,
            'meta' => ['reason' => $data['reason'] ?? null],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('admin.access_revoked'));
    }

    public function reactivate(Request $request, CampsiteMembership $membership)
    {
        $membership->update([
            'status' => 'active',
            'revoked_at' => null,
            'revoked_by' => null,
            'reason' => null,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'access_reactivated',
            'subject_type' => CampsiteMembership::class,
            'subject_id' => $membership->id,
            'description' => 'Reactivated '.$membership->user->name.' for '.$membership->campsite->name,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }
}
