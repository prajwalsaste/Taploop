<?php

/**
 * Isolated MySQL 8.0 Integration & Multi-Process Concurrency Test Suite.
 * STRICTLY targets `taploop_test_db` ONLY — refuses to run against `taploop_db`.
 */

$basePath = dirname(__DIR__);
$action = $argv[1] ?? 'suite';

// Force DB_DATABASE to taploop_test_db BEFORE booting Laravel
$_ENV['DB_DATABASE'] = 'taploop_test_db';
$_SERVER['DB_DATABASE'] = 'taploop_test_db';
putenv('DB_DATABASE=taploop_test_db');

require $basePath . '/vendor/autoload.php';
$app = require $basePath . '/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

// Override config cleanly even if .env had taploop_db cached
config([
    'database.default' => 'mysql',
    'database.connections.mysql.database' => 'taploop_test_db',
]);
Illuminate\Support\Facades\DB::purge('mysql');
Illuminate\Support\Facades\DB::reconnect('mysql');
Illuminate\Support\Facades\Cache::forgetDriver('database');

$activeDb = Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db')?->db;
if ($activeDb !== 'taploop_test_db') {
    fwrite(STDERR, "ABORTED: Connected DB is '{$activeDb}', expected 'taploop_test_db'.\n");
    exit(2);
}

// Worker sub-modes for real OS multi-process InnoDB lockForUpdate() race testing
if ($action === 'worker_redeem') {
    $voucherId = (int) $argv[2];
    $staffId = (int) $argv[3];
    $goAt = (float) $argv[4];
    while (microtime(true) < $goAt) {
        usleep(2000);
    }
    $voucher = App\Models\RewardVoucher::withoutGlobalScope('tenant')->findOrFail($voucherId);
    $staff = App\Models\User::findOrFail($staffId);
    try {
        app(App\Services\LoyaltyEngineService::class)->redeemVoucher($voucher, $staff, $staff->branch_id, 'Concurrent race test');
        echo "OK\n";
    } catch (Throwable $e) {
        echo 'ERR:' . get_class($e) . ':' . $e->getMessage() . "\n";
    }
    exit(0);
}

if ($action === 'worker_stamp') {
    $cardId = (int) $argv[2];
    $staffId = (int) $argv[3];
    $ref = $argv[4] === 'NONE' ? null : $argv[4];
    $goAt = (float) $argv[5];
    while (microtime(true) < $goAt) {
        usleep(2000);
    }
    $card = App\Models\CustomerCard::withoutGlobalScope('tenant')->findOrFail($cardId);
    $staff = App\Models\User::findOrFail($staffId);
    try {
        app(App\Services\LoyaltyEngineService::class)->awardStamps(
            card: $card,
            staff: $staff,
            stamps: 1,
            branchId: $staff->branch_id,
            purchaseReference: $ref
        );
        echo "OK\n";
    } catch (Throwable $e) {
        echo 'ERR:' . get_class($e) . ':' . $e->getMessage() . "\n";
    }
    exit(0);
}

echo "TapLoop Actual MySQL 8.0 Integration & Concurrency Suite\n";
echo "Target Database: {$activeDb} (MySQL " . Illuminate\Support\Facades\DB::selectOne('SELECT VERSION() AS v')->v . ")\n\n";

// 1. Fresh migrations & seeding strictly on isolated taploop_test_db
Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
echo "[PASS] 1. Migrated & seeded isolated taploop_test_db cleanly.\n";

$passed = 1;
$assert = function (bool $cond, string $label) use (&$passed): void {
    if (! $cond) {
        fwrite(STDERR, "[FAIL] {$label}\n");
        exit(1);
    }
    $passed++;
    echo "[PASS] {$passed}. {$label}\n";
};

$runParallelWorkers = function (string $workerMode, array $argsA, array $argsB): array {
    $php = PHP_BINARY;
    $script = __FILE__;
    $goAt = microtime(true) + 0.45;
    $cmds = [
        array_merge([$php, $script, $workerMode], $argsA, [(string) $goAt]),
        array_merge([$php, $script, $workerMode], $argsB, [(string) $goAt]),
    ];

    $procs = [];
    $pipesList = [];
    foreach ($cmds as $idx => $cmd) {
        $procs[$idx] = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipesList[$idx]);
    }

    $outputs = [];
    foreach ($procs as $idx => $proc) {
        fclose($pipesList[$idx][0]);
        $out = trim(stream_get_contents($pipesList[$idx][1]) . ' ' . stream_get_contents($pipesList[$idx][2]));
        fclose($pipesList[$idx][1]);
        fclose($pipesList[$idx][2]);
        proc_close($proc);
        $outputs[] = $out;
    }

    return $outputs;
};

// 2. Concurrent multi-process voucher redemption race on real MySQL InnoDB lockForUpdate()
$voucher = App\Models\RewardVoucher::withoutGlobalScope('tenant')->where('status', 'available')->firstOrFail();
$staff = App\Models\User::where('email', 'elena@ververoasters.com')->firstOrFail();
$beforeRedeemed = $voucher->card->rewards_redeemed;

