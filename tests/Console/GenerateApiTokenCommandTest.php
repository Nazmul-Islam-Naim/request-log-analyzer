<?php

namespace NIN\RequestLogAnalyzer\Tests\Console;

use NIN\RequestLogAnalyzer\Tests\TestCase;

class GenerateApiTokenCommandTest extends TestCase
{
    public function test_show_without_a_configured_token_warns_and_fails(): void
    {
        config(['request-log-analyzer.api.token' => null]);

        $this->artisan('analyzer:token', ['--show' => true])
            ->expectsOutputToContain('No API token is set.')
            ->assertExitCode(1);
    }

    public function test_show_with_a_configured_token_prints_it(): void
    {
        config(['request-log-analyzer.api.token' => 'existing-token-value']);

        $this->artisan('analyzer:token', ['--show' => true])
            ->expectsOutputToContain('existing-token-value')
            ->assertExitCode(0);
    }

    public function test_generated_token_output_contains_the_env_key_hint(): void
    {
        $this->artisan('analyzer:token')
            ->expectsOutputToContain('REQUEST_LOG_ANALYZER_API_TOKEN=')
            ->assertExitCode(0);
    }
}
