<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\Campsite;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCampsiteAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $slug = $request->query('campsite') ?: session('current_campsite_slug');

        $campsite = $slug
            ? Campsite::where('slug', $slug)->first()
            : Campsite::where('owner_id', $user->id)->first();

        if (! $campsite) {
            return redirect()->route('owner.select');
        }

        $impersonating = $user->isSuperAdmin() && session('impersonated_owner_id');

        if ($impersonating) {
            if ((int) session('impersonated_campsite_id') !== $campsite->id) {
                abort(403, __('auth.impersonation_scope'));
            }
        } elseif (! $user->isOwner() || ! $user->canAccessCampsite($campsite)) {
            abort(403, __('auth.access_revoked'));
        }

        if ($impersonating && ! $request->isMethod('get')) {
            if (session('impersonation_readonly')) {
                abort(403, __('auth.readonly_mode'));
            }

            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'impersonated_action',
                'subject_type' => Campsite::class,
                'subject_id' => $campsite->id,
                'description' => $request->getMethod().' '.$request->path(),
                'meta' => ['all' => $request->except(['_token', 'password'])],
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        session(['current_campsite_slug' => $campsite->slug]);
        view()->share('currentCampsite', $campsite);
        view()->share('impersonating', $impersonating);

        return $next($request);
    }
}
