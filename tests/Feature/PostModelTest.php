<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use App\Models\PostSlugRedirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PostModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_slugs_are_made_unique_and_avoid_reserved_words(): void
    {
        $a = Post::factory()->create(['title' => 'Hello World']);
        $b = Post::factory()->create(['title' => 'Hello World']);
        $feed = Post::factory()->create(['title' => 'Feed']);

        $this->assertSame('hello-world', $a->slug);
        $this->assertSame('hello-world-2', $b->slug);
        $this->assertSame('feed-post', $feed->slug);
    }

    public function test_publishing_without_a_date_sets_now_and_scheduling_works(): void
    {
        $now = Post::factory()->create(['published_at' => null]);
        $later = Post::factory()->create(['published_at' => now()->addWeek()]);
        $draft = Post::factory()->draft()->create();

        $this->assertNotNull($now->published_at);
        $this->assertSame([$now->id], Post::live()->pluck('id')->all());
        $this->assertFalse($later->isLive());
        $this->assertFalse($draft->isLive());
    }

    public function test_renames_and_deletes_leave_redirect_rows(): void
    {
        $post = Post::factory()->create(['title' => 'First Name']);
        $post->update(['slug' => 'second-name']);
        $post->update(['slug' => 'third-name']);

        $this->assertSame($post->id, PostSlugRedirect::where('from_slug', 'first-name')->value('post_id'));
        $this->assertSame($post->id, PostSlugRedirect::where('from_slug', 'second-name')->value('post_id'));

        $post->delete();

        $this->assertSame(3, PostSlugRedirect::whereNull('post_id')->count());
    }

    public function test_the_body_is_sanitised(): void
    {
        $post = Post::factory()->make(['body' => '<p>Hi</p><script>alert(1)</script><img src=x onerror="alert(2)">']);

        $this->assertStringContainsString('<p>Hi</p>', $post->bodyHtml());
        $this->assertStringNotContainsString('<script', $post->bodyHtml());
        $this->assertStringNotContainsString('onerror', $post->bodyHtml());
    }

    public function test_admin_can_write_a_post(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePost::class)
            ->fillForm(['title' => 'My First Post', 'body' => '<p>Words.</p>', 'status' => 'published', 'tags' => ['films']])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame('my-first-post', $post->slug);
        $this->assertTrue($post->isLive());

        Livewire::test(ListPosts::class)->assertCanSeeTableRecords([$post]);
    }
}
