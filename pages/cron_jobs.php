<?php
$page_security = 'SA_KSF_CRON_VIEW';
$path_to_root = "../../..";
include_once($path_to_root . "/includes/session.inc");
add_access_extensions();
include_once($path_to_root . "/includes/ui.inc");
require_once __DIR__ . '/../src/Cron/CronJobRepository.php';
require_once __DIR__ . '/../src/Cron/CronRunner.php';

$repo = new \Ksfraser\FrontAccounting\Cron\CronJobRepository(TB_PREF);
$repo->ensureTable();

if (isset($_POST['run_due']) && $_SESSION['wa_current_user']->can_access_page('SA_KSF_CRON_MANAGE')) {
    $runner = new \Ksfraser\FrontAccounting\Cron\CronRunner($repo, function ($hook, &$payload) { if (function_exists('hook_invoke_all')) { hook_invoke_all($hook, $payload); } });
    $results = $runner->runDue();
    display_notification('Ran ' . count($results) . ' due job(s).');
}
if (isset($_GET['toggle']) && $_SESSION['wa_current_user']->can_access_page('SA_KSF_CRON_MANAGE')) {
    $id = (int)$_GET['toggle']; $enabled = (int)($_GET['enabled'] ?? 0);
    $repo->setEnabled($id, $enabled === 1);
    display_notification('Job updated.');
}

page(_("Cron Jobs"));
start_form();
submit_center('run_due', _("Run Due Jobs"));
end_form();

start_table(TABLESTYLE2, "width='95%'");
$th = array('ID','Key','Module','Hook','Interval(min)','Enabled','Last Run','Next Run','Status','Message','Action');
table_header($th);
foreach ($repo->all() as $row) {
    start_row();
    label_cell($row['id']);
    label_cell($row['job_key']);
    label_cell($row['module']);
    label_cell($row['hook']);
    label_cell($row['interval_minutes']);
    label_cell($row['enabled'] ? 'Yes' : 'No');
    label_cell($row['last_run_at']);
    label_cell($row['next_run_at']);
    label_cell($row['last_status']);
    label_cell(substr((string)$row['last_message'], 0, 120));
    $to = $row['enabled'] ? 0 : 1;
    $label = $row['enabled'] ? _('Disable') : _('Enable');
    echo "<td><a href='?toggle=".(int)$row['id']."&enabled=".$to."'>".$label."</a></td>";
    end_row();
}
end_table(1);
end_page();
