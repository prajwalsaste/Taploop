<?php

/**
 * Production-like Multi-Worker Local Load Test Harness for TapLoop SaaS.
 * Starts Apache 2.4 (mpm_winnt, 256 threads) + mod_proxy_fcgi balancing across
 * 10 persistent PHP 8.4 FastCGI (php-cgi.exe) workers with OPcache enabled,
 * strictly targeting isolated `taploop_test_db`.
 */

$basePath = dirname(__DIR__);
$phpCgiExe = 'P:/Development/php84/php-cgi.exe';
$httpdExe = 'P:/xampp/apache/bin/httpd.exe';
$apacheRoot = 'P:/xampp/apache';
$publicRoot = str_replace('\\', '/', $basePath . '/public');
$workers = 10;
$basePort = 9101;
$proxyPort = 8090;
$baseUrl = "http://127.0.0.1:{$proxyPort}";

$_ENV['DB_DATABASE'] = 'taploop_test_db';
$_SERVER['DB_DATABASE'] = 'taploop_test_db';
putenv('DB_DATABASE=taploop_test_db');

require $basePath . '/vendor/autoload.php';
$app = require $basePath . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.database' => 'taploop_test_db']);
Illuminate\Support\Facades\DB::purge('mysql');
Illuminate\Support\Facades\DB::reconnect('mysql');
Illuminate\Support\Facades\Cache::forgetDriver('database');

if (Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db')?->db !== 'taploop_test_db') {
    fwrite(STDERR, "Refusing load test: not connected to taploop_test_db\n");
    exit(2);
}

$tagToken = App\Models\QrCode::withoutGlobalScope('tenant')->where('is_active', true)->value('token') ?? '';
$cardId = App\Models\CustomerCard::withoutGlobalScope('tenant')->value('id') ?? 1;

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'taploop_fcgi_' . getmypid();
@mkdir($tmpDir, 0777, true);
$confPath = $tmpDir . DIRECTORY_SEPARATOR . 'httpd.conf';
$pidPath = str_replace('\\', '/', $tmpDir . DIRECTORY_SEPARATOR . 'httpd.pid');
$errLogPath = str_replace('\\', '/', $tmpDir . DIRECTORY_SEPARATOR . 'error.log');

$balancerMembers = '';
for ($i = 0; $i < $workers; $i++) {
    $p = $basePort + $i;
    $balancerMembers .= "    BalancerMember fcgi://127.0.0.1:{$p} max=1 acquire=15000 enablereuse=on\n";
}

$httpdConf = <<<CONF
ServerRoot "{$apacheRoot}"
Listen 127.0.0.1:{$proxyPort}
ServerName 127.0.0.1:{$proxyPort}
PidFile "{$pidPath}"
ErrorLog "{$errLogPath}"
LogLevel warn
Timeout 60
KeepAlive Off
ThreadsPerChild 256
MaxConnectionsPerChild 0

LoadModule authn_core_module modules/mod_authn_core.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule mime_module modules/mod_mime.so
LoadModule dir_module modules/mod_dir.so
LoadModule alias_module modules/mod_alias.so
LoadModule headers_module modules/mod_headers.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule slotmem_shm_module modules/mod_slotmem_shm.so
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_fcgi_module modules/mod_proxy_fcgi.so
LoadModule proxy_balancer_module modules/mod_proxy_balancer.so
LoadModule lbmethod_bybusyness_module modules/mod_lbmethod_bybusyness.so

DocumentRoot "{$publicRoot}"

<Directory "{$publicRoot}">
    AllowOverride None
    Require all granted
</Directory>

<Proxy "balancer://fcgicluster">
{$balancerMembers}
    ProxySet lbmethod=bybusyness
</Proxy>

ProxyPass /build/ !
ProxyPass /storage/ !
ProxyPass /favicon.ico !
ProxyPassMatch "^/(.*)$" "balancer://fcgicluster/{$publicRoot}/index.php"
ProxyFCGISetEnvIf "true" SCRIPT_FILENAME "{$publicRoot}/index.php"
CONF;

file_put_contents($confPath, $httpdConf);

