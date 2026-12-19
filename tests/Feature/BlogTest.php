<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Insight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Define hooks to run before each test method.
     */
    protected function setUp(): void
    {
        parent::setUp();
        // Since the layout/views look for SiteSettings and other models,
        // we seed the database to avoid SQLITE "no such table/settings" issues.
        $this->artisan('db:seed');

        Insight::factory()->create([
            'title' => 'Unlocking Global Leadership: The Future of the Executive MBA',
            'slug' => 'unlocking-global-leadership-future-executive-mba',
            'content' => '<h2>The Shift in Global Executive Leadership</h2><p>Body copy.</p>',
            'categories' => ['blogs'],
            'author_name' => 'Dr. Elizabeth Vance',
            'published_at' => now()->subDays(2),
        ]);

        Insight::factory()->create([
            'title' => 'Negotiation Masterclass: Strategies for High-Stakes Deals',
            'slug' => 'negotiation-masterclass-strategies-high-stakes-deals',
            'categories' => ['blogs'],
            'published_at' => now()->subDays(1),
        ]);

        Insight::factory()->create([
            'title' => 'Demystifying Venture Capital: How Startups Raise Capital',
            'slug' => 'demystifying-venture-capital-how-startups-raise-capital',
            'categories' => ['blogs'],
            'published_at' => now(),
        ]);
    }

    /**
     * Test the blog listing page works perfectly.
     */
    public function test_blog_listing_page(): void
    {
        $response = $this->get('/blogs');

        $response->assertStatus(200);
        $response->assertSee('Latest Articles &amp; Insights', false);
        $response->assertSee('Unlocking Global Leadership');
    }

    /**
     * Test that searching works and displays results.
     */
    public function test_blog_search(): void
    {
        $response = $this->get('/blogs?search=Venture');

        $response->assertStatus(200);
        $response->assertSee('Demystifying Venture Capital');
    }

    /**
     * Test the blog detail page rendering at the new root-level permalink.
     */
    public function test_blog_detail_page(): void
    {
        $response = $this->get('/unlocking-global-leadership-future-executive-mba');

        $response->assertStatus(200);
        $response->assertSee('Unlocking Global Leadership: The Future of the Executive MBA');
        $response->assertSee('Dr. Elizabeth Vance');
        $response->assertSee('Table of Contents');
        // Check dynamic table of contents item matching H2 header
        $response->assertSee('The Shift in Global Executive Leadership');
    }

    public function test_blog_and_news_share_a_table_of_contents_with_working_unique_heading_anchors(): void
    {
        foreach (['blogs', 'news'] as $category) {
            $post = Insight::factory()->create([
                'slug' => 'sidebar-'.$category,
                'categories' => [$category],
                'published_at' => now(),
                'content' => '<h2 class="section">Leadership <em>&amp; Growth</em></h2><h3 id="existing">Next Steps</h3><h2>Leadership &amp; Growth</h2>',
            ]);

            $response = $this->get(route('insights.show', $post->slug))->assertOk();
            $response->assertSee('Table of Contents');
            $response->assertSee('href="#leadership-growth"', false);
            $response->assertSee('id="leadership-growth"', false);
            $response->assertSee('href="#existing"', false);
            $response->assertSee('id="existing"', false);
            $response->assertSee('href="#leadership-growth-2"', false);
            $response->assertSee('id="leadership-growth-2"', false);
            $response->assertSee('css/pages/article-sidebar.css', false);
            $response->assertSee('Share on LinkedIn');
        }
    }

    public function test_articles_without_headings_hide_only_the_table_of_contents(): void
    {
        foreach (['blogs', 'news'] as $category) {
            $post = Insight::factory()->create([
                'slug' => 'no-headings-'.$category,
                'categories' => [$category],
                'published_at' => now(),
                'content' => '<p>Body without headings.</p>',
            ]);
            $this->get(route('insights.show', $post->slug))->assertOk()
                ->assertDontSee('Table of Contents')
                ->assertSee('Share on LinkedIn');
        }
    }

    /**
     * Test blog detail returns 404 for unknown slug.
     */
    public function test_blog_detail_not_found(): void
    {
        $response = $this->get('/invalid-article-slug-xyz');

        $response->assertStatus(404);
    }

    /**
     * Test that a post with no featured image renders the branded
     * typographic cover fallback instead of a broken image.
     */
    public function test_blog_falls_back_to_branded_cover_when_no_image(): void
    {
        $response = $this->get('/blogs');

        $response->assertStatus(200);
        $response->assertSee('blog-thumb--fallback', false);
    }

    public function test_empty_blog_post_reading_time_is_saved_as_null(): void
    {
        $post = BlogPost::create([
            'title' => 'BlogPost without reading time',
            'slug' => 'blog-post-without-reading-time',
            'content' => '<p>Content.</p>',
            'reading_time_minutes' => '',
        ]);

        $this->assertDatabaseHas('blog_posts', [
            'id' => $post->id,
            'reading_time_minutes' => null,
        ]);
    }

    public function test_empty_reading_time_is_hidden_from_blog_listing_and_detail(): void
    {
        Insight::category('blogs')->update(['reading_time_minutes' => null]);

        $this->get('/blogs')
            ->assertOk()
            ->assertDontSee('min read');

        $this->get('/unlocking-global-leadership-future-executive-mba')
            ->assertOk()
            ->assertDontSee('min read');
    }
}
