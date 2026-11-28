<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use Illuminate\Support\Facades\Log;
use NIN\RequestLogAnalyzer\Contracts\AlertRepositoryInterface;
use NIN\RequestLogAnalyzer\Services\AlertNotifier;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class AlertNotifierTest extends TestCase
{
    private FakeAlertRepository $repo;

    private AlertNotifier $notifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repo = new FakeAlertRepository;
        $this->notifier = new AlertNotifier($this->repo);
    }

    private function alertData(): array
    {
        return [
            'type' => 'errors',
            'count' => 12,
            'threshold' => 10,
            'time_window' => 5,
            'message' => 'Alert: 12 errors detected',
        ];
    }

    public function test_send_error_alert_logs_via_the_log_channel(): void
    {
        config(['request-log-analyzer.alerts.channels' => ['log']]);
        Log::spy();

        $this->notifier->sendErrorAlert($this->alertData());

        Log::shouldHaveReceived('warning')->once()->with(
            'RLA Alert: Errors',
            $this->alertData()
        );
    }

    public function test_send_error_alert_records_the_alert_on_the_repository(): void
    {
        config(['request-log-analyzer.alerts.channels' => ['log']]);

        $this->notifier->sendErrorAlert($this->alertData());

        $this->assertSame(1, $this->repo->errorAlertsRecorded);
        $this->assertSame(0, $this->repo->slowAlertsRecorded);
    }

    public function test_send_slow_alert_records_on_the_repository(): void
    {
        config(['request-log-analyzer.alerts.channels' => ['log']]);

        $this->notifier->sendSlowAlert($this->alertData());

        $this->assertSame(0, $this->repo->errorAlertsRecorded);
        $this->assertSame(1, $this->repo->slowAlertsRecorded);
    }

    public function test_unknown_channel_is_silently_ignored(): void
    {
        config(['request-log-analyzer.alerts.channels' => ['carrier_pigeon']]);

        $this->notifier->sendErrorAlert($this->alertData());

        // No exception, and the alert is still recorded.
        $this->assertSame(1, $this->repo->errorAlertsRecorded);
    }

    public function test_email_channel_skips_and_warns_when_no_recipients_configured(): void
    {
        config([
            'request-log-analyzer.alerts.channels' => ['email'],
            'request-log-analyzer.alerts.email_config' => ['to' => []],
        ]);
        Log::spy();

        $this->notifier->sendErrorAlert($this->alertData());

        Log::shouldHaveReceived('warning')->with(
            'RLA Email Alert skipped: no recipients configured',
            \Mockery::any()
        );
    }

    public function test_discord_channel_skips_and_warns_when_no_webhook_url_configured(): void
    {
        config([
            'request-log-analyzer.alerts.channels' => ['discord'],
            'request-log-analyzer.alerts.discord_config' => [],
        ]);
        Log::spy();

        $this->notifier->sendErrorAlert($this->alertData());

        Log::shouldHaveReceived('warning')->with(
            'RLA Discord Alert skipped: webhook URL not configured',
            \Mockery::any()
        );
    }
}

class FakeAlertRepository implements AlertRepositoryInterface
{
    public int $errorAlertsRecorded = 0;

    public int $slowAlertsRecorded = 0;

    public function getLastErrorAlertTime(): ?int
    {
        return null;
    }

    public function getLastSlowAlertTime(): ?int
    {
        return null;
    }

    public function recordErrorAlert(): void
    {
        $this->errorAlertsRecorded++;
    }

    public function recordSlowAlert(): void
    {
        $this->slowAlertsRecorded++;
    }
}
