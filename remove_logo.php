<?php
$base = $argv[1] ?? 'https://smart-market-mgsl.onrender.com';
$cookieJar = tempnam(sys_get_temp_dir(), 'cj');

function curlReq($url, $cookieJar, $post = null, $extraHeaders = []) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => $extraHeaders,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $body];
}

[$code, $body] = curlReq("$base/login", $cookieJar);
preg_match('/name="csrf-token" content="([^"]+)"/', $body, $m1);
$csrf = $m1[1] ?? null;

[$code, $body] = curlReq("$base/login", $cookieJar, http_build_query([
    '_token' => $csrf, 'login' => 'admin@smartmarket.ph', 'password' => 'password',
]));
echo "Login: " . (str_contains($body, 'Admin Dashboard') ? 'OK' : 'FAILED') . "\n";

[$code, $body] = curlReq("$base/admin/settings", $cookieJar);
preg_match('/name="csrf-token" content="([^"]+)"/', $body, $m2);
$csrf = $m2[1] ?? $csrf;

// Find the Livewire component snapshot/checksum for removeLogo call.
preg_match('/wire:snapshot="([^"]+)"/', $body, $snap);
if (empty($snap[1])) {
    echo "Could not find Livewire snapshot on settings page — aborting.\n";
    exit(1);
}
$snapshot = html_entity_decode($snap[1]);

// Livewire's update endpoint has a per-install hashed path, e.g.
// /livewire-4e572bd9/update — extract it from the page's own config
// rather than assuming /livewire/update.
preg_match('/"uri":"([^"]+)"/', $body, $uriMatch);
$updateUrl = isset($uriMatch[1]) ? str_replace('\/', '/', $uriMatch[1]) : "$base/livewire/update";
echo "Using update endpoint: $updateUrl\n";

$payload = json_encode([
    '_token' => $csrf,
    'components' => [[
        'snapshot' => $snapshot,
        'updates' => new stdClass(),
        'calls' => [[
            'path' => '',
            'method' => 'removeLogo',
            'params' => [],
        ]],
    ]],
]);

[$code, $body] = curlReq($updateUrl, $cookieJar, $payload, [
    'Content-Type: application/json',
    'X-Livewire: true',
    'X-CSRF-TOKEN: ' . $csrf,
]);
echo "POST $updateUrl (removeLogo) -> $code\n";
echo substr($body, 0, 800) . "\n";
