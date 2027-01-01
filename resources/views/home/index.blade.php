<x-site-layout>
  <div class="hero">
    <h1 class="mark">getafixx</h1>
    <p class="tagline">Films, series and tracks worth a rewind, and the odd thing written down.</p>
  </div>

  @foreach ($sections as $section)
    @include($section['view'], $section['data'])
  @endforeach

  <section class="section">
    <div class="section-head">
      <h2>Latest tracks</h2>
      @if (Route::has('music.index'))<a href="{{ route('music.index') }}">All music &rarr;</a>@endif
    </div>
    @include('partials.tracklist', ['tracks' => $tracks])
  </section>
</x-site-layout>
