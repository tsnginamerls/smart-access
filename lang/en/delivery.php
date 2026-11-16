<?php

return [
    // Rider dashboard
    'rider_dashboard' => 'Rider Dashboard',
    'rider_dashboard_sub' => 'Advance your assigned deliveries stage by stage',
    'filter_active' => 'Active',
    'filter_delivered' => 'Delivered',
    'no_orders' => 'No deliveries here yet.',
    'advance_to' => 'Mark as :stage',
    'delivery_complete' => 'Delivery complete',
    'item_unavailable' => 'Product no longer available',
    'delivered_on' => 'Delivered on :date',

    // Rider dashboard: lifetime stats strip
    'stat_delivered' => 'Delivered',
    'stat_failed' => 'Failed Attempts',
    'stat_success_rate' => 'Success Rate',
    'stat_avg_time' => 'Avg. Delivery Time',
    'stat_estimated_earnings' => 'Est. Earnings',
    'earnings_disclaimer' => 'Estimated at a flat rate per delivery — not a payout record.',

    // Rider dashboard: search/date filters over delivery history
    'search_placeholder' => 'Search order number or buyer name…',
    'date_to_label' => 'to',
    'clear_filters' => 'Clear filters',

    // Rider dashboard: per-order quick actions
    'copy_address' => 'Copy address',
    'assigned_ago' => 'Assigned :time',
    'includes_fee' => 'Includes ₱:amount delivery fee',

    // Delivery stages (shared: rider dashboard, buyer tracker)
    'stage_assigned' => 'Assigned',
    'stage_picked_up' => 'Picked Up',
    'stage_out_for_delivery' => 'Out for Delivery',
    'stage_delivered' => 'Delivered',
    'stage_failed' => 'Delivery Failed',

    // Rider: mark failed / retry
    'mark_failed_button' => 'Mark as Failed',
    'fail_reason_label' => 'Why did the delivery fail?',
    'fail_reason_placeholder' => 'e.g. buyer not home, wrong address…',
    'confirm_fail_button' => 'Confirm Failed',
    'retry_button' => 'Retry Delivery',
    'delivery_failed_message' => 'Delivery attempt failed: :reason',
    'cancel' => 'Cancel',
    'uploading' => 'Uploading…',

    // Rider: deliver with proof
    'deliver_modal_title' => 'Confirm Delivery',
    'proof_photo_label' => 'Proof of delivery photo (optional)',
    'cod_required_note' => 'This order is Cash on Delivery — confirm you collected payment before marking it delivered.',
    'cod_collected_label' => 'I collected the COD payment',
    'confirm_delivered_button' => 'Confirm Delivered',
    'cod_collected_badge' => 'COD Collected',
    'proof_photo_view' => 'View delivery photo',

    // Rider: availability
    'availability_label' => 'Your Availability',
    'status_available' => 'Available',
    'status_busy' => 'Busy',
    'status_offline' => 'Offline',

    // Seller: rider auto-suggest
    'suggested' => 'Suggested',

    // Checkout: fulfillment method
    'fulfillment_method_label' => 'How would you like to receive your order?',
    'fulfillment_pickup' => 'Pick-up',
    'fulfillment_pickup_sub' => "Collect it yourself at the seller's place",
    'fulfillment_delivery' => 'Delivery',
    'fulfillment_delivery_sub' => 'A rider brings it to your address',
    'delivery_address_label' => 'Delivery Address',
    'delivery_address_placeholder' => 'House/Unit No., Street, Barangay',

    // Seller: assign a rider
    'assign_rider_label' => 'Assign a rider',
    'assign_rider_button' => 'Assign',
    'no_riders_available' => 'No rider accounts yet — ask an admin to enable one.',
    'awaiting_rider' => 'Finding a rider near the seller — assigned automatically',

    // Buyer: pickup code shown on their own order page (also sent by SMS)
    // Delivery handover code (RiderDashboard): emailed to the buyer, typed by the rider.
    'handover_code_label' => "Buyer's delivery code",
    'handover_code_hint' => 'Ask the buyer for the 6-digit code sent to their email when the order went out for delivery.',
    'handover_code_wrong' => "That code doesn't match. Ask the buyer to check the newest email from SariLikha.",
    'handover_code_expired' => 'This code has expired. Tap "Send the code again" and ask the buyer for the new one.',
    'handover_code_resend' => 'Send the code again to the buyer',
    'handover_code_resent' => 'The delivery code was emailed to the buyer again.',
    'handover_code_wait' => 'Wait a minute before sending the code again.',
    'handover_code_none' => 'This order went out before delivery codes. You can send the buyer a code now, or confirm without one.',
    'delivery_code_label' => 'Your Delivery Code',
    'delivery_code_hint' => 'Give this code to the rider only when you have your order in hand. It was also sent to your email.',
    'pickup_code_label' => 'Your Pickup Code',
    'pickup_code_hint' => 'Show this screen to the seller to confirm you received your order.',

    // Buyer order tracker
    'tracking_title' => 'Delivery Tracking',
    'tracking_rider' => 'Rider',

    // Checkout: structured delivery address (TikTok-Shop-style block)
    'optional' => 'optional',
    'purok_label' => 'Purok/Sitio',
    'purok_placeholder' => 'e.g. Purok 3',
    'street_label' => 'Street',
    'street_placeholder' => 'e.g. Rizal St.',
    'barangay_label' => 'Barangay',
    'barangay_placeholder' => 'e.g. Poblacion',
    'municipality_label' => 'Municipality',
    'select_municipality' => 'Select…',
    'landmark_label' => 'Landmark',
    'landmark_placeholder' => 'e.g. near the barangay hall',
    'province_label' => 'Province',

    // Rider-only accounts + per-town dashboard
    'rider_cannot_order' => "Rider accounts can't place orders. Please use a separate buyer account to shop.",
    'rider_account' => 'Rider account',
    'home_town' => 'Rider · :town',
    'home_badge' => 'Home',
    'no_home_town' => 'No home town set yet — ask the admin to assign one',
    'today_assigned' => 'Assigned today',
    'today_delivered' => 'Delivered today',
    'today_failed' => 'Failed today',
    'coverage_title' => 'My coverage area',
    'coverage_hint' => 'Active deliveries by pickup town',
    'all_towns' => 'All towns',
    'all_stages' => 'All stages',
    'route_local' => 'Local',
    'route_cross_town' => 'Cross-town',

    // Order tracking (TikTok-style tabs, estimated arrival)
    'finding_rider' => 'Finding a rider (assigned automatically)',
    'no_rider_online' => 'No rider online yet — assigned automatically as soon as a rider goes online',

    // Rider guidelines (accepted once before going online)
    'guidelines_title' => 'Rider Guidelines',
    'guidelines_intro' => 'Read and accept these before going online — every delivery represents SariLikha.',
    'guidelines_required_badge' => 'Accept to go online',
    'guidelines_accepted_on' => 'Accepted :date',
    'guidelines_checkbox' => 'I have read these guidelines and will follow them on every delivery.',
    'guidelines_accept' => 'Accept & continue',
    'guidelines_accepted_toast' => 'Thank you! You can now go online.',
    'guidelines_accept_first' => 'Accept the rider guidelines first before going online.',
    'guideline_helmet' => 'Always wear a proper helmet — caps are not allowed.',
    'guideline_attire' => 'Wear clean, proper attire and closed shoes — no sando, shorts or slippers.',
    'guideline_id' => 'Carry your SariLikha rider ID and show it when asked.',
    'guideline_courtesy' => 'Be courteous and patient with sellers and buyers.',
    'guideline_food' => 'Handle food and goods with care — keep them upright, covered and dry, and never open a package.',
    'guideline_traffic' => 'Follow traffic rules — no speeding and no phone use while driving.',
    'guideline_no_smoking' => 'No smoking or alcohol while on duty.',
    'guideline_exact_cash' => 'Collect the exact amount on cash orders, give correct change, and never ask for extra.',
    'location_sharing' => 'Sharing your location so orders near you come to you first.',

    'toast_no_next_stage' => 'This order has no further delivery stage.',
    'toast_advanced' => 'Order #:order is now: :stage.',
    'toast_delivered' => 'Order #:order marked delivered.',
    'toast_failed' => 'Order #:order marked as failed.',
    'toast_reset' => 'Order #:order reset for another attempt.',
    'toast_availability' => 'You are now: :status.',
    'toast_not_yours' => 'That order is not assigned to you.',
    'cod_confirm_first' => 'Confirm the cash was collected before marking this delivered.',
    'proof_photo_pick' => 'Take or choose a photo',
];
