CREATE TABLE IF NOT EXISTS `0_ksf_cron_jobs` (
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
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_job_key` (`job_key`),
  KEY `idx_due` (`enabled`,`next_run_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
