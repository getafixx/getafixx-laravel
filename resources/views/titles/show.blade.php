<x-site-layout :title="$title->title.($title->year ? ' ('.$title->year.')' : '')"
               :description="\Illuminate\Support\Str::limit($title->review ?: (string) $title->overview, 160)"
               :og-image="$title->posterUrl('w500')" og-type="video.{{ $title->type === \App\Enums\TitleType::Film ? 'movie' : 'tv_show' }}">
  <article class="title-page">
    @if ($title->backdropUrl())
      <div class="backdrop" style="background-image: url('{{ $title->backdropUrl() }}')"></div>
    @endif
    <div class="title-head">
      @if ($title->posterUrl('w500'))
        <img class="title-poster" src="{{ $title->posterUrl('w500') }}" alt="{{ $title->title }} poster">
      @endif
      <div>
        <p class="muted mono">{{ $title->type->label() }}@if ($title->year) &middot; {{ $title->year }}@endif
          @if ($title->runtime) &middot; {{ $title->runtime }} min @endif
          @if ($title->number_of_seasons) &middot; {{ $title->number_of_seasons }} {{ \Illuminate\Support\Str::plural('season', $title->number_of_seasons) }} @endif
        </p>
        <h1 class="page-title">{{ $title->title }}</h1>
        @if ($title->genres)<p class="muted">{{ implode(' · ', $title->genres) }}</p>@endif
        <p class="mono">
          @if ($title->isFavourite())<span class="badge">#{{ $title->favourite_rank }} favourite</span>@endif
          @if ($title->status)<span class="badge">{{ $title->status->label() }}@if ($title->progress()) &middot; {{ $title->progress() }}@endif</span>@endif
          @if ($title->stars())<span class="stars">{{ $title->stars() }}</span>@endif
          @if ($title->watched_on)<span class="muted">watched {{ $title->watched_on->format('j M Y') }}</span>@endif
        </p>
      </div>
    </div>

    @if ($title->review)
      <section class="section">
        <div class="section-head"><h2>My take</h2></div>
        <div class="prose">{!! nl2br(e($title->review)) !!}</div>
      </section>
    @endif

    @if ($title->overview)
      <section class="section">
        <div class="section-head"><h2>About</h2></div>
        <p class="prose muted">{{ $title->overview }}</p>
        @if ($title->tmdbUrl())<p class="mono muted" style="font-size:12px">Details and images from <a href="{{ $title->tmdbUrl() }}" target="_blank" rel="noopener">TMDB</a>.</p>@endif
      </section>
    @endif
  </article>
</x-site-layout>
