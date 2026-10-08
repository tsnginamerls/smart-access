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
    'out_for_delivery' => [
        'subject' => 'Order #:order is out for delivery',
        'line' => 'Your order #:order is out for delivery now!',
    ],
    'delivered' => [
        'subject' => 'Order #:order delivered',
        'line' => 'Your order #:order has been delivered. Thank you for shopping at Smart Market!',
    ],
    'delivery_failed' => [
        'subject' => 'Delivery problem with order #:order',
        'line' => 'Your order #:order could not be delivered (:reason). The seller will contact you to reschedule.',
    ],
    'harvest' => [
        'subject' => ':product is in season',
        'line' => ':product is :status! Order fresh from :seller on Smart Market.',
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
        'subject' => 'You\'re approved to sell on Smart Market',
        'title' => 'You\'re approved, :name!',
        'line' => 'Great news: the LGU has verified :business. Your seller account is now active.',
        'line2' => 'You can log in and start listing products right away. Buyers across Surigao del Sur will see them as soon as you publish them.',
        'cta' => 'Log in now',
        'sms' => 'Congratulations! Your Smart Market seller application has been approved. You can now log in and start listing products.',
    ],
    'account_seller_rejected' => [
        'subject' => 'Update on your Smart Market seller application',
        'title' => 'Your seller application was not approved',
        'line' => 'Hi :name, after reviewing your submitted documents, the LGU was not able to approve your seller account this time.',
        'line2' => 'Log in to see what needs fixing and resubmit your documents on your existing account.',
        'cta' => 'Review my application',
        'sms' => 'Your Smart Market seller application was not approved. Reason: :reason You may log in to review and resubmit your documents.',
    ],
    'account_seller_revoked' => [
        'sms' => 'Your Smart Market seller verification has been revoked. Please contact the admin for details.',
    ],
    'account_buyer_verified' => [
        'subject' => 'Your ID has been verified',
        'title' => 'You\'re ID-verified, :name!',
        'line' => 'An admin has confirmed the government ID on your Smart Market account. Your profile now shows a verified badge, which helps sellers trust orders coming from you.',
        'sms' => 'Smart Market: Your ID has been verified. Your account now shows a verified badge.',
    ],
    'account_buyer_rejected' => [
        'subject' => 'Your ID verification needs another look',
        'title' => 'We couldn\'t verify your ID',
        'line' => 'Hi :name, your Smart Market account is still fully active. This only affects the ID-verified badge on your profile, not your ability to shop.',
        'line2' => 'You can resubmit a clearer copy of your ID from your account settings whenever you\'re ready.',
        'sms' => 'Smart Market: We could not verify your ID. Reason: :reason You can still shop; resubmit a clearer ID from your account settings.',
    ],
];
