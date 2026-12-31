<?php
// CLI runner: php src/run.php --company=0
$company = 0;
foreach ($argv as $arg) {
    if (strpos($arg, '--company=') === 0) { $company = (int)substr($arg, 10); }
}

$faRoot = realpath(__DIR__ . '/../../..');
if ($faRoot === false || !file_exists($faRoot . '/config_db.php')) {
    fwrite(STDERR, "Cannot locate FA root from " . __DIR__ . "\n");
    exit(2);
}

$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$path_to_root = $faRoot;
chdir($faRoot);
include_once($faRoot . '/config_db.php');
include_once($faRoot . '/includes/db/connect_db.inc');
include_once($faRoot . '/includes/hooks.inc');
if (function_exists('set_global_connection')) { set_global_connection($company); }

$prefix = defined('TB_PREF') ? TB_PREF : ($company . '_');
require_once __DIR__ . '/Cron/CronJobRepository.php';
require_once __DIR__ . '/Cron/CronRunner.php';

$repo = new \Ksfraser\FrontAccounting\Cron\CronJobRepository($prefix);
$repo->ensureTable();
$runner = new \Ksfraser\FrontAccounting\Cron\CronRunner($repo, function (string $hook, array &$payload) {
    if (function_exists('hook_invoke_all')) {
        hook_invoke_all($hook, $payload);
    } else {
        $payload['error'] = 'hook_invoke_all not available';
    }
});

$results = $runner->runDue();
foreach ($results as $r) {
    echo sprintf("[%s] %s %s %sms %s\n", $r['status'], $r['job_key'], $r['hook'], $r['duration_ms'], $r['message']);
}
if (empty($results)) { echo "No due cron jobs.\n"; }
