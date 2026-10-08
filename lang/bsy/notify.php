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

    // Account approvals (admin review) — App\Mail\{SellerAccountApproved,...}, AdminSellers, AdminBuyers
    'label_reason' => 'Rason',
    'account_seller_approved' => [
        'subject' => 'Aprobado ka na nga mobaligya sa Smart Market',
        'title' => 'Aprobado ka na, :name!',
        'line' => 'Maayong balita: gi-verify na sa LGU ang :business. Aktibo na ang imong seller account.',
        'line2' => 'Mahimo ka nang mo-log in ug magsugod pagbutang og mga produkto. Makita kini sa mga mamalitay sa tibuok Surigao del Sur inig-publish nimo.',
        'cta' => 'Mo-log in na',
        'sms' => 'Pahalipay! Gi-aprobahan na ang imong aplikasyon isip tigbaligya sa Smart Market. Mahimo ka nang mo-log in ug magbutang og mga produkto.',
    ],
    'account_seller_rejected' => [
        'subject' => 'Update sa imong aplikasyon isip tigbaligya sa Smart Market',
        'title' => 'Wala ma-aprobahan ang imong aplikasyon',
        'line' => 'Hi :name, human susiha ang imong mga dokumento, wala pa ma-aprobahan sa LGU ang imong seller account karon.',
        'line2' => 'Mag-log in aron makita kon unsay kinahanglan usbon ug ipasa pag-usab ang imong mga dokumento sa imong kasamtangang account.',
        'cta' => 'Susiha ang akong aplikasyon',
        'sms' => 'Wala ma-aprobahan ang imong aplikasyon isip tigbaligya sa Smart Market. Rason: :reason Mahimo kang mo-log in aron susihon ug ipasa pag-usab ang imong mga dokumento.',
    ],
    'account_seller_revoked' => [
        'sms' => 'Gibawi ang imong seller verification sa Smart Market. Palihug kontaka ang admin para sa detalye.',
    ],
    'account_buyer_verified' => [
        'subject' => 'Na-verify na ang imong ID',
        'title' => 'Na-verify na ang imong ID, :name!',
        'line' => 'Gikumpirma na sa admin ang government ID sa imong Smart Market account. Naa nay verified badge ang imong profile, nga makatabang aron mosalig ang mga tigbaligya sa imong mga order.',
        'sms' => 'Smart Market: Na-verify na ang imong ID. Naa nay verified badge ang imong account.',
    ],
    'account_buyer_rejected' => [
        'subject' => 'Kinahanglan pa usbon ang imong ID verification',
        'title' => 'Wala namo ma-verify ang imong ID',
        'line' => 'Hi :name, aktibo gihapon ang imong Smart Market account. Ang ID-verified badge ra sa imong profile ang apektado, dili ang imong pagpamalit.',
        'line2' => 'Mahimo kang mopasa og mas klaro nga kopya sa imong ID gikan sa imong account settings bisan kanus-a.',
        'sms' => 'Smart Market: Wala ma-verify ang imong ID. Rason: :reason Makapamalit ka gihapon; ipasa ang mas klaro nga ID gikan sa imong account settings.',
    ],
];
