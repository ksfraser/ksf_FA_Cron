# ksf_FA_Cron

Minimal FA cron/scheduler module for ksf_FA modules.

- Jobs stored in `0_ksf_cron_jobs` (module, hook, interval, enabled, next/last run).
- Runner is invoked by OS cron/CLI and calls `hook_invoke_all($hook, $payload)` for due jobs.
- Admin page: `pages/cron_jobs.php` (view/run/enable/disable).

## CLI
```sh
php modules/ksf_FA_Cron/src/run.php --company=0
```

OS cron example:
```cron
*/5 * * * * php /path/to/fa/modules/ksf_FA_Cron/src/run.php --company=0 >> /var/log/ksf_fa_cron.log 2>&1
```
