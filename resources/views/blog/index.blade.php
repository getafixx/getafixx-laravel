<x-site-layout :title="$heading" description="Writing from getafixx.">
  @push('head')<link rel="alternate" type="application/rss+xml" title="getafixx blog" href="{{ route('blog.feed') }}">@endpush
  <h1 class="page-title">{{ $heading }}</h1>
  <p class="mono"><a href="{{ route('blog.feed') }}" style="color:var(--amber)">RSS feed</a></p>

  @if ($posts->isEmpty())
    <p class="empty-state">Nothing written yet.</p>
  @else
    <ul class="post-list">
      @foreach ($posts as $post)
        <li>
          <a href="{{ $post->url() }}">{{ $post->title }}</a>
          <div class="meta">
            {{ $post->published_at->format('j M Y') }} &middot; {{ $post->readingMinutes() }} min
            @if ($post->category) &middot; <a href="{{ route('blog.category', $post->category->slug) }}" style="font-size:12px">{{ $post->category->name }}</a>@endif
          </div>
          <p class="muted" style="margin:6px 0 0">{{ $post->summary() }}</p>
        </li>
      @endforeach
    </ul>
    <div class="pagination">{{ $posts->links('pagination::simple-default') }}</div>
  @endif
</x-site-layout>
