<?php
namespace Ksfraser\FrontAccounting\Cron\Tests;

use PHPUnit\Framework\TestCase;
use Ksfraser\FrontAccounting\Cron\CronRunner;
use Ksfraser\FrontAccounting\Cron\CronJobRepository;

class CronRunnerTest extends TestCase {
    public function testRunJobInvokesHookAndMarksRun(): void {
        $repo = $this->getMockBuilder(CronJobRepository::class)->disableOriginalConstructor()->onlyMethods(['markRun','due'])->getMock();
        $repo->expects($this->once())->method('markRun')->with(7, 'ok', $this->stringContains('ok'), $this->greaterThanOrEqual(0), 15);
        $called = [];
        $runner = new CronRunner($repo, function ($hook, &$payload) use (&$called) { $called[] = $hook; $payload['message']='ok'; });
        $res = $runner->runJob(['id'=>7,'job_key'=>'square.sync','module'=>'ksf_FA_Square','hook'=>'ksf_cron_square_sync','interval_minutes'=>15]);
        $this->assertSame(['ksf_cron_square_sync'], $called);
        $this->assertSame('ok', $res['status']);
    }

    public function testRunJobPassesStoredPayloadToHook(): void {
        $repo = $this->getMockBuilder(CronJobRepository::class)->disableOriginalConstructor()->onlyMethods(['markRun','due'])->getMock();
        $repo->expects($this->once())->method('markRun')->with(9, 'ok', 'synced', $this->anything(), 5);
        $seen = [];
        $runner = new CronRunner($repo, function ($hook, &$payload) use (&$seen) {
            $seen = $payload;
            $payload['message'] = 'synced';
        });
        $res = $runner->runJob([
            'id' => 9,
            'job_key' => 'square.item.ABC',
            'module' => 'ksf_FA_Square',
            'hook' => 'ksf_square_cron_sync_item',
            'interval_minutes' => 5,
            'payload' => '{"stock_id":"ABC","trigger":"pa_save"}',
        ]);
        $this->assertSame('ok', $res['status']);
        $this->assertSame('ABC', $seen['stock_id']);
        $this->assertSame('pa_save', $seen['trigger']);
        $this->assertSame('square.item.ABC', $seen['job_key']);
    }

    public function testRunJobDecodesBase64Payload(): void {
        $repo = $this->getMockBuilder(CronJobRepository::class)->disableOriginalConstructor()->onlyMethods(['markRun','due'])->getMock();
        $repo->expects($this->once())->method('markRun');
        $seen = [];
        $runner = new CronRunner($repo, function ($hook, &$payload) use (&$seen) {
            $seen = $payload;
            $payload['message'] = 'ok';
        });
        $runner->runJob([
            'id' => 10,
            'job_key' => 'square.item.XYZ',
            'module' => 'ksf_FA_Square',
            'hook' => 'ksf_square_cron_sync_item',
            'interval_minutes' => 5,
            'payload' => base64_encode('{"stock_id":"XYZ","trigger":"pa_save"}'),
        ]);
        $this->assertSame('XYZ', $seen['stock_id']);
        $this->assertSame('pa_save', $seen['trigger']);
    }

    public function testRunJobRecordsFailure(): void {
        $repo = $this->getMockBuilder(CronJobRepository::class)->disableOriginalConstructor()->onlyMethods(['markRun','due'])->getMock();
        $repo->expects($this->once())->method('markRun')->with(1, 'error', $this->stringContains('boom'), $this->anything(), 5);
        $runner = new CronRunner($repo, function () { throw new \RuntimeException('boom'); });
        $res = $runner->runJob(['id'=>1,'job_key'=>'x','module'=>'m','hook'=>'h','interval_minutes'=>5]);
        $this->assertSame('error', $res['status']);
    }
}
