<section class="section page-header-section" id="{{ $section['section_name'] ?? 'header' }}">
  <div class="container">
    <div class="section-heading center reveal">
      @if(!empty($content['eyebrow']) || !empty($content['tag']))
        <span class="section-label">{{ $content['eyebrow'] ?? $content['tag'] }}</span>
      @endif
      @if(!empty($content['heading']) || !empty($content['title']))
        <h1>{!! $content['heading'] ?? $content['title'] !!}</h1>
      @endif
      @if(!empty($content['subheading']) || !empty($content['subtitle']))
        <p>{{ $content['subheading'] ?? $content['subtitle'] }}</p>
      @endif
      @if(!empty($content['cta_text']) || !empty($content['button_text']))
        <div style="margin-top: 24px;">
          <a href="{{ $content['cta_url'] ?? $content['button_url'] ?? url('/contact') }}" class="btn btn-primary btn-lg">
            {{ $content['cta_text'] ?? $content['button_text'] }} <i class="ri-arrow-right-line"></i>
          </a>
        </div>
      @endif
    </div>
  </div>
</section>
