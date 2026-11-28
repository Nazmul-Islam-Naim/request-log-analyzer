<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use Illuminate\Support\Facades\Http;
use NIN\RequestLogAnalyzer\Services\GeoIpResolver;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class GeoIpResolverTest extends TestCase
{
    private GeoIpResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new GeoIpResolver;
    }

    public function test_skips_lookup_for_private_ip(): void
    {
        Http::fake();

        $result = $this->resolver->lookup('127.0.0.1');

        $this->assertSame(['country' => null, 'city' => null], $result);
        Http::assertNothingSent();
    }

    public function test_returns_blank_when_geo_tracking_disabled(): void
    {
        config(['request-log-analyzer.track_geo' => false]);
        Http::fake();

        $result = $this->resolver->lookup('8.8.8.8');

        $this->assertSame(['country' => null, 'city' => null], $result);
        Http::assertNothingSent();
    }

    public function test_successful_lookup_returns_country_and_city(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'success', 'country' => 'United States', 'city' => 'Mountain View']),
        ]);

        $result = $this->resolver->lookup('8.8.8.8');

        $this->assertSame(['country' => 'United States', 'city' => 'Mountain View'], $result);
    }

    public function test_failed_status_returns_blank_values(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'fail']),
        ]);

        $result = $this->resolver->lookup('8.8.8.8');

        $this->assertSame(['country' => null, 'city' => null], $result);
    }

    public function test_http_exception_is_swallowed_and_returns_blank_values(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('timed out');
        });

        $result = $this->resolver->lookup('8.8.8.8');

        $this->assertSame(['country' => null, 'city' => null], $result);
    }

    public function test_repeated_lookups_for_the_same_ip_each_issue_a_fresh_http_call(): void
    {
        // The resolver is a per-process singleton reused across many requests
        // in a queue worker. It must not memoize results in memory: a
        // long-lived worker would otherwise keep serving a visitor's first-ever
        // geo result forever, even if the upstream data changes.
        Http::fake([
            '*' => Http::response(['status' => 'success', 'country' => 'United States', 'city' => 'Mountain View']),
        ]);

        $this->resolver->lookup('8.8.8.8');
        $this->resolver->lookup('8.8.8.8');

        Http::assertSentCount(2);
    }
}
