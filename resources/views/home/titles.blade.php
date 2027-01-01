<section class="section">
  <div class="section-head">
    <h2>{{ $heading }}</h2>
    @if ($more)<a href="{{ route($more[0]) }}">{{ $more[1] }} &rarr;</a>@endif
  </div>
  @include('partials.poster-grid', ['titles' => $titles, 'ranked' => $ranked])
</section>
