<?php

return [
    'page_title' => 'My Live Location',
    'page_sub' => 'Shows your device\'s real GPS position on the map below — only visible to you right now.',
    'back_to_dashboard' => '← Back to Dashboard',
    'view_location_link' => 'My Live Location',

    // Passed to rider-location.js via a data attribute (a plain JS module
    // has no access to Blade's __()) — see marketplace/map.blade.php for
    // the same pattern with window.mapTranslations.
    'waiting_for_fix' => 'Waiting for your location…',
    'permission_denied' => 'Location access was denied. Enable location for this site in your browser settings, then reload this page.',
    'unavailable' => 'Your device couldn\'t determine a location. Move somewhere with a clearer GPS/network signal and try again.',
    'timeout' => 'Getting your location is taking longer than expected — still trying…',
    'unsupported' => 'This browser doesn\'t support location tracking.',
    'accuracy_label' => 'Accuracy',
    'live_badge' => 'Live',
];
