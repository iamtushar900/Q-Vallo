<?php
/**
 * Called asynchronously from the login page after it renders. Resolves the
 * visitor's IP to a country + region using a free no-key HTTPS service and
 * merges the result into the same JSON file the synchronous recordLoginHit()
 * writes to. Never blocks the login page — this is fire-and-forget.
 *
 * Returns 204 on every path so the client-side fetch never surfaces errors
 * to the user; the value is purely diagnostic anyway.
 */

require_once __DIR__ . '/../includes/hits.php';

// Real client IP behind Render/Cloudflare/any front proxy.
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
if (strpos($ip, ',') !== false) $ip = trim(explode(',', $ip)[0]);
$ip = trim($ip);

$isPublic = $ip !== ''
    && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

if (!$isPublic) {
    http_response_code(204);
    exit;
}

// ipwho.is: free, no key, HTTPS, ~10k/mo per IP. Fields: country_code, region.
$ctx = stream_context_create([
    'http' => ['timeout' => 3, 'ignore_errors' => true, 'user_agent' => 'Q-Vallo/1.0'],
]);
$body = @file_get_contents('https://ipwho.is/' . urlencode($ip), false, $ctx);
if (is_string($body) && $body !== '') {
    $j = json_decode($body, true);
    if (is_array($j) && !empty($j['success'])) {
        $country = $j['country_code'] ?? null;
        $region  = $j['region']       ?? null;
        recordGeoHit($country, $region);
    }
}

http_response_code(204);
