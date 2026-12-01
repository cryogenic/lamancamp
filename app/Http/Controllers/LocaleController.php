<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class LocaleController extends Controller
{
    public function update(Request $request)
    {
        $locale = $request->validate(['locale' => ['required', 'in:en,ms']])['locale'];

        session(['locale' => $locale]);
        App::setLocale($locale);

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        $redirect = (string) $request->input('redirect', '');
        $target = Str::startsWith($redirect, url('/')) ? $redirect : route('home');

        return redirect($target)->with('success', __('common.saved'));
    }
}
