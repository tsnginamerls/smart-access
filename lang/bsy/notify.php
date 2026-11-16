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
    'out_for_delivery_code' => [
        'subject' => 'Padulong na ang order #:order — imong delivery code',
        'line' => 'Gihatod na karon ang imong order #:order! Ang imong delivery code kay :code. Ihatag kini sa rider kon nadawat na nimo ang imong order. Balido kini sulod sa :hours ka oras.',
    ],
    'label_delivery_code' => 'Imong delivery code',
    'out_for_delivery' => [
        'subject' => 'Gihatod na ang order #:order',
        'line' => 'Gihatod na karon ang imong order #:order!',
    ],
    'delivered' => [
        'subject' => 'Naabot na ang order #:order',
        'line' => 'Naabot na ang imong order #:order. Salamat sa pagpalit sa SariLikha!',
    ],
    'delivery_failed' => [
        'subject' => 'Problema sa paghatod sa order #:order',
        'line' => 'Wala mahatod ang imong order #:order (:reason). Kontakon ka sa seller aron i-reschedule.',
    ],
    'harvest' => [
        'subject' => 'Panahon na sa :product',
        'line' => 'Ang :product kay :status! Pag-order og presko gikan sa :seller sa SariLikha.',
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
        'subject' => 'Aprobado ka na nga mobaligya sa SariLikha',
        'title' => 'Aprobado ka na, :name!',
        'line' => 'Maayong balita: gi-verify na sa LGU ang :business. Aktibo na ang imong seller account.',
        'line2' => 'Mahimo ka nang mo-log in ug magsugod pagbutang og mga produkto. Makita kini sa mga mamalitay sa tibuok Surigao del Sur inig-publish nimo.',
        'cta' => 'Mo-log in na',
        'sms' => 'Pahalipay! Gi-aprobahan na ang imong aplikasyon isip tigbaligya sa SariLikha. Mahimo ka nang mo-log in ug magbutang og mga produkto.',
    ],
    'account_seller_rejected' => [
        'subject' => 'Update sa imong aplikasyon isip tigbaligya sa SariLikha',
        'title' => 'Wala ma-aprobahan ang imong aplikasyon',
        'line' => 'Hi :name, human susiha ang imong mga dokumento, wala pa ma-aprobahan sa LGU ang imong seller account karon.',
        'line2' => 'Mag-log in aron makita kon unsay kinahanglan usbon ug ipasa pag-usab ang imong mga dokumento sa imong kasamtangang account.',
        'cta' => 'Susiha ang akong aplikasyon',
        'sms' => 'Wala ma-aprobahan ang imong aplikasyon isip tigbaligya sa SariLikha. Rason: :reason Mahimo kang mo-log in aron susihon ug ipasa pag-usab ang imong mga dokumento.',
    ],
    'account_seller_revoked' => [
        'sms' => 'Gibawi ang imong seller verification sa SariLikha. Palihug kontaka ang admin para sa detalye.',
    ],
    'account_buyer_verified' => [
        'subject' => 'Na-verify na ang imong ID',
        'title' => 'Na-verify na ang imong ID, :name!',
        'line' => 'Gikumpirma na sa admin ang government ID sa imong SariLikha account. Naa nay verified badge ang imong profile, nga makatabang aron mosalig ang mga tigbaligya sa imong mga order.',
        'sms' => 'SariLikha: Na-verify na ang imong ID. Naa nay verified badge ang imong account.',
    ],
    'account_buyer_rejected' => [
        'subject' => 'Kinahanglan pa usbon ang imong ID verification',
        'title' => 'Wala namo ma-verify ang imong ID',
        'line' => 'Hi :name, aktibo gihapon ang imong SariLikha account. Ang ID-verified badge ra sa imong profile ang apektado, dili ang imong pagpamalit.',
        'line2' => 'Mahimo kang mopasa og mas klaro nga kopya sa imong ID gikan sa imong account settings bisan kanus-a.',
        'sms' => 'SariLikha: Wala ma-verify ang imong ID. Rason: :reason Makapamalit ka gihapon; ipasa ang mas klaro nga ID gikan sa imong account settings.',
    ],

    // Account management, seller reputation and listing review
    // (App\Services\AccountModeration, SellerReputation, ListingReview).
    'cta_read_terms' => 'Basaha ang Mga Termino ug Kondisyon',
    'cta_my_reviews' => 'Tan-awa ang akong mga review',
    'cta_my_products' => 'Ablihi ang Akong mga Produkto',
    'account_warning' => [
        'subject' => 'Pahimangno bahin sa imong SariLikha account',
        'line' => 'Nakadawat og pahimangno ang imong account tungod sa :violation. Palihug sunda ang Mga Termino ug Kondisyon aron dili ma-suspend. Rason: :reason',
    ],
    'account_suspended' => [
        'subject' => 'Gi-suspend ang imong SariLikha account',
        'line' => 'Gi-suspend ang imong account tungod sa :violation. Dili ka maka-sign in hangtod tangtangon sa admin ang suspensyon. Rason: :reason',
    ],
    'account_suspended_until' => [
        'subject' => 'Gi-suspend ang imong SariLikha account',
        'line' => 'Gi-suspend ang imong account hangtod :date tungod sa :violation. Rason: :reason',
    ],
    'account_banned' => [
        'subject' => 'Gi-ban ang imong SariLikha account',
        'line' => 'Permanente nga gi-ban ang imong account tungod sa :violation. Rason: :reason',
    ],
    'account_removed' => [
        'subject' => 'Gitangtang ang imong SariLikha account',
        'line' => 'Gitangtang ang imong account tungod sa :violation. Rason: :reason',
    ],
    'account_reinstated' => [
        'subject' => 'Aktibo na usab ang imong SariLikha account',
        'line' => 'Aktibo na usab ang imong account ug maka-sign in na ka. Mensahe gikan sa admin: :reason',
    ],
    'selling_restricted' => [
        'subject' => 'Gitago sa mga mamalitay ang imong mga produkto',
        'line' => 'Gitago sa mga mamalitay ang imong mga produkto tungod sa :violation. Mahuman gihapon nimo ang imong bukas nga mga order. Rason: :reason',
    ],
    'selling_restored' => [
        'subject' => 'Makita na usab ang imong mga produkto',
        'line' => 'Makita na usab sa mga mamalitay ang imong mga produkto. Mensahe: :reason',
    ],
    'cta_review_seller' => 'Susiha ang tigbaligya',
    'reputation_admin_alert' => [
        'subject' => 'Gisanction ang tigbaligya tungod sa negatibo nga review: :seller',
        'line' => 'Ang :seller nakaabot og :strikes ka negatibo nga review nga wala pa masulbad (limit :limit). Gipatuman sa sistema: :action. Palihug susiha ang account.',
    ],
    'reputation_strike' => [
        'subject' => 'Nakadawat ka og negatibo nga review',
        'line' => 'Usa ka mamalitay mihatag og :stars ka bitoon sa :product. Naa na kay :strikes sa :limit ka strike. :needed pa ka positibo nga review (4-5 ka bitoon) aron mawala ang usa ka strike.',
    ],
    'product_flagged_bad_review' => [
        'subject' => 'Naay dili maayo nga review sa :product',
        'line' => 'Usa ka mamalitay mihatag og :stars ka bitoon sa :product. Mabaligya gihapon kini, apan naay pahimangno ug ubos sa resulta sa pagpangita hangtod ma-ilhan kini sa :needed ka maayo nga review (4-5 ka bitoon). Kontaka ang mamalitay ug ayoha ang problema.',
    ],
    'product_back_on_probation' => [
        'subject' => 'Mabaligya na usab ang :product (probation)',
        'line' => 'Makita na usab sa mga mamalitay ang :product human sa :days ka adlaw. Naa kini sa probation sulod sa :days ka adlaw: laing dili maayo nga review niining panahona motago niini hangtod susihon sa admin.',
    ],
    'rereview_requested_admin' => [
        'subject' => 'Hangyo nga re-review: :product',
        'line' => 'Ang :seller naghangyo nga ibalik ang :product nga gitago tungod sa dili maayo nga review. Palihug susiha sa Admin → Reviews.',
    ],
    'rereview_approved' => [
        'subject' => 'Mabaligya na usab ang :product',
        'line' => 'Giaprobahan sa admin ang imong hangyo nga re-review — makita na usab sa mga mamalitay ang :product. Nota: :note',
    ],
    'rereview_rejected' => [
        'subject' => 'Wala maaprobahi ang re-review: :product',
        'line' => 'Gitago pa sa admin ang :product sa karon. Rason: :note',
    ],
    'product_hidden_bad_review' => [
        'subject' => 'Gitago ang imong produkto tungod sa dili maayo nga review: :product',
        'line' => 'Usa ka mamalitay mihatag og :stars ka bitoon sa :product, busa gitago kini sa mga mamalitay karon. Mobalik kini kon makadawat og :needed ka maayo nga review (4-5 ka bitoon). Kontaka ang mamalitay ug ayoha ang problema.',
    ],
    'product_restored_good_review' => [
        'subject' => 'Makita na usab ang imong produkto: :product',
        'line' => 'Mas daghan na ang maayo nga review kaysa sa dili maayo, busa makita na usab sa mga mamalitay ang :product.',
    ],
    'listing_approved' => [
        'subject' => 'Live na ang imong produkto: :product',
        'line' => 'Gi-aprobahan ang imong produkto nga :product ug makita na kini sa mga mamalitay.',
    ],
    'listing_rejected' => [
        'subject' => 'Wala ma-aprobahan ang imong produkto: :product',
        'line' => 'Wala ma-aprobahan ang imong produkto nga :product. Usba kini aron matul-id ang problema ug susihon kini pag-usab. Rason: :reason',
    ],

    'violation_product_quality' => 'dili maayo o delikado nga kalidad sa produkto',
    'violation_misrepresentation' => 'sayop o peke nga paghulagway sa produkto',
    'violation_seller_misconduct' => 'dili maayong binuhatan isip tigbaligya',
    'violation_fraud' => 'pagpanglimbong o scam',
    'violation_prohibited_items' => 'pagbaligya og gidili nga produkto',
    'violation_fake_reviews' => 'peke o gimaniobra nga mga review',
    'violation_harassment' => 'pagpanghasi o bastos nga mga mensahe',
    'violation_duplicate_account' => 'doble o peke nga account',
    'violation_order_abuse' => 'balik-balik nga peke, wala gibayri o gikanselar nga mga order',
    'violation_negative_reviews' => 'daghan kaayong negatibo nga review',
    'violation_other' => 'paglapas sa Mga Termino ug Kondisyon',
];
