<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use NIN\RequestLogAnalyzer\Services\SensitiveDataMasker;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class SensitiveDataMaskerTest extends TestCase
{
    private function masker(): SensitiveDataMasker
    {
        return new SensitiveDataMasker;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'request-log-analyzer.masking.enabled' => true,
            'request-log-analyzer.masking.mask_value' => '[REDACTED]',
            'request-log-analyzer.masking.fields' => ['password'],
            'request-log-analyzer.masking.headers' => ['authorization'],
            'request-log-analyzer.masking.query_params' => ['token'],
            'request-log-analyzer.masking.patterns' => [],
            'request-log-analyzer.hidden_fields' => [],
            'request-log-analyzer.hidden_headers' => [],
            'request-log-analyzer.scrub_patterns' => [],
        ]);
    }

    public function test_is_enabled_reflects_config(): void
    {
        config(['request-log-analyzer.masking.enabled' => false]);

        $this->assertFalse($this->masker()->isEnabled());
    }

    public function test_mask_fields_replaces_configured_field_value(): void
    {
        $result = $this->masker()->maskFields(['password' => 'secret', 'name' => 'Alice']);

        $this->assertSame(['password' => '[REDACTED]', 'name' => 'Alice'], $result);
    }

    public function test_mask_fields_is_case_insensitive_on_key(): void
    {
        $result = $this->masker()->maskFields(['Password' => 'secret']);

        $this->assertSame(['Password' => '[REDACTED]'], $result);
    }

    public function test_mask_fields_recurses_into_nested_arrays(): void
    {
        $result = $this->masker()->maskFields(['user' => ['password' => 'secret', 'name' => 'Alice']]);

        $this->assertSame(['user' => ['password' => '[REDACTED]', 'name' => 'Alice']], $result);
    }

    public function test_mask_fields_is_a_no_op_when_disabled(): void
    {
        config(['request-log-analyzer.masking.enabled' => false]);

        $result = $this->masker()->maskFields(['password' => 'secret']);

        $this->assertSame(['password' => 'secret'], $result);
    }

    public function test_mask_fields_honors_legacy_hidden_fields_config(): void
    {
        config(['request-log-analyzer.hidden_fields' => ['legacy_secret']]);

        $result = $this->masker()->maskFields(['legacy_secret' => 'value']);

        $this->assertSame(['legacy_secret' => '[REDACTED]'], $result);
    }

    public function test_mask_headers_replaces_configured_header_value_keeping_the_key(): void
    {
        $result = $this->masker()->maskHeaders(['Authorization' => ['Bearer abc123']]);

        $this->assertSame(['Authorization' => ['[REDACTED]']], $result);
    }

    public function test_mask_headers_strips_legacy_hidden_headers(): void
    {
        config(['request-log-analyzer.hidden_headers' => ['x-secret']]);

        $result = $this->masker()->maskHeaders(['X-Secret' => ['value'], 'X-Kept' => ['value']]);

        $this->assertSame(['X-Kept' => ['value']], $result);
    }

    public function test_mask_headers_masks_rather_than_strips_when_header_is_in_both_lists(): void
    {
        config([
            'request-log-analyzer.masking.headers' => ['authorization'],
            'request-log-analyzer.hidden_headers' => ['authorization'],
        ]);

        $result = $this->masker()->maskHeaders(['Authorization' => ['Bearer abc123']]);

        $this->assertSame(['Authorization' => ['[REDACTED]']], $result);
    }

    public function test_mask_query_string_replaces_configured_param_value(): void
    {
        $result = $this->masker()->maskQueryString('token=abc123&page=2');

        $this->assertSame('token=%5BREDACTED%5D&page=2', $result);
    }

    public function test_mask_query_string_returns_unchanged_when_no_sensitive_params_configured(): void
    {
        config(['request-log-analyzer.masking.query_params' => []]);

        $result = $this->masker()->maskQueryString('token=abc123');

        $this->assertSame('token=abc123', $result);
    }

    public function test_mask_string_applies_configured_regex_patterns(): void
    {
        config(['request-log-analyzer.masking.patterns' => ['/\d{4}-\d{4}-\d{4}-\d{4}/']]);

        $result = $this->masker()->maskString('Card: 1234-5678-9012-3456');

        $this->assertSame('Card: [REDACTED]', $result);
    }

    public function test_mask_string_skips_invalid_regex_patterns_without_crashing(): void
    {
        config(['request-log-analyzer.masking.patterns' => ['/(unclosed']]);

        $result = $this->masker()->maskString('unchanged text');

        $this->assertSame('unchanged text', $result);
    }
}
