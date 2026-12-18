<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Switch global application locale between English and Bangla.
     */
    public function switch(Request $request): RedirectResponse
    {
        $request->validate([
            'locale' => 'required|string|in:en,bn',
        ]);

        $locale = $request->input('locale');
        session(['locale' => $locale]);
        cookie()->queue(cookie()->forever('app_locale', $locale));

        return back();
    }
}
