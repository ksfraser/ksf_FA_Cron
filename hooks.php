<?php
define('SS_ksf_FA_Cron', 201 << 8);
if (!defined('SA_KSF_CRON_VIEW')) {
    define('SA_KSF_CRON_VIEW', SS_ksf_FA_Cron | 1);
    define('SA_KSF_CRON_MANAGE', SS_ksf_FA_Cron | 2);
}

class hooks_ksf_FA_Cron extends hooks {
    var $module_name = 'ksf_FA_Cron';
    var $version = '0.1.0';

    function install_tabs($app) { }

    function install_options($app) {
        global $path_to_root;
        if (!isset($app->add_lapp_function)) { return; }
        $app->add_lapp_function(2, _('Cron Jobs'), $path_to_root . '/modules/ksf_FA_Cron/pages/cron_jobs.php', 'SA_KSF_CRON_VIEW');
    }

    function install_access() {
        $security_sections[SS_ksf_FA_Cron] = _("Cron / Scheduler");
        $security_areas['SA_KSF_CRON_VIEW'] = array(SS_ksf_FA_Cron | 1, _("View cron jobs"));
        $security_areas['SA_KSF_CRON_MANAGE'] = array(SS_ksf_FA_Cron | 2, _("Manage cron jobs"));
        return array($security_areas, $security_sections);
    }

    function activate_extension($company, $check_only = true) {
        if ($check_only) { return true; }
        $this->update_databases($company, array('0_ksf_cron_jobs.sql' => array('ksf_cron_jobs')), false);
        return true;
    }
}
