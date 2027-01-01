<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        if ($request->isMethod('GET')) {
            return redirect()->intended('/');
        }

        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('localization.supported', [])))],
        ]);

        $request->session()->put('locale', $data['locale']);
        if ($request->user() !== null) {
            $request->user()->forceFill(['locale' => $data['locale']])->save();
        }

        return back();
    }
}
