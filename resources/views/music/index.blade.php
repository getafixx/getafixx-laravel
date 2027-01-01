<x-site-layout title="Music" description="getafixx mixes, and tracks liked on SoundCloud.">
  <h1 class="page-title">Music</h1>

  @if ($mixes->isNotEmpty())
    <section class="section">
      <div class="section-head"><h2>Latest mixes</h2><a href="https://soundcloud.com/getafixx" target="_blank" rel="noopener">SoundCloud &rarr;</a></div>
      @foreach ($mixes as $mix)
        <div class="player">
          <iframe title="{{ $mix->title }}" width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay" loading="lazy"
                  src="https://w.soundcloud.com/player/?url={{ urlencode($mix->track_url) }}&color=%23f9a617&auto_play=false&hide_related=true&show_comments=false&show_user=true&show_reposts=false&show_teaser=false"></iframe>
          @if ($mix->description)
            <details class="tracklist-details"><summary>Tracklist</summary><pre>{{ $mix->description }}</pre></details>
          @endif
        </div>
      @endforeach
    </section>
  @endif

  <section class="section">
    <div class="section-head"><h2>All tracks</h2></div>
    <nav class="filters" aria-label="Filter">
      <a href="{{ route('music.index') }}" @if (! $source) aria-current="true" @endif>All</a>
      <a href="{{ route('music.index', ['source' => 'upload']) }}" @if ($source === 'upload') aria-current="true" @endif>My mixes</a>
      <a href="{{ route('music.index', ['source' => 'like']) }}" @if ($source === 'like') aria-current="true" @endif>Liked</a>
    </nav>
    @include('partials.tracklist', ['tracks' => $tracks, 'offset' => ($tracks->currentPage() - 1) * $tracks->perPage()])
    <div class="pagination">{{ $tracks->links('pagination::simple-default') }}</div>
  </section>
</x-site-layout>
