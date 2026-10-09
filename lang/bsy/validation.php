<?php

// Only overrides — every other validation line still comes from Laravel's
// own defaults. Used by seller registration and SellerResubmitDocuments.
return [
    'custom' => [
        'dti_cert' => ['required' => 'Palihug i-upload ang imong DTI business registration / certificate.'],
        'sanitary_permit' => ['required' => 'Palihug i-upload ang imong sanitary permit.'],
        'barangay_clearance' => ['required' => 'Palihug i-upload ang imong barangay clearance.'],
    ],
];
