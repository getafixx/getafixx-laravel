<x-site-layout :title="$post->seo_title ?: $post->title" :description="$post->seo_description ?: $post->summary(160)"
               :og-image="$post->coverUrl()" og-type="article">
  @push('head')
    <link rel="alternate" type="application/rss+xml" title="getafixx blog" href="{{ route('blog.feed') }}">
    @if ($preview)<meta name="robots" content="noindex, nofollow">@else<link rel="canonical" href="{{ $post->url() }}">@endif
    @if ($post->published_at)<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">@endif
  @endpush
  <article class="post">
    @if ($preview)
      <p class="badge" style="margin-top:24px">Preview: {{ $post->status === \App\Models\Post::DRAFT ? 'draft' : 'scheduled for '.$post->published_at?->format('j M Y H:i') }}, only you can see this</p>
    @endif
    <h1 class="page-title">{{ $post->title }}</h1>
    <p class="mono muted">
      @if ($post->published_at){{ $post->published_at->format('j F Y') }} &middot; @endif{{ $post->readingMinutes() }} min read
      @if ($post->category) &middot; <a href="{{ route('blog.category', $post->category->slug) }}">{{ $post->category->name }}</a>@endif
    </p>
    @if ($post->coverUrl())
      <img class="post-cover" src="{{ $post->coverUrl() }}" alt="{{ $post->cover_alt }}">
    @endif
    <div class="prose">{!! $post->bodyHtml() !!}</div>
    @if ($post->tags)
      <p class="filters">@foreach ($post->tags as $tag)<a href="{{ route('blog.tag', $tag) }}">#{{ $tag }}</a>@endforeach</p>
    @endif
    <p class="mono"><a href="{{ route('blog.index') }}" style="color:var(--amber)">&larr; All posts</a></p>
  </article>
</x-site-layout>
