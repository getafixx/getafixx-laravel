{{-- $titles, optional $ranked (show favourite rank) --}}
<ul class="poster-grid">
  @foreach ($titles as $t)
    <li>
      <a href="{{ $t->publicUrl() }}">
        @if ($t->posterUrl())
          <img src="{{ $t->posterUrl() }}" alt="{{ $t->title }} poster" loading="lazy">
        @else
          <span class="poster-blank" aria-hidden="true"></span>
        @endif
        @if (! empty($ranked))<span class="rank">#{{ $t->favourite_rank }}</span>@endif
        <span class="name">{{ $t->title }}</span>
        <span class="meta">
          {{ $t->year }}
          @if ($t->progress()) &middot; {{ $t->progress() }} @endif
          @if ($t->stars()) <span class="stars">{{ $t->stars() }}</span> @endif
        </span>
      </a>
    </li>
  @endforeach
</ul>
