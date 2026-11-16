<?php

return [
    // Rider dashboard
    'rider_dashboard' => 'Dashboard sa Rider',
    'rider_dashboard_sub' => 'Ipadayon ang imong gi-asayn nga mga delivery, tikang-tikang',
    'filter_active' => 'Aktibo',
    'filter_delivered' => 'Nahatod na',
    'no_orders' => 'Wala pay delivery dinhi.',
    'advance_to' => 'Markahi og :stage',
    'delivery_complete' => 'Nahuman na ang delivery',
    'item_unavailable' => 'Wala nay produkto',
    'delivered_on' => 'Nahatod niadtong :date',

    // Rider dashboard: lifetime stats strip
    'stat_delivered' => 'Nahatod na',
    'stat_failed' => 'Napakyas nga Pagsulay',
    'stat_success_rate' => 'Success Rate',
    'stat_avg_time' => 'Average nga Oras sa Delivery',
    'stat_estimated_earnings' => 'Gibanabana nga Kita',
    'earnings_disclaimer' => 'Gibanabana base sa fixed rate matag delivery — dili kini opisyal nga bayad.',

    // Rider dashboard: search/date filters over delivery history
    'search_placeholder' => 'Pangitaa ang order number o ngalan sa mamalitay…',
    'date_to_label' => 'hangtod',
    'clear_filters' => 'Klaruhon ang mga filter',

    // Rider dashboard: per-order quick actions
    'copy_address' => 'Kopyaha ang address',
    'assigned_ago' => 'Gi-asayn :time',
    'includes_fee' => 'Naa nay ₱:amount nga delivery fee',

    // Delivery stages (shared: rider dashboard, buyer tracker)
    'stage_assigned' => 'Gi-asayn',
    'stage_picked_up' => 'Gikuha na',
    'stage_out_for_delivery' => 'Padulong na Ihatod',
    'stage_delivered' => 'Nahatod na',
    'stage_failed' => 'Napakyas ang Delivery',

    // Rider: mark failed / retry
    'mark_failed_button' => 'Pakyasa ang Delivery',
    'fail_reason_label' => 'Ngano nga napakyas ang delivery?',
    'fail_reason_placeholder' => 'pananglitan: wala sa balay ang mamalitay, sayop nga address…',
    'confirm_fail_button' => 'Kumpirmaha nga Napakyas',
    'retry_button' => 'Sulayi Usab',
    'delivery_failed_message' => 'Napakyas ang delivery: :reason',
    'cancel' => 'Kanselahon',
    'uploading' => 'Gina-upload…',

    // Rider: deliver with proof
    'deliver_modal_title' => 'Kumpirmaha ang Delivery',
    'proof_photo_label' => 'Litrato nga pamatuod sa delivery (opsyonal)',
    'cod_required_note' => 'Kini nga order kay Cash on Delivery (COD) — kumpirmaha nga na-kolekta na ang bayad una imarkahan nga nahatod na.',
    'cod_collected_label' => 'Na-kolekta nako ang COD nga bayad',
    'confirm_delivered_button' => 'Kumpirmaha nga Nahatod Na',
    'cod_collected_badge' => 'Na-kolekta ang COD',
    'proof_photo_view' => 'Tan-awa ang litrato sa delivery',

    // Rider: availability
    'availability_label' => 'Imong Availability',
    'status_available' => 'Andam',
    'status_busy' => 'Okupado',
    'status_offline' => 'Offline',

    // Seller: rider auto-suggest
    'suggested' => 'Girekomenda',

    // Checkout: fulfillment method
    'fulfillment_method_label' => 'Unsaon nimo pagdawat sa imong order?',
    'fulfillment_pickup' => 'Kuhaon Mismo',
    'fulfillment_pickup_sub' => 'Kuhaa sa lugar sa tigbaligya',
    'fulfillment_delivery' => 'Ipadala',
    'fulfillment_delivery_sub' => 'Ihatod sa rider sa imong address',
    'delivery_address_label' => 'Address nga Padad-an',
    'delivery_address_placeholder' => 'Numero sa Balay/Unit, Kalye, Barangay',

    // Seller: assign a rider
    'assign_rider_label' => 'Pag-asayn og rider',
    'assign_rider_button' => 'I-asayn',
    'no_riders_available' => 'Wala pay rider nga account — pangayo og admin nga mo-enable ug usa.',
    'awaiting_rider' => 'Nangita og rider duol sa seller — awtomatikong i-assign',

    // Buyer: pickup code shown on their own order page (also sent by SMS)
    // Delivery handover code (RiderDashboard): emailed to the buyer, typed by the rider.
    'handover_code_label' => 'Delivery code sa mamalitay',
    'handover_code_hint' => 'Pangayoa sa mamalitay ang 6-digit nga code nga gipadala sa ilang email pagbiya sa order.',
    'handover_code_wrong' => 'Dili motugma ang code. Ipasusi sa mamalitay ang pinakabag-o nga email gikan sa SariLikha.',
    'handover_code_expired' => 'Expired na kini nga code. I-tap ang "Ipadala pag-usab ang code" ug pangayoa sa mamalitay ang bag-o.',
    'handover_code_resend' => 'Ipadala pag-usab ang code sa mamalitay',
    'handover_code_resent' => 'Gipadala pag-usab sa email sa mamalitay ang delivery code.',
    'handover_code_wait' => 'Paghulat og usa ka minuto una ipadala pag-usab ang code.',
    'handover_code_none' => 'Kini nga order gibiyaan sa wala pa ang mga delivery code. Mahimo nimong padalhan og code ang mamalitay karon, o kumpirmaha bisan walay code.',
    'delivery_code_label' => 'Imong Delivery Code',
    'delivery_code_hint' => 'Ihatag kini nga code sa rider kon naa na sa imong kamot ang order. Gipadala usab kini sa imong email.',
    'pickup_code_label' => 'Imong Code sa Pagkuha',
    'pickup_code_hint' => 'Ipakita kini nga screen sa tigbaligya aron makumpirma nga nadawat na nimo ang imong order.',

    // Buyer order tracker
    'tracking_title' => 'Pagsubay sa Delivery',
    'tracking_rider' => 'Rider',

    // Checkout: structured delivery address (TikTok-Shop-style block)
    'optional' => 'opsyonal',
    'purok_label' => 'Purok/Sitio',
    'purok_placeholder' => 'pananglitan: Purok 3',
    'street_label' => 'Kalye',
    'street_placeholder' => 'pananglitan: Rizal St.',
    'barangay_label' => 'Barangay',
    'barangay_placeholder' => 'pananglitan: Poblacion',
    'municipality_label' => 'Munisipyo',
    'select_municipality' => 'Pilia…',
    'landmark_label' => 'Landmark',
    'landmark_placeholder' => 'pananglitan: duol sa barangay hall',
    'province_label' => 'Probinsya',

    // Rider-only accounts + per-town dashboard
    'rider_cannot_order' => 'Ang rider account dili maka-order. Palihug gamita ang lain nga buyer account kung mopalit.',
    'rider_account' => 'Rider account',
    'home_town' => 'Rider · :town',
    'home_badge' => 'Lungsod',
    'no_home_town' => 'Wala pay lungsod — pangutana sa admin nga i-assign ka',
    'today_assigned' => 'Na-assign karon',
    'today_delivered' => 'Na-deliver karon',
    'today_failed' => 'Napakyas karon',
    'coverage_title' => 'Akong sakop nga lugar',
    'coverage_hint' => 'Aktibong delivery matag lungsod sa pickup',
    'all_towns' => 'Tanang lungsod',
    'all_stages' => 'Tanang yugto',
    'route_local' => 'Lokal',
    'route_cross_town' => 'Lahi nga lungsod',

    // Order tracking (TikTok-style tabs, estimated arrival)
    'finding_rider' => 'Nangita og rider (awtomatikong i-assign)',
    'no_rider_online' => 'Wala pay rider nga online — awtomatikong i-assign dayon inig online sa usa ka rider',

    // Rider guidelines (accepted once before going online)
    'guidelines_title' => 'Mga Lagda sa Rider',
    'guidelines_intro' => 'Basaha ug dawata kini sa dili pa ka mo-online — matag delivery nagrepresentar sa SariLikha.',
    'guidelines_required_badge' => 'Dawata aron maka-online',
    'guidelines_accepted_on' => 'Gidawat :date',
    'guidelines_checkbox' => 'Nabasa nako kini nga mga lagda ug sundon nako sa matag delivery.',
    'guidelines_accept' => 'Modawat ug mopadayon',
    'guidelines_accepted_toast' => 'Salamat! Pwede na ka mo-online.',
    'guidelines_accept_first' => 'Dawata una ang mga lagda sa rider sa dili pa ka mo-online.',
    'guideline_helmet' => 'Kanunay pagsul-ob og saktong helmet — dili pwede ang kalo.',
    'guideline_attire' => 'Pagsul-ob og limpyo ug desente nga sinina ug sirado nga sapatos — dili pwede ang sando, shorts o tsinelas.',
    'guideline_id' => 'Dad-a kanunay ang imong SariLikha rider ID ug ipakita kung pangayuon.',
    'guideline_courtesy' => 'Pagmatinahuron ug pailubon sa mga seller ug buyer.',
    'guideline_food' => 'Amping-amping sa pagdala sa pagkaon ug baligya — tarong ang pagbutang, tabonan ug ayaw pabasa, ug ayaw gayud ablihi ang package.',
    'guideline_traffic' => 'Sunda ang mga balaod sa trapiko — ayaw pagpakusog ug ayaw gamita ang cellphone samtang nagdrive.',
    'guideline_no_smoking' => 'Bawal ang pagpanigarilyo ug pag-inom og alak samtang naa sa duty.',
    'guideline_exact_cash' => 'Kolektaha ang eksaktong kantidad sa cash nga order, hatagi og saktong sukli, ug ayaw gayud pangayo og sobra.',
    'location_sharing' => 'Gipaambit ang imong lokasyon aron ang mga order duol nimo moabot una kanimo.',

    'toast_no_next_stage' => 'Wala nay sunod nga lakang ang pag-hatod niini nga order.',
    'toast_advanced' => 'Order #:order karon: :stage.',
    'toast_delivered' => 'Order #:order nahatod na.',
    'toast_failed' => 'Order #:order gimarkahan nga napakyas.',
    'toast_reset' => 'Order #:order andam na usab sa laing pagsulay.',
    'toast_availability' => 'Ikaw karon: :status.',
    'toast_not_yours' => 'Dili ikaw ang naka-asayn niini nga order.',
    'cod_confirm_first' => 'Kumpirmaha una nga nakolekta na ang bayad sa wala pa markahi nga nahatod.',
    'proof_photo_pick' => 'Pag-picture o pagpili og litrato',
];
