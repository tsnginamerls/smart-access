<?php

// Identity verification (face check) and duplicate-account detection at
// registration — <x-face-check>, App\Services\DuplicateAccountDetector.
return [
    'face_title' => 'Pagsusi sa nawong',
    'face_idle' => 'Kon ma-upload na nimo ang imong ID (atubangan) ug selfie, ikumpara namo ang duha ka nawong aron masiguro nga imo ang ID.',
    'face_checking' => 'Gikumpara ang imong selfie sa imong ID… mahimong dugay-dugay ang unang pagsusi.',
    'face_match' => 'Mohaom ang imong selfie sa litrato sa imong ID.',
    'face_match_score' => 'Pagkaparehas: :score%',
    'face_mismatch' => 'Dili murag parehas ang imong selfie ug ang litrato sa imong ID. Kuha og laing selfie nga nag-atubang sa camera sa hayag nga lugar, o gamit og mas klaro nga litrato sa imong ID.',
    'face_no_face_selfie' => 'Walay makita nga nawong sa imong selfie. Kuha og usab: atubang sa camera, hayag nga lugar, walay mask o shades.',
    'face_no_face_id' => 'Wala makit-i ang nawong sa litrato sa imong ID. Gamit og klaro ug hayag nga litrato sa atubangan sa imong ID. Makapadayon ka gihapon — susihon kini sa admin.',
    'face_unavailable' => 'Dili makadagan ang awtomatikong pagsusi sa nawong niini nga device (o PDF ang imong ID). Makapadayon ka — ikumpara sa admin ang imong ID ug selfie.',
    'face_override' => 'Ako gyud kini — ipasusi ang akong account sa admin.',
    'face_override_required' => 'Wala mohaom ang imong selfie sa imong ID. Kuha og usab, o i-tsek ang kahon aron ipasusi sa admin ang imong account.',
    'face_privacy' => 'Sa imong cellphone mahitabo ang pagsusi. Ang admin ra ang makakita sa imong mga litrato.',

    'duplicate_phone' => 'Naka-rehistro na kini nga numero sa laing account. Mag-log in na lang, o gamita ang Nakalimot sa password.',
    'duplicate_email' => 'Naka-rehistro na kini nga email (o parehas nga inbox) sa laing account. Mag-log in na lang, o gamita ang Nakalimot sa password.',
    'duplicate_id_number' => 'Naka-rehistro na kini nga numero sa government ID sa laing :role account. Usa ra ka :role account matag tawo.',
    'duplicate_id_photo' => 'Nagamit na kini nga litrato sa ID sa pagparehistro sa laing :role account.',
    'duplicate_selfie' => 'Nagamit na kini nga selfie sa pagparehistro sa laing :role account. Palihug kuha og bag-ong selfie.',
    'role_buyer' => 'mamalitay',
    'role_seller' => 'tigbaligya',
];
