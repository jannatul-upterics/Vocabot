<section class="section cta-section" id="{{ $section['section_name'] ?? 'cta' }}">
  <div class="container">
    <div class="glass-card reveal" style="text-align: center; padding: 60px 30px; border-radius: 24px; background: linear-gradient(135deg, rgba(124, 58, 237, 0.15), rgba(7, 3, 19, 0.9)); border: 1px solid rgba(168, 85, 247, 0.3);">
      <h2>{!! $content['heading'] ?? 'Ready to Never Miss Another Call?' !!}</h2>
      @if(!empty($content['subheading']))
        <p style="max-width: 650px; margin: 16px auto 30px; color: #94a3b8; font-size: 1.15rem;">{{ $content['subheading'] }}</p>
      @endif
      <div>
        <a href="{{ $content['button_url'] ?? url('/contact') }}" class="btn btn-primary btn-lg">
          {{ $content['button_text'] ?? 'Get Started with Vocabot' }} <i class="ri-arrow-right-line"></i>
        </a>
      </div>
    </div>
  </div>
</section>