$procs = [];
$pipes = [];
$cleanup = function () use (&$procs, &$pipes, $tmpDir, $pidPath): void {
    foreach ($procs as $i => $proc) {
        if (is_resource($proc)) {
            $status = proc_get_status($proc);
            if ($status['running']) {
                exec('taskkill /F /T /PID ' . $status['pid'] . ' >NUL 2>&1');
            }
            @fclose($pipes[$i][0]);
            @fclose($pipes[$i][1]);
            @fclose($pipes[$i][2]);
            @proc_close($proc);
        }
    }
    if (file_exists($pidPath)) {
        $pid = (int) trim((string) file_get_contents($pidPath));
        if ($pid > 0) {
            exec("taskkill /F /T /PID {$pid} >NUL 2>&1");
        }
    }
    @array_map('unlink', glob($tmpDir . '/*') ?: []);
    @rmdir($tmpDir);
};
register_shutdown_function($cleanup);

echo "Starting {$workers} PHP 8.4 FastCGI (php-cgi.exe + OPcache) workers + Apache mpm_winnt on {$baseUrl} (DB: taploop_test_db)...\n";

$workerEnv = getenv();
$workerEnv['DB_DATABASE'] = 'taploop_test_db';
$workerEnv['APP_ENV'] = 'local';
$workerEnv['PHP_FCGI_MAX_REQUESTS'] = '0';

for ($i = 0; $i < $workers; $i++) {
    $port = $basePort + $i;
    $cmd = [
        $phpCgiExe,
        '-d', 'zend_extension=php_opcache',
        '-d', 'opcache.enable=1',
        '-d', 'opcache.memory_consumption=128',
        '-d', 'opcache.max_accelerated_files=10000',
        '-d', 'opcache.validate_timestamps=0',
        '-b', "127.0.0.1:{$port}",
    ];
    $p = [];
    $procs[] = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p, $basePath, $workerEnv);
    $pipes[] = $p;
}

$apacheP = [];
$procs[] = proc_open([$httpdExe, '-f', str_replace('\\', '/', $confPath), '-X'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $apacheP, $apacheRoot, $workerEnv);
$pipes[] = $apacheP;

$ready = false;
for ($attempt = 0; $attempt < 40; $attempt++) {
    $fp = @fsockopen('127.0.0.1', $proxyPort, $errno, $errstr, 0.2);
    if ($fp) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(200000);
}
if (! $ready) {
    fwrite(STDERR, "Apache FastCGI proxy failed to start on {$proxyPort}. Log:\n" . @file_get_contents($errLogPath) . "\n");
    exit(1);
}

// Sanity check & warm all 10 OPcache workers
for ($w = 0; $w < $workers * 2; $w++) {
    $ch = curl_init($baseUrl . '/');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($w === 0 && $code !== 200) {
        fwrite(STDERR, "Sanity check HTTP {$code} on {$baseUrl}/. Body: " . substr((string) $body, 0, 250) . "\nApache err: " . @file_get_contents($errLogPath) . "\n");
        exit(1);
    }
}
echo "Sanity check OK (HTTP 200) and all {$workers} OPcache FastCGI workers warmed.\n";

$loginAndGetCookieFile = function (string $email, string $password, string $jarName) use ($baseUrl, $tmpDir): string {
    $cookieFile = $tmpDir . DIRECTORY_SEPARATOR . $jarName;
    $ch = curl_init($baseUrl . '/login');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile]);
    $html = curl_exec($ch);
    curl_close($ch);

    preg_match('/name="_token"\s+value="([^"]+)"/', (string) $html, $m);
    $csrf = $m[1] ?? '';

    $ch = curl_init($baseUrl . '/login');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['_token' => $csrf, 'email' => $email, 'password' => $password]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
    ]);
    curl_exec($ch);
    curl_close($ch);

    return $cookieFile;
};

$ownerCookie = $loginAndGetCookieFile('maya@ververoasters.com', 'Password!2026', 'owner.cookies');
$custCookie = $loginAndGetCookieFile('chloe@example.com', 'Password!2026', 'cust.cookies');

