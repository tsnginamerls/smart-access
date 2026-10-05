<?php

// Order-tracking and harvest-alert messages (App\Services\UserNotifier).
// Each event has a `subject` (email subject + heading) and a `line` (the
// email's main sentence, and the whole SMS when the user has no email).
// Keep `line` short and free of special symbols: it's also the SMS text.
return [
    'order_new_seller' => [
        'subject' => 'Bag-ong order #:order',
        'line' => 'Naa kay bag-ong order #:order (:total, :method). Ablihi ang Orders aron kini kumpirmahon.',
    ],
    'order_new_seller_paid' => [
        'subject' => 'Bag-ong bayad nga order #:order',
        'line' => 'Naa kay bag-ong order #:order (:total, :method, nabayran na pinaagi sa GCash). Ablihi ang Orders aron kini kumpirmahon.',
    ],
    'order_received' => [
        'subject' => 'Nadawat namo ang imong order :orders',
        'line' => 'Salamat! Nadawat na ang imong order :orders (:total). Pahibaw-on ka namo kung makumpirma na kini sa seller.',
    ],
    'order_paid' => [
        'subject' => 'Nadawat ang bayad para sa order :orders',
        'line' => 'Nadawat na ang imong bayad nga :total para sa order :orders. Pahibaw-on ka namo kung andam na kini.',
    ],
    'order_confirmed' => [
        'subject' => 'Nakumpirma ang order #:order',
        'line' => 'Gikumpirma sa :seller ang imong order #:order. Pahibaw-on ka namo kung andam na kini.',
    ],
    'order_ready_pickup' => [
        'subject' => 'Andam na kuhaon ang order #:order',
        'line' => 'Andam na kuhaon ang imong order #:order. Ang imong pickup code: :code. Ipakita kini sa seller. Balido sulod sa 24 ka oras.',
    ],
    'rider_assigned' => [
        'subject' => 'Naay rider nga mohatod sa order #:order',
        'line' => 'Andam na ang imong order #:order ug naay rider nga gi-assign aron ihatod kini.',
    ],
    'picked_up' => [
        'subject' => 'Nakuha na sa rider ang order #:order',
        'line' => 'Nakuha na sa rider ang imong order #:order ug padulong na kini.',
    ],
    'out_for_delivery' => [
        'subject' => 'Gihatod na ang order #:order',
        'line' => 'Gihatod na karon ang imong order #:order!',
    ],
    'delivered' => [
        'subject' => 'Naabot na ang order #:order',
        'line' => 'Naabot na ang imong order #:order. Salamat sa pagpalit sa Smart Market!',
    ],
    'delivery_failed' => [
        'subject' => 'Problema sa paghatod sa order #:order',
        'line' => 'Wala mahatod ang imong order #:order (:reason). Kontakon ka sa seller aron i-reschedule.',
    ],
    'harvest' => [
        'subject' => 'Panahon na sa :product',
        'line' => 'Ang :product kay :status! Pag-order og presko gikan sa :seller sa Smart Market.',
    ],

    'status_in_season' => 'panahon na karong bulana',
    'status_limited' => 'limitado ang suplay karong bulana',
    'harvest_unsubscribe' => 'Aron dili na makadawat niini, i-tap ang bell sa page sa produkto.',

    'method_pickup' => 'pickup',
    'method_delivery' => 'delivery',

    'label_order' => 'Order',
    'label_items' => 'Mga produkto',
    'label_total' => 'Kinatibuk-an',
    'label_pickup_code' => 'Imong pickup code',

    'cta_view_order' => 'Tan-awa ang order',
    'cta_open_orders' => 'Ablihi ang Orders',
    'cta_view_product' => 'Tan-awa ang produkto',
];
