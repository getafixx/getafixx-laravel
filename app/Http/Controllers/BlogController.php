<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostSlugRedirect;
use Illuminate\Support\Facades\Auth;

/**
 * The public blog (GFX-012): list, category and tag lists, one post, and the RSS feed. The owner, logged in,
 * also sees drafts and scheduled posts (the admin's "Preview"), marked and kept out of search engines.
 */
class BlogController extends Controller
{
    public function index()
    {
        return view('blog.index', ['posts' => $this->list(), 'heading' => 'Blog']);
    }

    public function category(string $slug)
    {
        $category = PostCategory::where('slug', $slug)->firstOrFail();

        return view('blog.index', ['posts' => $this->list(fn ($q) => $q->where('post_category_id', $category->id)), 'heading' => $category->name]);
    }

    public function tag(string $tag)
    {
        return view('blog.index', ['posts' => $this->list(fn ($q) => $q->whereJsonContains('tags', $tag)), 'heading' => '#'.$tag]);
    }

    public function show(string $slug)
    {
        $post = Post::with('category')->where('slug', $slug)->first();

        if (! $post) {
            $redirect = PostSlugRedirect::with('post')->where('from_slug', $slug)->first();

            abort_unless($redirect, 404);
            abort_unless($redirect->post, 410);

            return redirect()->route('blog.show', $redirect->post->slug, 301);
        }

        $preview = ! $post->isLive();
        abort_if($preview && ! Auth::check(), 404);

        return view('blog.show', ['post' => $post, 'preview' => $preview]);
    }

    public function feed()
    {
        $posts = Post::live()->latest('published_at')->limit(20)->get();

        return response()
            ->view('blog.feed', ['posts' => $posts], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    private function list(?callable $filter = null)
    {
        return Post::live()->with('category')
            ->when($filter, $filter)
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();
    }
}