[$outA, $outB] = $runParallelWorkers('worker_redeem', [$voucher->id, $staff->id], [$voucher->id, $staff->id]);
$okCount = (str_starts_with($outA, 'OK') ? 1 : 0) + (str_starts_with($outB, 'OK') ? 1 : 0);
$errCount = (str_contains($outA, 'DuplicateRedemptionException') ? 1 : 0) + (str_contains($outB, 'DuplicateRedemptionException') ? 1 : 0);
$assert($okCount === 1 && $errCount === 1, "Concurrent voucher redemption lockForUpdate(): 1 redeemed, 1 DuplicateRedemptionException ({$outA} | {$outB})");
$assert($voucher->fresh()->status === 'redeemed' && $voucher->card->fresh()->rewards_redeemed === ($beforeRedeemed + 1), 'MySQL persisted single redemption and incremented rewards_redeemed by exactly 1');

// 3. Concurrent multi-process stamp award serialization (no lost updates)
$marcusCard = App\Models\CustomerCard::withoutGlobalScope('tenant')->where('card_code', 'TL-VRVE-7120')->firstOrFail();
$beforeLifetime = $marcusCard->lifetime_stamps;
[$sOutA, $sOutB] = $runParallelWorkers('worker_stamp', [$marcusCard->id, $staff->id, 'NONE'], [$marcusCard->id, $staff->id, 'NONE']);
$assert(str_starts_with($sOutA, 'OK') && str_starts_with($sOutB, 'OK'), 'Concurrent multi-process stamp awards serialized cleanly on InnoDB');
$assert($marcusCard->fresh()->lifetime_stamps === ($beforeLifetime + 2), 'MySQL lifetime_stamps incremented cleanly by +2 with zero lost updates');

// 4. Concurrent duplicate purchase_reference protection
[$dOutA, $dOutB] = $runParallelWorkers('worker_stamp', [$marcusCard->id, $staff->id, 'INV-MYSQL-RACE-99'], [$marcusCard->id, $staff->id, 'INV-MYSQL-RACE-99']);
$dOk = (str_starts_with($dOutA, 'OK') ? 1 : 0) + (str_starts_with($dOutB, 'OK') ? 1 : 0);
$dErr = (str_contains($dOutA, 'ERR:') ? 1 : 0) + (str_contains($dOutB, 'ERR:') ? 1 : 0);
$assert($dOk === 1 && $dErr === 1, "Concurrent duplicate invoice/reference blocked (1 succeeded, 1 rejected)");

// 5. MySQL UNIQUE constraints (email, slug, voucher_code)
$dupBlocked = false;
try {
    App\Models\Tenant::create(['name' => 'Dup', 'slug' => 'verve-roasters', 'category' => 'cafe']);
} catch (Illuminate\Database\QueryException $e) {
    $dupBlocked = true;
}
$assert($dupBlocked, 'MySQL UNIQUE constraint enforces unique tenant slug');

// 6. Failed transaction rollback atomicity
$preStamps = $marcusCard->fresh()->current_stamps;
$preTxCount = App\Models\StampTransaction::withoutGlobalScope('tenant')->count();
try {
    Illuminate\Support\Facades\DB::transaction(function () use ($marcusCard, $staff) {
        $marcusCard->increment('current_stamps', 1);
        App\Models\StampTransaction::create([
            'tenant_id' => $marcusCard->tenant_id,
            'customer_card_id' => $marcusCard->id,
            'staff_user_id' => $staff->id,
            'type' => 'stamp_earned',
            'stamps_delta' => 1,
            'balance_after' => $marcusCard->current_stamps,
        ]);
        throw new RuntimeException('Simulated mid-transaction crash');
    });
} catch (RuntimeException) {
    // Expected
}
$assert(
    $marcusCard->fresh()->current_stamps === $preStamps
    && App\Models\StampTransaction::withoutGlobalScope('tenant')->count() === $preTxCount,
    'Failed transaction rolled back atomically in MySQL InnoDB'
);

// 7. Cross-tenant stamp isolation & Subscription limits
$lumenStaff = App\Models\User::where('email', 'devon@lumensalon.com')->firstOrFail();
$crossDenied = false;
try {
    app(App\Services\LoyaltyEngineService::class)->awardStamps($marcusCard, $lumenStaff, 1);
} catch (App\Exceptions\LoyaltyRuleException) {
    $crossDenied = true;
}
$assert($crossDenied, 'Cross-tenant stamp blocked by LoyaltyEngineService on MySQL');

$kiko = App\Models\Tenant::where('slug', 'kiko-matcha')->firstOrFail();
$verve = App\Models\Tenant::where('slug', 'verve-roasters')->firstOrFail();
$planSvc = app(App\Services\PlanFeatureService::class);
$assert(!$planSvc->canAddBranch($kiko) && $planSvc->canAddBranch($verve), 'PlanFeatureService branch quotas verified on MySQL');

echo "\nALL {$passed} MYSQL INTEGRATION & CONCURRENCY CHECKS PASSED ON '{$activeDb}'!\n";
