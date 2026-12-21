<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Modules\Tenancy\Services\DocumentSequenceService;
use App\Support\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$mode = $argv[1] ?? 'run';

if ($mode === 'worker') {
    $tenantId = $argv[2];
    $fyId = $argv[3];
    /** @var TenantContext $ctx */
    $ctx = app(TenantContext::class);
    $ctx->set($tenantId);
    try {
        /** @var DocumentSequenceService $svc */
        $svc = app(DocumentSequenceService::class);
        echo $svc->nextNumber($tenantId, $fyId, 'commercial_invoice', 'CONC-')."\n";
    } finally {
        $ctx->clear();
    }
    exit(0);
}

$tenantId = (string) Str::uuid7();
$fyId = (string) Str::uuid7();
$now = now('UTC');

DB::table('tenants')->insert([
    'id' => $tenantId,
    'slug' => 'conc-50-'.Str::random(6),
    'status' => 'trial',
    'data_region' => 'oci-in',
    'created_at' => $now,
    'updated_at' => $now,
]);

/** @var TenantContext $ctx */
$ctx = app(TenantContext::class);
$ctx->set($tenantId);
try {
    DB::table('financial_years')->insert([
        'id' => $fyId,
        'tenant_id' => $tenantId,
        'label' => 'FY 2026-27',
        'starts_on' => '2026-04-01',
        'ends_on' => '2027-03-31',
        'is_current' => true,
        'is_closed' => false,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
} finally {
    $ctx->clear();
}

$procs = [];
$pipesList = [];
$workerCount = 50;
$script = __FILE__;

for ($i = 0; $i < $workerCount; $i++) {
    $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open("php {$script} worker {$tenantId} {$fyId}", $desc, $pipes);
    if (! is_resource($proc)) {
        fwrite(STDERR, "Failed to spawn worker {$i}\n");
        exit(1);
    }
    fclose($pipes[0]);
    $procs[] = $proc;
    $pipesList[] = $pipes;
}

$results = [];
$errors = [];

foreach ($procs as $i => $proc) {
    $out = trim((string) stream_get_contents($pipesList[$i][1]));
    $err = trim((string) stream_get_contents($pipesList[$i][2]));
    fclose($pipesList[$i][1]);
    fclose($pipesList[$i][2]);
    $exit = proc_close($proc);

    if ($exit !== 0 || $out === '') {
        $errors[] = "Worker {$i} exit={$exit} stderr={$err}";
    } else {
        $results[] = $out;
    }
}

// Cleanup temporary test tenant cleanly.
DB::table('tenants')->where('id', $tenantId)->delete();

if ($errors !== []) {
    echo 'FAIL: '.count($errors)." worker errors\n";
    echo implode("\n", array_slice($errors, 0, 5))."\n";
    exit(1);
}

$unique = array_values(array_unique($results));
sort($unique);
$expected = [];
for ($n = 1; $n <= $workerCount; $n++) {
    $expected[] = 'CONC-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
}

if ($unique !== $expected) {
    echo 'FAIL: Expected 50 sequential unique numbers, got '.count($unique).' unique out of '.count($results)."\n";
    echo 'First 5: '.implode(', ', array_slice($unique, 0, 5))."\n";
    echo 'Last 5: '.implode(', ', array_slice($unique, -5))."\n";
    exit(1);
}

echo "PASS: 50 parallel processes allocated CONC-0001..CONC-0050 (50 unique, 0 duplicates, 0 gaps, 0 errors)\n";
