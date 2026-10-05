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
];
