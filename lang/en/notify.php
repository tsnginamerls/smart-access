<?php

// Order-tracking and harvest-alert messages (App\Services\UserNotifier).
// Each event has a `subject` (email subject + heading) and a `line` (the
// email's main sentence, and the whole SMS when the user has no email).
// Keep `line` short and free of special symbols: it's also the SMS text.
return [
    'order_new_seller' => [
        'subject' => 'New order #:order',
        'line' => 'You have a new order #:order (:total, :method). Open Orders to confirm it.',
    ],
    'order_new_seller_paid' => [
        'subject' => 'New paid order #:order',
        'line' => 'You have a new order #:order (:total, :method, paid by GCash). Open Orders to confirm it.',
    ],
    'order_received' => [
        'subject' => 'We received your order :orders',
        'line' => 'Thank you! Your order :orders (:total) was received. We will let you know when the seller confirms it.',
    ],
    'order_paid' => [
        'subject' => 'Payment received for order :orders',
        'line' => 'Your payment of :total for order :orders was received. We will let you know when it is ready.',
    ],
    'order_confirmed' => [
        'subject' => 'Order #:order confirmed',
        'line' => ':seller confirmed your order #:order. We will let you know when it is ready.',
    ],
    'order_ready_pickup' => [
        'subject' => 'Order #:order is ready for pickup',
        'line' => 'Your order #:order is ready for pickup. Your pickup code is :code. Show it to the seller. Valid for 24 hours.',
    ],
    'rider_assigned' => [
        'subject' => 'A rider will deliver order #:order',
        'line' => 'Your order #:order is ready and a rider has been assigned to deliver it.',
    ],
    'picked_up' => [
        'subject' => 'Order #:order picked up',
        'line' => 'The rider has picked up your order #:order and it is on its way.',
    ],
    'out_for_delivery_code' => [
        'subject' => 'Order #:order is on the way — your delivery code',
        'line' => 'Your order #:order is out for delivery now! Your delivery code is :code. Give it to the rider only when you have received your order. It is valid for :hours hours.',
    ],
    'label_delivery_code' => 'Your delivery code',
    'out_for_delivery' => [
        'subject' => 'Order #:order is out for delivery',
        'line' => 'Your order #:order is out for delivery now!',
    ],
    'delivered' => [
        'subject' => 'Order #:order delivered',
        'line' => 'Your order #:order has been delivered. Thank you for shopping at SariLikha!',
    ],
    'delivery_failed' => [
        'subject' => 'Delivery problem with order #:order',
        'line' => 'Your order #:order could not be delivered (:reason). The seller will contact you to reschedule.',
    ],
    'harvest' => [
        'subject' => ':product is in season',
        'line' => ':product is :status! Order fresh from :seller on SariLikha.',
    ],

    'status_in_season' => 'now in season this month',
    'status_limited' => 'available in limited supply this month',
    'harvest_unsubscribe' => 'To stop these alerts, tap the bell on the product page.',

    'method_pickup' => 'pickup',
    'method_delivery' => 'delivery',

    'label_order' => 'Order',
    'label_items' => 'Items',
    'label_total' => 'Total',
    'label_pickup_code' => 'Your pickup code',

    'cta_view_order' => 'View order',
    'cta_open_orders' => 'Open Orders',
    'cta_view_product' => 'View product',

    // Account approvals (admin review) — App\Mail\{SellerAccountApproved,...}, AdminSellers, AdminBuyers
    'label_reason' => 'Reason',
    'account_seller_approved' => [
        'subject' => 'You\'re approved to sell on SariLikha',
        'title' => 'You\'re approved, :name!',
        'line' => 'Great news: the LGU has verified :business. Your seller account is now active.',
        'line2' => 'You can log in and start listing products right away. Buyers across Surigao del Sur will see them as soon as you publish them.',
        'cta' => 'Log in now',
        'sms' => 'Congratulations! Your SariLikha seller application has been approved. You can now log in and start listing products.',
    ],
    'account_seller_rejected' => [
        'subject' => 'Update on your SariLikha seller application',
        'title' => 'Your seller application was not approved',
        'line' => 'Hi :name, after reviewing your submitted documents, the LGU was not able to approve your seller account this time.',
        'line2' => 'Log in to see what needs fixing and resubmit your documents on your existing account.',
        'cta' => 'Review my application',
        'sms' => 'Your SariLikha seller application was not approved. Reason: :reason You may log in to review and resubmit your documents.',
    ],
    'account_seller_revoked' => [
        'sms' => 'Your SariLikha seller verification has been revoked. Please contact the admin for details.',
    ],
    'account_buyer_verified' => [
        'subject' => 'Your ID has been verified',
        'title' => 'You\'re ID-verified, :name!',
        'line' => 'An admin has confirmed the government ID on your SariLikha account. Your profile now shows a verified badge, which helps sellers trust orders coming from you.',
        'sms' => 'SariLikha: Your ID has been verified. Your account now shows a verified badge.',
    ],
    'account_buyer_rejected' => [
        'subject' => 'Your ID verification needs another look',
        'title' => 'We couldn\'t verify your ID',
        'line' => 'Hi :name, your SariLikha account is still fully active. This only affects the ID-verified badge on your profile, not your ability to shop.',
        'line2' => 'You can resubmit a clearer copy of your ID from your account settings whenever you\'re ready.',
        'sms' => 'SariLikha: We could not verify your ID. Reason: :reason You can still shop; resubmit a clearer ID from your account settings.',
    ],

    // Account management, seller reputation and listing review
    // (App\Services\AccountModeration, SellerReputation, ListingReview).
    'cta_read_terms' => 'Read the Terms and Conditions',
    'cta_my_reviews' => 'See my reviews',
    'cta_my_products' => 'Open My Products',
    'account_warning' => [
        'subject' => 'Warning about your SariLikha account',
        'line' => 'Your account received a warning for :violation. Please follow the Terms and Conditions to avoid a suspension. Reason: :reason',
    ],
    'account_suspended' => [
        'subject' => 'Your SariLikha account is suspended',
        'line' => 'Your account has been suspended for :violation. You cannot sign in until an admin lifts the suspension. Reason: :reason',
    ],
    'account_suspended_until' => [
        'subject' => 'Your SariLikha account is suspended',
        'line' => 'Your account has been suspended until :date for :violation. Reason: :reason',
    ],
    'account_banned' => [
        'subject' => 'Your SariLikha account is banned',
        'line' => 'Your account has been permanently banned for :violation. Reason: :reason',
    ],
    'account_removed' => [
        'subject' => 'Your SariLikha account was removed',
        'line' => 'Your account has been removed for :violation. Reason: :reason',
    ],
    'account_reinstated' => [
        'subject' => 'Your SariLikha account is active again',
        'line' => 'Your account is active again and you can sign in. Note from the admin: :reason',
    ],
    'selling_restricted' => [
        'subject' => 'Your products are hidden from buyers',
        'line' => 'Your products are hidden from buyers because of :violation. You can still finish your open orders. Reason: :reason',
    ],
    'selling_restored' => [
        'subject' => 'Your products are visible again',
        'line' => 'Your products are visible to buyers again. Note: :reason',
    ],
    'cta_review_seller' => 'Review the seller',
    'reputation_admin_alert' => [
        'subject' => 'Seller sanctioned for negative reviews: :seller',
        'line' => ':seller reached :strikes unresolved negative reviews (limit :limit). The system applied: :action. Please review the account.',
    ],
    'reputation_strike' => [
        'subject' => 'You received a negative review',
        'line' => 'A buyer rated :product :stars star(s). You now have :strikes of :limit strikes. :needed more positive reviews (4-5 stars) will clear one strike.',
    ],
    'product_flagged_bad_review' => [
        'subject' => 'A bad review was posted on :product',
        'line' => 'A buyer gave :product :stars star(s). It stays on sale, but with a warning and lower in search results until :needed good review(s) (4-5 stars) outweigh it. Contact the buyer and fix the problem.',
    ],
    'product_back_on_probation' => [
        'subject' => ':product is back on sale (probation)',
        'line' => ':product is visible to buyers again after :days days. It is on probation for :days days: another bad review in that time hides it until the admin reviews it.',
    ],
    'rereview_requested_admin' => [
        'subject' => 'Re-review request: :product',
        'line' => ':seller asks to bring back :product, which a bad review hid. Please review the request on Admin → Reviews.',
    ],
    'rereview_approved' => [
        'subject' => ':product is back on sale',
        'line' => 'The admin approved your re-review request — :product is visible to buyers again. Note: :note',
    ],
    'rereview_rejected' => [
        'subject' => 'Re-review request not approved: :product',
        'line' => 'The admin kept :product hidden for now. Reason: :note',
    ],
    'product_hidden_bad_review' => [
        'subject' => 'Your product is hidden after a bad review: :product',
        'line' => 'A buyer gave :product :stars star(s), so it is hidden from buyers for now. It comes back by itself after :needed good review(s) (4-5 stars). Contact the buyer and fix the problem.',
    ],
    'product_restored_good_review' => [
        'subject' => 'Your product is visible again: :product',
        'line' => 'Good reviews outweighed the bad one, so :product is visible to buyers again.',
    ],
    'listing_approved' => [
        'subject' => 'Your listing is live: :product',
        'line' => 'Your listing :product was approved and buyers can see it now.',
    ],
    'listing_rejected' => [
        'subject' => 'Your listing was not approved: :product',
        'line' => 'Your listing :product was not approved. Edit it to fix the problem and it will be reviewed again. Reason: :reason',
    ],

    'violation_product_quality' => 'poor or unsafe product quality',
    'violation_misrepresentation' => 'misleading or fake product listings',
    'violation_seller_misconduct' => 'seller misconduct',
    'violation_fraud' => 'fraud or scam',
    'violation_prohibited_items' => 'selling prohibited items',
    'violation_fake_reviews' => 'fake or manipulated reviews',
    'violation_harassment' => 'harassment or abusive messages',
    'violation_duplicate_account' => 'a duplicate or fake account',
    'violation_order_abuse' => 'repeated fake, unpaid or cancelled orders',
    'violation_negative_reviews' => 'too many negative reviews',
    'violation_other' => 'breaking the Terms and Conditions',
];
