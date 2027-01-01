<?php
namespace Ksfraser\FrontAccounting\Cron;

class CronRunner {
    /** @var CronJobRepository */
    private $repo;
    /** @var callable */
    private $invoker;
    /** @var callable */
    private $clock;

    /**
     * @param callable $invoker function(string $hook, array &$payload): void
     * @param callable|null $clock function(): string
     */
    public function __construct(CronJobRepository $repo, callable $invoker, $clock = null) {
        $this->repo = $repo;
        $this->invoker = $invoker;
        $this->clock = $clock ?: function () { return date('Y-m-d H:i:s'); };
    }

    /** @return array<int,array<string,mixed>> */
    public function runDue(): array {
        $now = (string)call_user_func($this->clock);
        $results = [];
        foreach ($this->repo->due($now) as $job) {
            $results[] = $this->runJob($job);
        }
        return $results;
    }

    /** @param array<string,mixed> $job */
    public function runJob(array $job): array {
        $start = microtime(true);
        $payload = [
            'job_key' => $job['job_key'],
            'module' => $job['module'],
            'hook' => $job['hook'],
            'triggered_at' => date('c'),
        ];
        if (!empty($job['payload'])) {
            $stored = is_string($job['payload']) ? json_decode($job['payload'], true) : $job['payload'];
            if (!is_array($stored) && is_string($job['payload'])) {
                $decoded = base64_decode($job['payload'], true);
                if ($decoded !== false) {
                    $stored = json_decode($decoded, true);
                }
            }
            if (is_array($stored)) {
                $payload = array_merge($payload, $stored);
            }
        }
        $status = 'ok';
        $message = 'ok';
        try {
            $invoker = $this->invoker;
            $invoker((string)$job['hook'], $payload);
            if (isset($payload['error']) && $payload['error']) {
                $status = 'error';
                $message = (string)$payload['error'];
            } elseif (isset($payload['message'])) {
                $message = (string)$payload['message'];
            }
        } catch (\Throwable $e) {
            $status = 'error';
            $message = $e->getMessage();
        }
        $durationMs = (int)round((microtime(true) - $start) * 1000);
        $this->repo->markRun((int)$job['id'], $status, $message, $durationMs, (int)$job['interval_minutes']);
        return ['job_key' => $job['job_key'], 'hook' => $job['hook'], 'status' => $status, 'message' => $message, 'duration_ms' => $durationMs];
    }
}
