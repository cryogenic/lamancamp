<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Campsite;
use App\Models\CampsiteMembership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('auth.invalid_credentials')])->withInput();
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => __('auth.no_access')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register', ['type' => 'customer']);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'customer',
            'locale' => app()->getLocale(),
        ]);

        Auth::login($user);

        return redirect()->route('home')->with('success', __('auth.welcome'));
    }

    public function showOwnerRegister()
    {
        return view('auth.register', ['type' => 'owner']);
    }

    public function registerOwner(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'site_name' => ['required', 'string', 'max:120'],
            'site_slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', 'unique:campsites,slug'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'owner',
            'locale' => app()->getLocale(),
        ]);

        $campsite = Campsite::create([
            'owner_id' => $user->id,
            'slug' => $data['site_slug'],
            'name_en' => $data['site_name'],
            'status' => 'draft',
        ]);

        CampsiteMembership::create([
            'campsite_id' => $campsite->id,
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        AuditLog::create([
            'actor_id' => $user->id,
            'action' => 'owner_registered',
            'subject_type' => Campsite::class,
            'subject_id' => $campsite->id,
            'description' => 'New owner and campsite registered: '.$campsite->slug,
            'ip' => $request->ip(),
        ]);

        Auth::login($user);
        session(['current_campsite_slug' => $campsite->slug]);

        return redirect()->route('owner.dashboard')->with('success', __('auth.welcome'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