$scenarios = [
    ['label' => 'Public Landing (/)', 'path' => '/', 'cookie' => null, 'expect_text' => 'TapLoop'],
    ['label' => 'Public Storefront WITH Tracking (/b/verve-roasters)', 'path' => '/b/verve-roasters', 'cookie' => null, 'expect_text' => 'Verve Roasters'],
    ['label' => "QR Tag Resolution (/t/{$tagToken})", 'path' => "/t/{$tagToken}", 'cookie' => null, 'expect_text' => 'Iced Oat Cortado'],
    ['label' => 'Customer Auth Page (/customer/auth)', 'path' => '/customer/auth', 'cookie' => null, 'expect_text' => 'Mobile Number Login'],
    ['label' => 'Merchant Login Page (/login)', 'path' => '/login', 'cookie' => null, 'expect_text' => 'Sign in to your workspace'],
    ['label' => "Digital Loyalty Card (/wallet/cards/{$cardId})", 'path' => "/wallet/cards/{$cardId}", 'cookie' => $custCookie, 'expect_text' => 'Verve Roast Club'],
    ['label' => 'Business Owner Dashboard (/app)', 'path' => '/app', 'cookie' => $ownerCookie, 'expect_text' => 'Operations Overview'],
    ['label' => 'Merchant Live Polling (/app/live-metrics)', 'path' => '/app/live-metrics', 'cookie' => $ownerCookie, 'expect_text' => '"ok":true'],
];

$levels = [50, 100, 250, 500];

$mysqlStart = (int) (Illuminate\Support\Facades\DB::selectOne("SHOW GLOBAL STATUS LIKE 'Queries'")->Value ?? 0);
$cpuStart = microtime(true);

echo "\n" . str_repeat('=', 96) . "\n";
echo "PRODUCTION-LIKE BENCHMARK (Content-Verified, Live Engagement Tracking Enabled, 10 OPcache Workers)\n";
echo str_repeat('=', 96) . "\n\n";

$totalHttpRequests = 0;

foreach ($scenarios as $sc) {
    echo "=== {$sc['label']} ===\n";
    foreach ($levels as $concurrency) {
        $mh = curl_multi_init();
        $handles = [];
        $t0 = microtime(true);

        for ($i = 0; $i < $concurrency; $i++) {
            $ch = curl_init($baseUrl . $sc['path']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_FORBID_REUSE => true,
                CURLOPT_FRESH_CONNECT => true,
                CURLOPT_HTTPHEADER => ['Connection: close', 'Accept: text/html,application/json'],
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 15,
            ]);
            if ($sc['cookie']) {
                curl_setopt($ch, CURLOPT_COOKIEFILE, $sc['cookie']);
            }
            curl_multi_add_handle($mh, $ch);
            $handles[] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.1);
            }
        } while ($active && $status === CURLM_OK);

        $elapsed = max(0.001, microtime(true) - $t0);
        $latencies = [];
        $errors = 0;
        $contentFails = 0;

        foreach ($handles as $ch) {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = (string) curl_multi_getcontent($ch);
            $latencies[] = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
            if ($code !== 200) {
                $errors++;
            } elseif (! str_contains($body, $sc['expect_text'])) {
                $errors++;
                $contentFails++;
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        $totalHttpRequests += $concurrency;

        sort($latencies);
        $avg = round(array_sum($latencies) / $concurrency, 1);
        $p95 = round($latencies[max(0, (int) ceil($concurrency * 0.95) - 1)] ?? 0, 1);
        $rps = round($concurrency / $elapsed, 1);
        $errPct = round(($errors / $concurrency) * 100, 1);

        echo sprintf("Concurrency %-3d | Avg: %7.1f ms | P95: %7.1f ms | RPS: %6.1f | Errors: %d (%4.1f%%)%s\n", $concurrency, $avg, $p95, $rps, $errors, $errPct, $contentFails > 0 ? " [contentFail={$contentFails}]" : '');
        usleep(400000);
    }
    echo "\n";
}

$totalSec = max(0.1, microtime(true) - $cpuStart);
$mysqlEnd = (int) (Illuminate\Support\Facades\DB::selectOne("SHOW GLOBAL STATUS LIKE 'Queries'")->Value ?? 0);
$mysqlDelta = $mysqlEnd - $mysqlStart;

$memOutput = shell_exec('powershell -NoProfile -Command "$p=Get-Process php-cgi,httpd -ErrorAction SilentlyContinue; [PSCustomObject]@{Count=$p.Count; MemMB=[math]::Round(($p|Measure-Object WorkingSet64 -Sum).Sum/1MB,1); CpuSec=[math]::Round(($p|Measure-Object CPU -Sum).Sum,1)} | ConvertTo-Json -Compress"');
echo "Total HTTP Requests: {$totalHttpRequests} in " . round($totalSec, 1) . "s | MySQL Queries Executed: {$mysqlDelta} (" . round($mysqlDelta / $totalSec, 1) . " QPS)\n";
echo "Worker Pool Footprint: " . trim((string) $memOutput) . "\n";
