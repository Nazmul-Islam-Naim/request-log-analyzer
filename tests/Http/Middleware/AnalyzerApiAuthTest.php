<?php

namespace NIN\RequestLogAnalyzer\Tests\Http\Middleware;

use Illuminate\Http\Request;
use NIN\RequestLogAnalyzer\Http\Middleware\AnalyzerApiAuth;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class AnalyzerApiAuthTest extends TestCase
{
    private AnalyzerApiAuth $middleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->middleware = new AnalyzerApiAuth;
    }

    private function next(): \Closure
    {
        return fn (Request $request) => response()->json(['ok' => true]);
    }

    public function test_returns_503_when_no_token_is_configured(): void
    {
        config(['request-log-analyzer.api.token' => null]);

        $response = $this->middleware->handle(Request::create('/api/analyzer/stats'), $this->next());

        $this->assertSame(503, $response->getStatusCode());
    }

    public function test_returns_401_when_no_token_provided(): void
    {
        config(['request-log-analyzer.api.token' => 'secret-token']);

        $response = $this->middleware->handle(Request::create('/api/analyzer/stats'), $this->next());

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_returns_401_when_bearer_token_is_wrong(): void
    {
        config(['request-log-analyzer.api.token' => 'secret-token']);

        $request = Request::create('/api/analyzer/stats');
        $request->headers->set('Authorization', 'Bearer wrong-token');

        $response = $this->middleware->handle($request, $this->next());

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_passes_through_with_correct_bearer_token(): void
    {
        config(['request-log-analyzer.api.token' => 'secret-token']);

        $request = Request::create('/api/analyzer/stats');
        $request->headers->set('Authorization', 'Bearer secret-token');

        $response = $this->middleware->handle($request, $this->next());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['ok' => true], json_decode($response->getContent(), true));
    }

    public function test_passes_through_with_correct_query_string_token(): void
    {
        config(['request-log-analyzer.api.token' => 'secret-token']);

        $request = Request::create('/api/analyzer/stats?api_token=secret-token');

        $response = $this->middleware->handle($request, $this->next());

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_returns_401_when_query_string_token_is_wrong(): void
    {
        config(['request-log-analyzer.api.token' => 'secret-token']);

        $request = Request::create('/api/analyzer/stats?api_token=wrong-token');

        $response = $this->middleware->handle($request, $this->next());

        $this->assertSame(401, $response->getStatusCode());
    }
}
