<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use NIN\RequestLogAnalyzer\Contracts\RateUsageRepositoryInterface;
use NIN\RequestLogAnalyzer\Services\RateLimiterService;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class RateLimiterServiceTest extends TestCase
{
    private FakeRateUsageRepository $repo;

    private RateLimiterService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repo = new FakeRateUsageRepository;
        $this->service = new RateLimiterService($this->repo);
    }

    public function test_user_rate_limit_returns_null_for_unauthenticated_requests(): void
    {
        config(['request-log-analyzer.rate_limits.users' => ['enabled' => true, 'threshold' => 5]]);

        $this->assertNull($this->service->checkUserRateLimit(null));
    }

    public function test_user_rate_limit_returns_null_when_disabled(): void
    {
        config(['request-log-analyzer.rate_limits.users' => ['enabled' => false, 'threshold' => 5]]);
        $this->repo->userUsage = ['count' => 999, 'exceeded' => true];

        $this->assertNull($this->service->checkUserRateLimit(42));
    }

    public function test_user_rate_limit_returns_null_when_under_threshold(): void
    {
        config(['request-log-analyzer.rate_limits.users' => ['enabled' => true, 'threshold' => 100]]);
        $this->repo->userUsage = ['count' => 5, 'exceeded' => false];

        $this->assertNull($this->service->checkUserRateLimit(42));
    }

    public function test_user_rate_limit_returns_alert_data_when_threshold_exceeded(): void
    {
        config(['request-log-analyzer.rate_limits.users' => ['enabled' => true, 'threshold' => 100]]);
        $this->repo->userUsage = ['count' => 150, 'exceeded' => true];

        $alert = $this->service->checkUserRateLimit(42, 'minute');

        $this->assertSame('user_rate_limit', $alert['type']);
        $this->assertSame(42, $alert['user_id']);
        $this->assertSame(150, $alert['count']);
        $this->assertSame(100, $alert['threshold']);
        $this->assertSame('minute', $alert['period_type']);
    }

    public function test_ip_rate_limit_returns_alert_data_when_threshold_exceeded(): void
    {
        config(['request-log-analyzer.rate_limits.ips' => ['enabled' => true, 'threshold' => 500]]);
        $this->repo->ipUsage = ['count' => 600, 'exceeded' => true];

        $alert = $this->service->checkIpRateLimit('1.2.3.4', 'minute');

        $this->assertSame('ip_rate_limit', $alert['type']);
        $this->assertSame('1.2.3.4', $alert['ip']);
        $this->assertSame(600, $alert['count']);
    }

    public function test_check_all_limits_records_an_incident_for_each_exceeded_limit(): void
    {
        config([
            'request-log-analyzer.rate_limits.users' => ['enabled' => true, 'threshold' => 100],
            'request-log-analyzer.rate_limits.ips' => ['enabled' => true, 'threshold' => 500],
        ]);
        $this->repo->userUsage = ['count' => 150, 'exceeded' => true];
        $this->repo->ipUsage = ['count' => 600, 'exceeded' => true];

        $alerts = $this->service->checkAllLimits(42, '1.2.3.4');

        $this->assertCount(2, $alerts);
        $this->assertCount(2, $this->repo->incidents);
        $this->assertSame('user_limit', $this->repo->incidents[0]['type']);
        $this->assertSame('ip_limit', $this->repo->incidents[1]['type']);
    }

    public function test_check_all_limits_records_no_incident_when_nothing_exceeded(): void
    {
        config([
            'request-log-analyzer.rate_limits.users' => ['enabled' => true, 'threshold' => 100],
            'request-log-analyzer.rate_limits.ips' => ['enabled' => true, 'threshold' => 500],
        ]);
        $this->repo->userUsage = ['count' => 5, 'exceeded' => false];
        $this->repo->ipUsage = ['count' => 5, 'exceeded' => false];

        $alerts = $this->service->checkAllLimits(42, '1.2.3.4');

        $this->assertSame([], $alerts);
        $this->assertSame([], $this->repo->incidents);
    }

    public function test_get_status_computes_percentage_for_user_and_ip(): void
    {
        config([
            'request-log-analyzer.rate_limits.users' => ['threshold' => 100],
            'request-log-analyzer.rate_limits.ips' => ['threshold' => 500],
        ]);
        $this->repo->userUsage = ['count' => 50, 'exceeded' => false];
        $this->repo->ipUsage = ['count' => 250, 'exceeded' => false];

        $status = $this->service->getStatus(42, '1.2.3.4');

        $this->assertSame(50.0, $status['user']['percentage']);
        $this->assertSame(50.0, $status['ip']['percentage']);
    }
}

class FakeRateUsageRepository implements RateUsageRepositoryInterface
{
    public array $userUsage = ['count' => 0, 'exceeded' => false];

    public array $ipUsage = ['count' => 0, 'exceeded' => false];

    public array $incidents = [];

    public function recordRequest(?int $userId, string $ip, string $endpoint, string $periodType): void {}

    public function getUserRateUsage(?int $userId, string $periodType): array
    {
        return $this->userUsage;
    }

    public function getIpRateUsage(string $ip, string $periodType): array
    {
        return $this->ipUsage;
    }

    public function topUsersByRequests(string $periodType, int $limit = 20)
    {
        return collect();
    }

    public function suspiciousIps(string $periodType, int $limit = 20)
    {
        return collect();
    }

    public function createIncident(
        ?int $userId,
        string $ip,
        ?string $endpoint,
        int $requestCount,
        int $threshold,
        string $type
    ): void {
        $this->incidents[] = compact('userId', 'ip', 'endpoint', 'requestCount', 'threshold', 'type');
    }

    public function getUnresolvedIncidents(int $limit = 50)
    {
        return collect();
    }

    public function getRecentIncidents(int $days = 7, int $limit = 50)
    {
        return collect();
    }

    public function cleanup(int $retentionDays = 30): int
    {
        return 0;
    }
}
