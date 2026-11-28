<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use NIN\RequestLogAnalyzer\Services\ExceptionCollector;
use NIN\RequestLogAnalyzer\Services\SensitiveDataMasker;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class ExceptionCollectorTest extends TestCase
{
    private ExceptionCollector $collector;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'request-log-analyzer.masking.enabled' => true,
            'request-log-analyzer.masking.mask_value' => '[REDACTED]',
            'request-log-analyzer.masking.patterns' => ['/secret-\w+/'],
            'request-log-analyzer.masking.fields' => [],
            'request-log-analyzer.masking.headers' => [],
            'request-log-analyzer.masking.query_params' => [],
            'request-log-analyzer.hidden_fields' => [],
            'request-log-analyzer.hidden_headers' => [],
            'request-log-analyzer.scrub_patterns' => [],
        ]);

        $this->collector = new ExceptionCollector(new SensitiveDataMasker);
    }

    public function test_new_collector_is_empty(): void
    {
        $this->assertSame(0, $this->collector->count());
        $this->assertSame([], $this->collector->getBuffer());
    }

    public function test_collect_buffers_exception_details(): void
    {
        $exception = new \RuntimeException('boom', 0);

        $this->collector->collect($exception);

        $this->assertSame(1, $this->collector->count());
        $row = $this->collector->getBuffer()[0];
        $this->assertSame(\RuntimeException::class, $row['exception_class']);
        $this->assertSame('boom', $row['message']);
        $this->assertSame('error', $row['severity']);
        $this->assertNull($row['context']);
    }

    public function test_collect_accepts_a_custom_severity(): void
    {
        $this->collector->collect(new \RuntimeException('boom'), 'critical');

        $this->assertSame('critical', $this->collector->getBuffer()[0]['severity']);
    }

    public function test_collect_masks_the_exception_message(): void
    {
        $this->collector->collect(new \RuntimeException('leaked secret-abc123 value'));

        $this->assertSame('leaked [REDACTED] value', $this->collector->getBuffer()[0]['message']);
    }

    public function test_collect_with_context_masks_context_fields(): void
    {
        config(['request-log-analyzer.masking.fields' => ['password']]);

        $this->collector->collectWithContext(new \RuntimeException('boom'), ['password' => 'hunter2', 'user' => 'alice']);

        $this->assertSame(
            ['password' => '[REDACTED]', 'user' => 'alice'],
            $this->collector->getBuffer()[0]['context']
        );
    }

    public function test_drain_returns_the_buffer_and_empties_it(): void
    {
        $this->collector->collect(new \RuntimeException('boom'));

        $drained = $this->collector->drain();

        $this->assertCount(1, $drained);
        $this->assertSame(0, $this->collector->count());
        $this->assertSame([], $this->collector->getBuffer());
    }

    public function test_reset_discards_the_buffer(): void
    {
        $this->collector->collect(new \RuntimeException('boom'));

        $this->collector->reset();

        $this->assertSame(0, $this->collector->count());
    }
}
