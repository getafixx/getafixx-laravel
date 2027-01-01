@php
  $isFilm = $type === \App\Enums\TitleType::Film;
  $label = $isFilm ? 'Films' : 'TV';
  $route = $isFilm ? 'films.index' : 'tv.index';
@endphp
<x-site-layout :title="$label" :description="$isFilm ? 'Favourite films and what I am watching.' : 'Favourite series and what I am watching.'">
  <h1 class="page-title">{{ $label }}</h1>

  @if ($favourites->isNotEmpty())
    <section class="section">
      <div class="section-head"><h2>Top {{ $isFilm ? 'films' : 'series' }}</h2></div>
      @include('partials.poster-grid', ['titles' => $favourites, 'ranked' => true])
    </section>
  @endif

  @if ($watching->isNotEmpty())
    <section class="section">
      <div class="section-head"><h2>Watching now</h2></div>
      @include('partials.poster-grid', ['titles' => $watching])
    </section>
  @endif

  @if ($recent->isNotEmpty())
    <section class="section">
      <div class="section-head"><h2>Recently watched</h2></div>
      @include('partials.poster-grid', ['titles' => $recent])
    </section>
  @endif

  <section class="section">
    <div class="section-head"><h2>All {{ $isFilm ? 'films' : 'series' }}</h2></div>
    <nav class="filters" aria-label="Filter">
      <a href="{{ route($route) }}" @if (! $status) aria-current="true" @endif>All</a>
      @foreach (\App\Enums\WatchStatus::cases() as $s)
        <a href="{{ route($route, ['status' => $s->value]) }}" @if ($status === $s) aria-current="true" @endif>{{ $s->label() }}</a>
      @endforeach
    </nav>
    @if ($all->isEmpty())
      <p class="empty-state">Nothing here yet.</p>
    @else
      @include('partials.poster-grid', ['titles' => $all])
      <div class="pagination">{{ $all->links('pagination::simple-default') }}</div>
    @endif
  </section>
</x-site-layout>
