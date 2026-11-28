<?php

namespace NIN\RequestLogAnalyzer\Tests\Services;

use NIN\RequestLogAnalyzer\Services\QueryCollector;
use NIN\RequestLogAnalyzer\Tests\TestCase;

/**
 * Covers buffer management only. listen()'s DB::listen → buffer mapping
 * requires a live query against a real connection and is covered by
 * QueryCollectorDbTest instead.
 */
class QueryCollectorTest extends TestCase
{
    private QueryCollector $collector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->collector = new QueryCollector;
    }

    public function test_new_collector_is_empty(): void
    {
        $this->assertSame(0, $this->collector->count());
        $this->assertSame([], $this->collector->getBuffer());
        $this->assertSame([], $this->collector->drain());
    }

    public function test_listen_can_be_called_more_than_once_without_error(): void
    {
        $this->collector->listen();
        $this->collector->listen();

        $this->assertSame(0, $this->collector->count());
    }

    public function test_reset_clears_the_buffer(): void
    {
        $this->collector->reset();

        $this->assertSame([], $this->collector->getBuffer());
    }
}
