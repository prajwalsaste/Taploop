<?php

// Controlled local load test runner for TapLoop SaaS (curl_multi)
// Measures avg latency, P95 latency, RPS, error rate, and memory usage across concurrency tiers.

$baseUrl = $argv[1] ?? 'http://127.0.0.1:8000';
$levels = [50, 100, 250, 500];
$endpoints = [
    'Public Landing (/)' => '/?load=1',
    'Public Business & Menu (/b/verve-roasters)' => '/b/verve-roasters',
    'Login Page (/login)' => '/login',
];

echo "TapLoop Local Load Test against {$baseUrl}\n";
echo "PHP: " . PHP_VERSION . " | OS: " . PHP_OS_FAMILY . "\n\n";

foreach ($endpoints as $label => $path) {
    echo "=== {$label} ===\n";
    foreach ($levels as $concurrency) {
        $mh = curl_multi_init();
        $handles = [];
        $startBatch = microtime(true);

        for ($i = 0; $i < $concurrency; $i++) {
            $ch = curl_init($baseUrl . $path);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
            curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Connection: close']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_multi_add_handle($mh, $ch);
            $handles[] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.5);
            }
        } while ($active && $status === CURLM_OK);

        $totalBatchSec = max(0.001, microtime(true) - $startBatch);
        $latenciesMs = [];
        $errors = 0;

        foreach ($handles as $ch) {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $timeMs = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
            $latenciesMs[] = $timeMs;
            if ($code < 200 || $code >= 400) {
                $errors++;
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);

        sort($latenciesMs);
        $count = count($latenciesMs);
        $avgMs = round(array_sum($latenciesMs) / max(1, $count), 1);
        $p95Idx = max(0, (int) ceil($count * 0.95) - 1);
        $p95Ms = round($latenciesMs[$p95Idx] ?? 0, 1);
        $rps = round($count / $totalBatchSec, 1);
        $errPct = round(($errors / max(1, $count)) * 100, 1);

        echo sprintf(
            "Concurrency %-3d | Avg: %7.1f ms | P95: %7.1f ms | RPS: %6.1f | Errors: %d (%4.1f%%)\n",
            $concurrency,
            $avgMs,
            $p95Ms,
            $rps,
            $errors,
            $errPct
        );
    }
    echo "\n";
}

echo "Runner peak memory: " . round(memory_get_peak_usage(true) / 1048576, 2) . " MB\n";
