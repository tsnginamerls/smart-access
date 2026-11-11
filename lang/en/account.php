<?php

// Account status messages (suspended / banned accounts, restricted selling) —
// App\Services\AccountModeration, EnsureAccountIsActive, the seller banner.
return [
    'banned_message' => 'This account has been banned for breaking the Terms and Conditions. Contact the SariLikha admin if you think this is a mistake.',
    'suspended_message' => 'This account is suspended. Contact the SariLikha admin to have it reviewed.',
    'suspended_until_message' => 'This account is suspended until :date. Contact the SariLikha admin if you have questions.',

    'blocked_reason' => 'Reason: :reason',

    'restricted_title' => 'Your products are hidden from buyers',
    'restricted_body' => 'Selling is restricted on your account. You can still finish your open orders and reply to buyers. Reason: :reason',
    'restricted_cta' => 'See my reviews',
    'cannot_add_while_restricted' => 'You can’t add or publish products while selling is restricted on your account.',

    'product_unavailable' => ':product is no longer available.',
];
