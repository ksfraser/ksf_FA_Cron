# BR-CRON-001 — Cron/Scheduler for FA modules

## Need
FA modules need scheduled/background execution (sync queues, maintenance) without web-request threads.

## Rules
- Jobs are registered in DB with module/hook/interval/enabled/next_run_at.
- Runner executes due jobs by invoking FA hook `hook_invoke_all(<hook>, payload)`.
- Runner records last_run_at/status/message/duration; failures do not block other jobs.
- Admin UI allows view and manual run; management requires SA_KSF_CRON_MANAGE.
