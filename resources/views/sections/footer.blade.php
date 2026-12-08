<section class="section footer-banner-section" id="{{ $section['section_name'] ?? 'footer-section' }}">
  <div class="container">
    <div class="glass-card reveal" style="padding: 36px; text-align: center;">
      @if(!empty($content['heading']))
        <h2>{!! $content['heading'] !!}</h2>
      @endif
      @if(!empty($content['subheading']) || !empty($content['body']))
        <p style="margin-top: 12px; opacity: 0.85;">{{ $content['subheading'] ?? $content['body'] }}</p>
      @endif
    </div>
  </div>
</section>
