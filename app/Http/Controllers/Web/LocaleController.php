<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Saves the choice in three places so it follows the person everywhere:
     * the session (this visit), a long-lived cookie (survives logout, since
     * logout wipes the session), and the user's account when logged in (so
     * their dashboard opens in it on any phone). SetLocale reads them back.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, SetLocale::SUPPORTED, true)) {
            return redirect()->back();
        }

        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $locale])->save();
        }

        return redirect()->back()->withCookie(cookie()->forever(SetLocale::COOKIE, $locale));
    }
}
