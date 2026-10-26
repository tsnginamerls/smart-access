<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;

/** A seller accepting the current Seller Terms and Conditions (/seller/terms). */
class SellerTermsController extends Controller
{
    public function accept(Request $request)
    {
        $request->validate(['accept' => 'accepted'], ['accept.accepted' => __('terms.accept_required')]);

        $user = $request->user();
        $user->forceFill([
            'terms_accepted_at' => now(),
            'terms_version' => config('terms.version'),
        ])->save();

        AuditService::log('seller.terms_accepted', "Seller accepted the Terms and Conditions (version " . config('terms.version') . "): {$user->name}", $user);

        return redirect()->route('seller.dashboard')->with('status', __('terms.accepted_toast'));
    }
}
