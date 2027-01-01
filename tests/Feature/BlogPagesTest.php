<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_live_posts_only_newest_first(): void
    {
        Post::factory()->create(['title' => 'Older Post', 'published_at' => now()->subWeek()]);
        Post::factory()->create(['title' => 'Newer Post', 'published_at' => now()->subDay()]);
        Post::factory()->draft()->create(['title' => 'Secret Draft']);
        Post::factory()->create(['title' => 'Future Post', 'published_at' => now()->addDay()]);

        $this->get('/blog')->assertOk()->assertSeeInOrder(['Newer Post', 'Older Post'])
            ->assertDontSee('Secret Draft')->assertDontSee('Future Post');
    }

    public function test_a_post_page_and_drafts_for_the_owner_only(): void
    {
        $post = Post::factory()->create(['title' => 'Live One', 'body' => '<h2>Part</h2><p>Text</p>']);
        $draft = Post::factory()->draft()->create(['title' => 'Draft One']);

        $this->get("/blog/{$post->slug}")->assertOk()->assertSee('<h2>Part</h2>', false)->assertSee('rel="canonical"', false);
        $this->get("/blog/{$draft->slug}")->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get("/blog/{$draft->slug}")->assertOk()->assertSee('Preview')->assertSee('noindex', false);
    }

    public function test_old_addresses_redirect_and_deleted_posts_are_gone(): void
    {
        $post = Post::factory()->create(['title' => 'Original']);
        $post->update(['slug' => 'renamed']);

        $this->get('/blog/original')->assertRedirect('/blog/renamed')->assertStatus(301);

        $post->delete();

        $this->get('/blog/original')->assertStatus(410);
        $this->get('/blog/renamed')->assertStatus(410);
        $this->get('/blog/never-existed')->assertNotFound();
    }

    public function test_category_and_tag_lists(): void
    {
        $cat = PostCategory::create(['name' => 'Film Notes']);
        Post::factory()->create(['title' => 'In Category', 'post_category_id' => $cat->id, 'tags' => ['horror']]);
        Post::factory()->create(['title' => 'Elsewhere']);

        $this->get('/blog/category/film-notes')->assertOk()->assertSee('In Category')->assertDontSee('Elsewhere');
        $this->get('/blog/tag/horror')->assertOk()->assertSee('In Category')->assertDontSee('Elsewhere');
    }

    public function test_rss_feed(): void
    {
        Post::factory()->create(['title' => 'Feed & Post']);
        Post::factory()->draft()->create(['title' => 'Not In Feed']);

        $response = $this->get('/blog/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertSame('Feed & Post', (string) $xml->channel->item[0]->title);
        $this->assertCount(1, $xml->channel->item);
    }

    public function test_homepage_and_nav_show_the_blog(): void
    {
        Post::factory()->create(['title' => 'Home Post']);

        $this->get('/')->assertOk()->assertSee('Latest posts')->assertSee('Home Post')
            ->assertSeeInOrder(['Films', 'TV', 'Music', 'Blog']);
    }

    public function test_sitemap_lists_live_posts_and_public_titles(): void
    {
        $post = Post::factory()->create();
        Post::factory()->draft()->create(['title' => 'Draft Sitemap']);
        $title = Title::factory()->create();

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee($post->url(), false)
            ->assertSee(route('films.show', $title->slug), false)
            ->assertDontSee('draft-sitemap');
    }
}
