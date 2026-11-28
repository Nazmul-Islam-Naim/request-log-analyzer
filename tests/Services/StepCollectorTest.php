<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use NIN\RequestLogAnalyzer\Services\StepCollector;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class StepCollectorTest extends TestCase
{
    private StepCollector $collector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->collector = new StepCollector;
    }

    public function test_new_collector_drains_empty(): void
    {
        $this->assertSame([], $this->collector->drain());
    }

    public function test_open_then_close_step_buffers_one_entry(): void
    {
        $this->collector->setRequestStart(hrtime(true));

        $this->collector->openStep('controller', 'controller');
        $this->collector->closeStep('controller');

        $buffer = $this->collector->drain();

        $this->assertCount(1, $buffer);
        $this->assertSame('controller', $buffer[0]['name']);
        $this->assertSame('controller', $buffer[0]['type']);
        $this->assertSame(0, $buffer[0]['sequence']);
        $this->assertGreaterThanOrEqual(0, $buffer[0]['duration_ms']);
    }

    public function test_closing_an_unopened_step_is_a_no_op(): void
    {
        $this->collector->closeStep('never-opened');

        $this->assertSame([], $this->collector->drain());
    }

    public function test_sequence_increments_across_steps(): void
    {
        $this->collector->setRequestStart(hrtime(true));

        $this->collector->openStep('routing', 'routing');
        $this->collector->closeStep('routing');
        $this->collector->openStep('controller', 'controller');
        $this->collector->closeStep('controller');

        $buffer = $this->collector->drain();

        $this->assertSame(0, $buffer[0]['sequence']);
        $this->assertSame(1, $buffer[1]['sequence']);
    }

    public function test_drain_auto_closes_still_open_steps(): void
    {
        $this->collector->setRequestStart(hrtime(true));

        $this->collector->openStep('controller', 'controller');

        $buffer = $this->collector->drain();

        $this->assertCount(1, $buffer);
        $this->assertSame('controller', $buffer[0]['name']);
    }

    public function test_drain_resets_state_for_the_next_request(): void
    {
        $this->collector->setRequestStart(hrtime(true));
        $this->collector->openStep('controller', 'controller');
        $this->collector->closeStep('controller');
        $this->collector->drain();

        $this->collector->setRequestStart(hrtime(true));
        $this->collector->openStep('routing', 'routing');
        $this->collector->closeStep('routing');
        $buffer = $this->collector->drain();

        $this->assertSame(0, $buffer[0]['sequence']);
    }

    public function test_reset_discards_open_and_buffered_steps(): void
    {
        $this->collector->setRequestStart(hrtime(true));
        $this->collector->openStep('controller', 'controller');
        $this->collector->closeStep('controller');
        $this->collector->openStep('pending', 'custom');

        $this->collector->reset();

        $this->assertSame([], $this->collector->drain());
    }

    public function test_open_step_stores_metadata(): void
    {
        $this->collector->setRequestStart(hrtime(true));

        $this->collector->openStep('custom', 'custom', ['foo' => 'bar']);
        $this->collector->closeStep('custom');

        $this->assertSame(['foo' => 'bar'], $this->collector->drain()[0]['metadata']);
    }
}
