<?php

namespace NIN\RequestLogAnalyzer\Tests\Support;

use NIN\RequestLogAnalyzer\Support\TagManager;
use NIN\RequestLogAnalyzer\Tests\TestCase;

class TagManagerTest extends TestCase
{
    public function test_new_manager_has_no_tags(): void
    {
        $manager = new TagManager;

        $this->assertSame([], $manager->getTags());
    }

    public function test_tag_accepts_a_single_string(): void
    {
        $manager = new TagManager;

        $manager->tag('payment');

        $this->assertSame(['payment'], $manager->getTags());
    }

    public function test_tag_accepts_an_array_of_strings(): void
    {
        $manager = new TagManager;

        $manager->tag(['payment', 'checkout']);

        $this->assertSame(['payment', 'checkout'], $manager->getTags());
    }

    public function test_successive_tag_calls_accumulate(): void
    {
        $manager = new TagManager;

        $manager->tag('payment');
        $manager->tag('admin');

        $this->assertSame(['payment', 'admin'], $manager->getTags());
    }

    public function test_duplicate_tags_are_deduplicated(): void
    {
        $manager = new TagManager;

        $manager->tag('payment');
        $manager->tag('payment');

        $this->assertSame(['payment'], $manager->getTags());
    }

    public function test_tag_returns_the_manager_for_chaining(): void
    {
        $manager = new TagManager;

        $this->assertSame($manager, $manager->tag('payment'));
    }

    public function test_flush_tags_returns_and_clears_the_buffer(): void
    {
        $manager = new TagManager;
        $manager->tag(['payment', 'checkout']);

        $flushed = $manager->flushTags();

        $this->assertSame(['payment', 'checkout'], $flushed);
        $this->assertSame([], $manager->getTags());
    }
}
