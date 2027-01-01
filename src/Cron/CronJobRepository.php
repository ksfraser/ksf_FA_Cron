<?php
namespace Ksfraser\FrontAccounting\Cron;

class CronJobRepository {
    /** @var string */
    private $table;
    public function __construct(string $tablePrefix = '0_') {
        $this->table = $tablePrefix . 'ksf_cron_jobs';
    }
    public function getTable(): string { return $this->table; }

    public function ensureTable(): void {
        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `job_key` varchar(64) NOT NULL,
          `module` varchar(64) NOT NULL,
          `hook` varchar(128) NOT NULL,
          `description` varchar(255) DEFAULT NULL,
          `interval_minutes` int(11) NOT NULL DEFAULT 60,
          `enabled` tinyint(1) NOT NULL DEFAULT 1,
          `last_run_at` datetime DEFAULT NULL,
          `next_run_at` datetime DEFAULT NULL,
          `last_status` varchar(32) DEFAULT NULL,
          `last_message` text,
          `last_duration_ms` int(11) DEFAULT NULL,
          `payload` text,
          `one_shot` tinyint(1) NOT NULL DEFAULT 0,
          `created_at` datetime NOT NULL,
          `updated_at` datetime NOT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uniq_job_key` (`job_key`),
          KEY `idx_due` (`enabled`,`next_run_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        db_query($sql, 'Failed to ensure cron jobs table');

        $this->ensureColumn('payload', 'TEXT NULL');
        $this->ensureColumn('one_shot', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    private function ensureColumn(string $column, string $definition): void {
        $res = db_query("SHOW COLUMNS FROM `{$this->table}` LIKE " . db_escape($column), 'Failed to inspect cron jobs columns');
        if ($res === false || !db_fetch_assoc($res)) {
            db_query("ALTER TABLE `{$this->table}` ADD COLUMN `{$column}` {$definition}", 'Failed to add cron jobs column');
        }
    }

    public function upsert(string $jobKey, string $module, string $hook, string $description, int $intervalMinutes): void {
        $now = date('Y-m-d H:i:s');
        $sql = "INSERT INTO `{$this->table}` (job_key,module,hook,description,interval_minutes,enabled,next_run_at,created_at,updated_at)
                VALUES (" . db_escape($jobKey) . "," . db_escape($module) . "," . db_escape($hook) . "," . db_escape($description) . "," . (int)$intervalMinutes . ",1," . db_escape($now) . "," . db_escape($now) . "," . db_escape($now) . ")
                ON DUPLICATE KEY UPDATE module=VALUES(module),hook=VALUES(hook),description=VALUES(description),interval_minutes=VALUES(interval_minutes),updated_at=VALUES(updated_at)";
        db_query($sql, 'Failed to upsert cron job');
    }

    /** @return array<int,array<string,mixed>> */
    public function all(): array {
        $res = db_query("SELECT * FROM `{$this->table}` ORDER BY module, job_key", 'Failed to list cron jobs');
        $rows = [];
        while ($row = db_fetch_assoc($res)) { $rows[] = $row; }
        return $rows;
    }

    /** @return array<int,array<string,mixed>> */
    public function due(string $now): array {
        $res = db_query("SELECT * FROM `{$this->table}` WHERE enabled=1 AND (next_run_at IS NULL OR next_run_at <= " . db_escape($now) . ") ORDER BY next_run_at, id", 'Failed to list due cron jobs');
        $rows = [];
        while ($row = db_fetch_assoc($res)) { $rows[] = $row; }
        return $rows;
    }

    public function markRun(int $id, string $status, string $message, int $durationMs, int $intervalMinutes): void {
        $now = date('Y-m-d H:i:s');
        $next = date('Y-m-d H:i:s', time() + max(1, $intervalMinutes) * 60);
        $oneShot = false;
        $rowRes = db_query("SELECT one_shot FROM `{$this->table}` WHERE id=" . (int)$id, 'Failed to inspect cron job');
        if ($rowRes !== false && ($row = db_fetch_assoc($rowRes))) {
            $oneShot = !empty($row['one_shot']);
        }
        $enabledSql = ($oneShot && $status === 'ok') ? ', enabled=0' : '';
        $sql = "UPDATE `{$this->table}` SET last_run_at=" . db_escape($now) . ", next_run_at=" . db_escape($next)
            . ", last_status=" . db_escape($status) . ", last_message=" . db_escape($message)
            . ", last_duration_ms=" . (int)$durationMs . ", updated_at=" . db_escape($now)
            . $enabledSql
            . " WHERE id=" . (int)$id;
        db_query($sql, 'Failed to update cron job run');
    }

    public function scheduleOnce(
        string $jobKey,
        string $module,
        string $hook,
        string $description,
        int $delayMinutes,
        array $payload = []
    ): void {
        $now = date('Y-m-d H:i:s');
        $next = date('Y-m-d H:i:s', time() + max(1, $delayMinutes) * 60);
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            $encoded = '{}';
        }
        $stored = base64_encode($encoded);
        $sql = "INSERT INTO `{$this->table}` (job_key,module,hook,description,interval_minutes,enabled,one_shot,payload,next_run_at,created_at,updated_at)
                VALUES (" . db_escape($jobKey) . "," . db_escape($module) . "," . db_escape($hook) . "," . db_escape($description) . ","
                . (int)max(1, $delayMinutes) . ",1,1," . db_escape($stored) . "," . db_escape($next) . "," . db_escape($now) . "," . db_escape($now) . ")
                ON DUPLICATE KEY UPDATE module=VALUES(module),hook=VALUES(hook),description=VALUES(description),
                    interval_minutes=VALUES(interval_minutes),enabled=1,one_shot=1,payload=VALUES(payload),
                    next_run_at=VALUES(next_run_at),last_status=NULL,last_message=NULL,updated_at=VALUES(updated_at)";
        db_query($sql, 'Failed to schedule cron job');
    }

    public function setEnabled(int $id, bool $enabled): void {
        $now = date('Y-m-d H:i:s');
        db_query("UPDATE `{$this->table}` SET enabled=" . ($enabled ? 1 : 0) . ", updated_at=" . db_escape($now) . " WHERE id=" . (int)$id, 'Failed to update cron job');
    }
}
