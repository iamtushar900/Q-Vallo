<?php
/**
 * Login-page hit tracker — deliberately DB-less. Every open of login.php
 * increments a total + a per-day counter in data/hits.json, and a
 * client-triggered call to api/hit_geo.php adds a country/region tally.
 *
 * Concurrency safety: every read-modify-write uses flock() on the file
 * itself so two simultaneous hits can't clobber each other's increment.
 *
 * Persistence note: on Render's free tier the container filesystem
 * resets on every deploy (and can reset on cold-start), so these stats
 * are best-effort. See docs/DEPLOY-SUPABASE.md for the persistent path.
 */

const HITS_MAX_DAYS = 60; // keep the last N days of daily counts

function hitsFilePath() {
    return __DIR__ . '/../data/hits.json';
}

function hitsEmptyShape() {
    return ['total' => 0, 'daily' => [], 'countries' => [], 'regions' => []];
}

function hitsEnsureDir() {
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    // Belt-and-braces: forbid direct HTTP access even without a webserver rule
    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Order allow,deny\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n");
    }
    return $dir;
}

/** Read-only fetch, always returns the full shape (safe for callers). */
function readHits() {
    $p = hitsFilePath();
    if (!file_exists($p)) return hitsEmptyShape();
    $json = @file_get_contents($p);
    $data = json_decode((string)$json, true);
    if (!is_array($data)) return hitsEmptyShape();
    return array_merge(hitsEmptyShape(), $data);
}

/**
 * Atomically mutate the JSON file with the given callback.
 * Callback receives the current array-by-reference and mutates in place.
 */
function hitsAtomicUpdate(callable $mutator) {
    hitsEnsureDir();
    $p = hitsFilePath();
    $fp = @fopen($p, 'c+');
    if (!$fp) return false;
    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $data = json_decode((string)$raw, true);
        if (!is_array($data)) $data = hitsEmptyShape();
        $data = array_merge(hitsEmptyShape(), $data);
        $mutator($data);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return true;
}

/** Called on every load of login.php. Very cheap — one flock + one write. */
function recordLoginHit() {
    hitsAtomicUpdate(function (array &$d) {
        $d['total'] = (int)$d['total'] + 1;
        $today = date('Y-m-d');
        $d['daily'][$today] = (int)($d['daily'][$today] ?? 0) + 1;

        // Cap the daily map to the last HITS_MAX_DAYS so the JSON doesn't
        // grow forever.
        if (count($d['daily']) > HITS_MAX_DAYS) {
            ksort($d['daily']);
            $d['daily'] = array_slice($d['daily'], -HITS_MAX_DAYS, null, true);
        }
    });
}

/** Called by api/hit_geo.php once the IP → country/region lookup returns. */
function recordGeoHit($country, $region) {
    if (!$country) return;
    hitsAtomicUpdate(function (array &$d) use ($country, $region) {
        $c = strtoupper(substr((string)$country, 0, 2));
        $d['countries'][$c] = (int)($d['countries'][$c] ?? 0) + 1;
        if ($region) {
            $r = trim((string)$region);
            if ($r !== '') {
                $key = $c . ':' . $r;
                $d['regions'][$key] = (int)($d['regions'][$key] ?? 0) + 1;
            }
        }
    });
}

/** Turn ['IN'=>10,'US'=>3] into a rows list sorted desc for the pie chart. */
function hitsCountryRows(array $hits) {
    $c = $hits['countries'] ?? [];
    arsort($c);
    $rows = [];
    foreach ($c as $code => $n) $rows[] = ['code' => $code, 'count' => (int)$n];
    return $rows;
}

/** Fill in zero-count days so a bar chart shows a continuous timeline. */
function hitsDailyRows(array $hits, $days = 30) {
    $out = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} day"));
        $out[] = ['date' => $d, 'count' => (int)($hits['daily'][$d] ?? 0)];
    }
    return $out;
}
