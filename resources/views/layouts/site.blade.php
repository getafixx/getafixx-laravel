<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ isset($title) ? $title.' · getafixx' : 'getafixx' }}</title>
<meta name="description" content="{{ $description ?? 'Films, TV, music and writing from getafixx.' }}">
<meta property="og:site_name" content="getafixx">
<meta property="og:title" content="{{ $title ?? 'getafixx' }}">
<meta property="og:description" content="{{ $description ?? 'Films, TV, music and writing from getafixx.' }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:url" content="{{ url()->current() }}">
@isset($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endisset
@stack('head')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ @filemtime(public_path('css/site.css')) }}">
</head>
<body>
  <div class="wrap wide">
    <nav class="site-nav" aria-label="Main">
      <a class="brand" href="{{ route('home') }}">getafixx</a>
      <ul>
        @foreach (\App\Support\SiteNav::items() as $item)
          <li><a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
        @endforeach
      </ul>
    </nav>

    <main>
      {{ $slot }}
    </main>

    <footer>
      getafixx &middot;
      <a href="https://instagram.com/getafixx" target="_blank" rel="noopener">Instagram</a> &middot;
      <a href="https://soundcloud.com/getafixx" target="_blank" rel="noopener">SoundCloud</a>
    </footer>
  </div>
</body>
</html>
