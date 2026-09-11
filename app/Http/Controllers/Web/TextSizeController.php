<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TextSizeController extends Controller
{
    public function switch(Request $request, string $size): RedirectResponse
    {
        if (in_array($size, ['normal', 'large'], true)) {
            $request->session()->put('text_size', $size);
        }

        return redirect()->back();
    }
}
