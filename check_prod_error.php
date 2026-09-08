<?php
$base = 'https://smart-market-mgsl.onrender.com';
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

[$code, $body] = curlReq("$base/login", $cookieJar, http_build_query([
    '_token' => $csrf, 'login' => 'admin@smartmarket.ph', 'password' => 'password',
]));
echo "Login: " . (str_contains($body, 'Admin Dashboard') ? 'OK' : 'FAILED') . "\n";

[$code, $body] = curlReq("$base/admin/error-logs", $cookieJar);
echo "GET /admin/error-logs -> $code\n";

// Dump a chunk of the body around the first log entry to inspect it.
file_put_contents(__DIR__ . '/prod_errorlog_page.html', $body);
echo "Saved to prod_errorlog_page.html (" . strlen($body) . " bytes)\n";

// Try to extract visible message text.
if (preg_match_all('/<p[^>]*class="[^"]*font-mono[^"]*"[^>]*>(.*?)<\/p>/s', $body, $matches)) {
    foreach (array_slice($matches[1], 0, 5) as $m) {
        echo "---\n" . trim(strip_tags($m)) . "\n";
    }
}
