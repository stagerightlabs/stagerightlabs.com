<?php

declare(strict_types=1);

namespace Tests\Domain\Librarian;

use Blog\Documents\Index;
use Blog\Librarian\Librarian;
use Illuminate\Foundation\Testing\TestCase;
use PHPUnit\Framework\Attributes\Test;

class LibrarianTest extends TestCase
{
    private function librarian(): Librarian
    {
        return new Librarian(
            __DIR__.'/../../stubs/folder',
            __DIR__.'/../../stubs/dist',
            app()->make('files')
        );
    }

    #[Test]
    public function it_can_generate_an_index(): void
    {
        $index = $this->librarian()->reindex();

        $this->assertCount(3, $index->posts());
        $this->assertEquals('2024-01-01', $index->posts(0)->date);
        $this->assertEquals('Dr. Jekyll and Mr. Hyde', $index->posts(0)->series);
        $this->assertEquals(1, $index->posts(0)->episode);
        $this->assertStringEndsWith('tests/stubs/folder/chapter-1.md', $index->posts(0)->source);
    }

    #[Test]
    public function it_can_return_an_index(): void
    {
        $this->assertInstanceOf(Index::class, $this->librarian()->index());
    }

    #[Test]
    public function it_can_prepare_html(): void
    {
        $html = $this->librarian()->prepare('story-of-the-door');

        $this->assertStringContainsString('Story of the Door</h1>', $html);
    }

    #[Test]
    public function an_invalid_key_returns_no_html(): void
    {
        $this->assertNull($this->librarian()->prepare('invalid'));
    }

    #[Test]
    public function it_can_return_prepared_html(): void
    {
        $librarian = $this->librarian();

        $this->assertEquals(
            $librarian->fetch('story-of-the-door'),
            $librarian->fetch('story-of-the-door')
        );
    }

    #[Test]
    public function it_can_prepare_an_atom_feed(): void
    {
        $librarian = $this->librarian();

        $feed = $librarian->feed();

        $this->assertStringContainsString('<feed xmlns="http://www.w3.org/2005/Atom">', $feed);
        $this->assertStringContainsString('<link href="https://stagerightlabs.com/feed" rel="self" />', $feed);
        $this->assertEquals($feed, $librarian->feed());

        // The feed-level updated time is the newest post's date
        $this->assertMatchesRegularExpression(
            '#<link href="https://stagerightlabs.com" />\s*<updated>2024-02-01T00:00:00\+00:00</updated>#',
            $feed
        );
    }

    #[Test]
    public function it_can_prepare_a_sitemap(): void
    {
        $librarian = $this->librarian();

        $sitemap = $librarian->siteMap();

        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $sitemap);
        $this->assertStringContainsString('xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', $sitemap);
        $this->assertStringContainsString('<loc>http://stagerightlabs.test/blog/search-for-mr-hyde</loc>', $sitemap);
        $this->assertStringContainsString('<lastmod>2024-02-01</lastmod>', $sitemap);
        $this->assertStringContainsString('<changefreq>monthly</changefreq>', $sitemap);
        $this->assertEquals($sitemap, $librarian->siteMap());
    }
}
