<?php
/**
 * Cek AU-01, AU-02, AU-03: cocokkan event audit dengan X-Request-Id dari hasil newman.
 * Jalankan dari akar repo E-5 (shell apa pun):
 *   php path/ke/cek-audit.php bukti/minggu-9/newman-hasil.json > bukti/minggu-9/AU-01_AU-02_AU-03_cek.txt
 */
$root = getcwd();
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AuditEvent;

$events = AuditEvent::orderBy('occurred_at')->get();
echo "== event audit di database (".$events->count().")\n";
foreach ($events as $e) {
    echo json_encode([
        'eventId' => $e->id, 'occurred_at' => (string) $e->occurred_at, 'action' => $e->action,
        'entity' => $e->entity_type.':'.$e->entity_id, 'actor' => $e->actor_role.' '.$e->actor_account_id,
        'before' => $e->before, 'after' => $e->after, 'result' => $e->result,
        'request_id' => $e->request_id, 'app_version' => $e->app_version,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
}

$file = $argv[1] ?? null;
if (! $file || ! is_file($file)) { echo "\n(beri path newman-hasil.json untuk pencocokan request id)\n"; exit(0); }

$report = json_decode(file_get_contents($file), true);
$sent = [];
foreach ($report['run']['executions'] as $ex) {
    if (! preg_match('/^(TC-\d+)\s+aksi/', $ex['item']['name'], $m)) { continue; }
    $h = [];
    foreach ($ex['request']['header'] as $x) { $h[strtolower($x['key'])] = $x['value']; }
    $sent[$m[1]] = ['rid' => $h['x-request-id'] ?? null, 'status' => $ex['response']['code']];
}

echo "\n== pencocokan dengan permintaan newman\n";
$must = ['TC-01' => 'MOM_FINALIZED', 'TC-07' => 'CHANGE_REQUEST_DECIDED'];
$ok = true;
foreach ($must as $tc => $action) {
    $found = $events->first(fn ($e) => $e->request_id === ($sent[$tc]['rid'] ?? null) && $e->action === $action);
    $ok = $ok && (bool) $found;
    printf("%s (%s, HTTP %s) request_id %s -> event %s: %s\n", $tc, $action, $sent[$tc]['status'] ?? '?', $sent[$tc]['rid'] ?? '?', $action, $found ? 'ADA, request_id sama' : 'TIDAK ADA');
}
$rejected = ['TC-02', 'TC-03', 'TC-05', 'TC-08', 'TC-09'];
foreach ($rejected as $tc) {
    $has = $events->contains(fn ($e) => $e->request_id === ($sent[$tc]['rid'] ?? null));
    $ok = $ok && ! $has;
    printf("%s (HTTP %s, ditolak) request_id %s -> event audit: %s\n", $tc, $sent[$tc]['status'] ?? '?', $sent[$tc]['rid'] ?? '?', $has ? 'ADA (SALAH)' : 'tidak ada (benar)');
}
$expected = count($must);
printf("\njumlah event audit = %d (diharapkan %d)\nHASIL: %s\n", $events->count(), $expected, ($ok && $events->count() === $expected) ? 'LULUS' : 'GAGAL');
