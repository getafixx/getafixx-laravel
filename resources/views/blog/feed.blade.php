{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>getafixx blog</title>
    <link>{{ route('blog.index') }}</link>
    <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml"/>
    <description>Writing from getafixx.</description>
    <language>en</language>
    @if ($posts->isNotEmpty())<lastBuildDate>{{ $posts->first()->published_at->toRssString() }}</lastBuildDate>@endif
    @foreach ($posts as $post)
    <item>
      <title>{{ $post->title }}</title>
      <link>{{ $post->url() }}</link>
      <guid isPermaLink="false">getafixx-post-{{ $post->id }}</guid>
      <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
      <description>{{ $post->summary(400) }}</description>
    </item>
    @endforeach
  </channel>
</rss>
