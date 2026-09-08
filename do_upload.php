<?php
// Uploads a logo file to a given Smart Market instance (local or production)
// through the real HTTP form flow, exactly as a browser would.
$base = $argv[1] ?? 'https://smart_market.test';
$file = $argv[2] ?? (__DIR__ . '/new-logo-compressed.png');

$cookieJar = tempnam(sys_get_temp_dir(), 'cj');

function curlReq($url, $cookieJar, $post = null) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieJar,
        CURLOPT_COOKIEFILE => $cookieJar,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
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
echo "1. GET /login -> $code\n";

[$code, $body] = curlReq("$base/login", $cookieJar, http_build_query([
    '_token' => $csrf, 'login' => 'admin@smartmarket.ph', 'password' => 'password',
]));
echo "2. POST /login -> $code, " . (str_contains($body, 'Admin Dashboard') ? 'logged in' : 'LOGIN FAILED') . "\n";

[$code, $body] = curlReq("$base/admin/settings", $cookieJar);
preg_match('/name="csrf-token" content="([^"]+)"/', $body, $m2);
if (! empty($m2[1])) $csrf = $m2[1];
echo "3. GET /admin/settings -> $code\n";

$cfile = new CURLFile($file, 'image/png', 'new-logo.png');
$start = microtime(true);
[$code, $body] = curlReq("$base/admin/settings/logo", $cookieJar, [
    '_token' => $csrf,
    'logo' => $cfile,
]);
$elapsed = round(microtime(true) - $start, 2);
echo "4. POST /admin/settings/logo -> HTTP $code in {$elapsed}s\n";
echo "   Shows 'Change logo': " . (str_contains($body, 'Change logo') ? 'YES' : 'NO') . "\n";
echo "   Shows 'Using default': " . (str_contains($body, 'Using default') ? 'YES (bug)' : 'NO (custom logo active)') . "\n";
preg_match('/text-red-500[^>]*>([^<]{0,120})/', $body, $err);
echo "   Validation error: " . (isset($err[1]) ? trim($err[1]) : 'none') . "\n";
