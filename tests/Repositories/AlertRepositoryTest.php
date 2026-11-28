<?php

namespace NIN\RequestLogAnalyzer\Tests\Repositories;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use NIN\RequestLogAnalyzer\Repositories\AlertRepository;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class AlertRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private AlertRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new AlertRepository;
    }

    public function test_last_error_alert_time_is_null_when_never_recorded(): void
    {
        $this->assertNull($this->repository->getLastErrorAlertTime());
    }

    public function test_last_slow_alert_time_is_null_when_never_recorded(): void
    {
        $this->assertNull($this->repository->getLastSlowAlertTime());
    }

    public function test_record_error_alert_persists_the_timestamp(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-21 10:00:00'));

        $this->repository->recordErrorAlert();

        $this->assertSame(
            Carbon::parse('2026-08-21 10:00:00')->getTimestamp(),
            $this->repository->getLastErrorAlertTime()
        );
    }

    public function test_record_slow_alert_persists_the_timestamp(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-21 10:00:00'));

        $this->repository->recordSlowAlert();

        $this->assertSame(
            Carbon::parse('2026-08-21 10:00:00')->getTimestamp(),
            $this->repository->getLastSlowAlertTime()
        );
    }

    public function test_error_alert_timestamp_survives_more_than_24_hours(): void
    {
        // A cache-backed implementation with a 24h TTL would forget this and
        // return null here, incorrectly re-arming the alert regardless of the
        // configured cooldown_minutes. Persistent storage must not expire it.
        Carbon::setTestNow(Carbon::parse('2026-08-21 10:00:00'));
        $this->repository->recordErrorAlert();

        Carbon::setTestNow(Carbon::parse('2026-08-23 12:00:00'));

        $this->assertSame(
            Carbon::parse('2026-08-21 10:00:00')->getTimestamp(),
            $this->repository->getLastErrorAlertTime()
        );
    }

    public function test_recording_error_and_slow_alerts_are_independent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-21 10:00:00'));
        $this->repository->recordErrorAlert();

        $this->assertNull($this->repository->getLastSlowAlertTime());
    }

    public function test_recording_error_alert_again_updates_the_timestamp(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-21 10:00:00'));
        $this->repository->recordErrorAlert();

        Carbon::setTestNow(Carbon::parse('2026-08-21 11:00:00'));
        $this->repository->recordErrorAlert();

        $this->assertSame(
            Carbon::parse('2026-08-21 11:00:00')->getTimestamp(),
            $this->repository->getLastErrorAlertTime()
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }
}
