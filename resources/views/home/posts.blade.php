<section class="section">
  <div class="section-head"><h2>Latest posts</h2><a href="{{ route('blog.index') }}">All posts &rarr;</a></div>
  <ul class="post-list">
    @foreach ($posts as $post)
      <li>
        <a href="{{ $post->url() }}">{{ $post->title }}</a>
        <div class="meta">{{ $post->published_at->format('j M Y') }}</div>
      </li>
    @endforeach
  </ul>
</section>
