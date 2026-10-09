<?php

// Only overrides — every other validation line still comes from Laravel's
// own defaults. Used by seller registration and SellerResubmitDocuments.
return [
    'custom' => [
        'dti_cert' => ['required' => 'Please upload your DTI business registration / certificate.'],
        'sanitary_permit' => ['required' => 'Please upload your sanitary permit.'],
        'barangay_clearance' => ['required' => 'Please upload your barangay clearance.'],
    ],
];
