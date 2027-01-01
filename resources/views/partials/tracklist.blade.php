@if ($tracks->isEmpty())
  <p class="empty-state">Nothing posted yet. Check back soon.</p>
@else
  <ol class="tracklist">
    @foreach ($tracks as $track)
      <li class="track">
        <a class="row-link" href="{{ $track->track_url }}" target="_blank" rel="noopener">
          <span class="track-num">{{ str_pad($loop->iteration + ($offset ?? 0), 2, '0', STR_PAD_LEFT) }}</span>
          <img class="track-art" src="{{ $track->artwork_url }}" alt="" loading="lazy">
          <span class="track-info">
            <span class="track-title">{{ $track->title }}</span>
            <span class="track-date">{{ optional($track->posted_at)->format('M j, Y') }}@if ($track->isUpload()) &middot; my mix @endif @if ($track->duration()) &middot; {{ $track->duration() }} @endif</span>
          </span>
        </a>
      </li>
    @endforeach
  </ol>
@endif
