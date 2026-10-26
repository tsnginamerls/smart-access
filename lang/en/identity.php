<?php

// Identity verification (face check) and duplicate-account detection at
// registration — <x-face-check>, App\Services\DuplicateAccountDetector.
return [
    'face_title' => 'Face check',
    'face_idle' => 'Once you add your ID (front) and your selfie, we compare the two faces to confirm the ID is yours.',
    'face_checking' => 'Comparing your selfie with your ID… the first check can take a moment.',
    'face_match' => 'Your selfie matches the photo on your ID.',
    'face_match_score' => 'Match: :score%',
    'face_mismatch' => 'Your selfie doesn’t look like the photo on your ID. Retake the selfie facing the camera in good light, or use a clearer photo of your ID.',
    'face_no_face_selfie' => 'We can’t see a face in your selfie. Retake it: face the camera, good light, no mask or sunglasses.',
    'face_no_face_id' => 'We can’t find the face on your ID photo. Use a sharp, well-lit photo of the front of your ID. You can still continue — the admin will check it by eye.',
    'face_unavailable' => 'The automatic face check couldn’t run on this device (or your ID is a PDF). You can continue — the admin will compare your ID and selfie by eye.',
    'face_override' => 'This is really me — send my account for manual review.',
    'face_override_required' => 'Your selfie didn’t match your ID. Retake it, or tick the box to send your account for manual review.',
    'face_privacy' => 'The check runs on your phone. Your photos are only seen by the admin.',

    'duplicate_phone' => 'This phone number is already registered to another account. Log in instead, or use Forgot password.',
    'duplicate_email' => 'This email (or the same inbox) is already registered to another account. Log in instead, or use Forgot password.',
    'duplicate_id_number' => 'This government ID number is already registered to another :role account. Each person may have only one :role account.',
    'duplicate_id_photo' => 'This ID photo was already used to register another :role account.',
    'duplicate_selfie' => 'This selfie was already used to register another :role account. Please take a new selfie.',
    'role_buyer' => 'buyer',
    'role_seller' => 'seller',
];
