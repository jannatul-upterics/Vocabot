@extends('layouts.app')

@if(!empty($pageTitle))
  @section('title', $pageTitle)
@endif
@if(!empty($metaDescription))
  @section('description', $metaDescription)
@endif
@if(!empty($canonicalUrl))
  @section('canonical', $canonicalUrl)
@endif
@if(!empty($robotsDirective))
  @section('robots', $robotsDirective)
@endif
@if(!empty($ogTitle))
  @section('og_title', $ogTitle)
@endif
@if(!empty($ogDescription))
  @section('og_description', $ogDescription)
@endif
@if(!empty($ogImage))
  @section('og_image', str_starts_with($ogImage, 'http') ? $ogImage : asset($ogImage))
@endif

@section('styles')
  @php
    $slug = $pageData['slug'] ?? '';
  @endphp
  @if($slug === 'product')
    <link rel="stylesheet" href="{{ asset('css/product.css') }}">
  @elseif($slug === 'how-it-works')
    <link rel="stylesheet" href="{{ asset('css/how-it-works-new.css') }}">
  @elseif($slug === 'solutions')
    <link rel="stylesheet" href="{{ asset('css/solution.css') }}">
  @elseif($slug === 'integrations')
    <link rel="stylesheet" href="{{ asset('css/integrations.css') }}">
  @elseif($slug === 'policy')
    <link rel="stylesheet" href="{{ asset('css/policy.css') }}">
  @else
    <link rel="stylesheet" href="{{ asset('css/vocabot.css') }}?v={{ filemtime(public_path('css/vocabot.css')) }}">
  @endif
@endsection

@section('content')
<main>
  @php
    $hasHeroSection = collect($preparedSections ?? [])->contains(function (array $item): bool {
        $raw = $item['raw'] ?? [];
        $name = strtolower((string) ($raw['section_name'] ?? ''));
        $type = strtolower((string) ($raw['section_type'] ?? ''));

        return $name === 'hero' || $type === 'hero';
    });
  @endphp

  @if(!empty($preparedSections) && count($preparedSections) > 0)
    @if(!($pageData['is_homepage'] ?? false) && !$hasHeroSection && !empty($pageData['content']))
      <section class="section page-header-section" style="padding-top: 60px; text-align: center;">
        <div class="container">
          @if(!empty($pageData['title']))
            <h1 style="margin-bottom: 24px;"><span class="gradient-text">{{ $pageData['title'] }}</span></h1>
          @endif
          <div class="glass-card" style="padding: 40px; margin: 0 auto; max-width: 900px; line-height: 1.8; text-align: left;">
            {!! nl2br(e((string) $pageData['content'])) !!}
          </div>
        </div>
      </section>
    @endif

    @foreach($preparedSections as $item)
      @include($item['view'], [
          'section' => $item['raw'],
          'content' => $item['content'],
          'pageData' => $pageData,
          'slug' => $pageData['slug'] ?? '',
      ])
    @endforeach
  @elseif(!empty($pageData['content']) || !empty($pageData['title']))
    <section class="section page-header-section" style="padding-top: 60px; text-align: center;">
      <div class="container">
        @if(!empty($pageData['title']))
          <h1 style="margin-bottom: 24px;"><span class="gradient-text">{{ $pageData['title'] }}</span></h1>
        @endif
        @if(!empty($pageData['content']))
          <div class="glass-card" style="padding: 40px; margin: 0 auto; max-width: 900px; line-height: 1.8; text-align: left;">
            {!! nl2br(e((string) $pageData['content'])) !!}
          </div>
        @endif
      </div>
    </section>
  @endif
</main>
@endsection

@section('scripts')
  @php
    $slug = $pageData['slug'] ?? '';
  @endphp
  @if(empty($slug) || $slug === 'home' || ($pageData['is_homepage'] ?? false))
    <script src="{{ asset('js/vocabot.js') }}?v={{ filemtime(public_path('js/vocabot.js')) }}"></script>
  @endif
@endsection
