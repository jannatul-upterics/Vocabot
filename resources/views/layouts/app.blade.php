@php
  $siteName = $cbhSiteContext['name'] ?? 'Vocabot';
  $seoDefaults = is_array($cbhSiteContext['seo_defaults'] ?? null) ? $cbhSiteContext['seo_defaults'] : [];
  $defaultTitle = $seoDefaults['title'] ?? ($siteName.' | 24/7 AI Voice Receptionist for Business');
  $defaultDescription = $seoDefaults['description'] ?? ($cbhSiteContext['description'] ?? 'Vocabot is a 24/7 AI voice receptionist that answers customer calls, manages reservations and bookings, answers FAQs, and streamlines business workflows.');
  $defaultRobots = $seoDefaults['robots'] ?? 'index, follow, max-image-preview:large';
  $defaultOgImage = $cbhAppearance['logo_url'] ?? asset('images/logo2.webp');
  $faviconUrl = $cbhAppearance['favicon_url'] ?? (asset('images/logo2.webp').'?v='.filemtime(public_path('images/logo2.webp')));
  $themeColor = $cbhAppearance['background_color'] ?? '#070313';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', $defaultTitle)</title>
  <meta name="description" content="@yield('description', $defaultDescription)">
  <meta name="robots" content="@yield('robots', $defaultRobots)">
  <link rel="canonical" href="@yield('canonical', url()->current())">

  <!-- Author & General Meta -->
  <meta name="author" content="{{ $siteName }}">

  <!-- Open Graph / Facebook / Instagram / LinkedIn -->
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:locale" content="en_US">
  <meta property="og:title" content="@yield('og_title', View::hasSection('title') ? View::yieldContent('title') : $defaultTitle)">
  <meta property="og:description" content="@yield('og_description', View::hasSection('description') ? View::yieldContent('description') : $defaultDescription)">
  <meta property="og:url" content="@yield('canonical', url()->current())">
  <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
  <meta property="og:image:secure_url" content="@yield('og_image', $defaultOgImage)">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="@yield('title', $defaultTitle)">

  <!-- X (Twitter) Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="@yield('twitter_site', '@vocabot')">
  <meta name="twitter:creator" content="@yield('twitter_creator', '@vocabot')">
  <meta name="twitter:title" content="@yield('og_title', View::hasSection('title') ? View::yieldContent('title') : $defaultTitle)">
  <meta name="twitter:description" content="@yield('og_description', View::hasSection('description') ? View::yieldContent('description') : $defaultDescription)">
  <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">
  <meta name="twitter:image:alt" content="@yield('title', $defaultTitle)">
  <meta name="twitter:domain" content="{{ parse_url(url('/'), PHP_URL_HOST) ?? 'vocabot.ai' }}">
  <meta name="twitter:url" content="@yield('canonical', url()->current())">

  <meta name="theme-color" content="{{ $themeColor }}">

  <link rel="icon" href="{{ $faviconUrl }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lato:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  @if(!empty($cbhGoogleFontUrl))
    <link href="{{ $cbhGoogleFontUrl }}" rel="stylesheet">
  @endif
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

  <!-- Global Structured Data: Organization & WebSite -->
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@@graph": [
      {
        "@@type": "Organization",
        "@@id": "{{ url('/') }}#organization",
        "name": @json($siteName),
        "url": "{{ url('/') }}",
        "logo": {
          "@@type": "ImageObject",
          "url": @json($defaultOgImage)
        },
        "email": @json($cbhSiteContext['contact_email'] ?? 'hello@vocabot.ai'),
        "description": @json($defaultDescription)
      },
      {
        "@@type": "WebSite",
        "@@id": "{{ url('/') }}#website",
        "url": "{{ url('/') }}",
        "name": @json($siteName),
        "publisher": {
          "@@id": "{{ url('/') }}#organization"
        }
      }
    ]
  }
  </script>

  @yield('schema')
  @yield('styles')
  <link rel="stylesheet" href="{{ asset('css/footer.css') }}?v={{ file_exists(public_path('css/footer.css')) ? filemtime(public_path('css/footer.css')) : '1.0' }}">
  {!! $cbhDynamicThemeCss ?? '' !!}
</head>

<body>
  <div class="page-glow glow-one"></div>
  <div class="page-glow glow-two"></div>
  <div class="grid-overlay"></div>

  <!-- Shared Header -->
  @include('layouts.header')

  <!-- Page Content -->
  @yield('content')

  <!-- Shared Footer -->
  @include('layouts.footer')

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>window.jQuery || document.write('<script src="{{ asset('js/jquery.min.js') }}"><\/script>')</script>
  <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
  <script>window.jQuery && window.jQuery.fn && window.jQuery.fn.validate || document.write('<script src="{{ asset('js/jquery.validate.min.js') }}"><\/script>')</script>
  @yield('scripts')
</body>
</html>
