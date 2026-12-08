<section class="section testimonials-section" id="{{ $section['section_name'] ?? 'testimonials' }}">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] ?? 'TESTIMONIALS' }}</span>
      <h2>{!! $content['heading'] ?? 'Trusted by <span class="gradient-text">modern teams.</span>' !!}</h2>
      @if(!empty($content['subheading']))
        <p>{{ $content['subheading'] }}</p>
      @endif
    </div>

    @php
      $testimonials = $content['testimonials'] ?? $content['items'] ?? [];
    @endphp

    @if(is_array($testimonials) && count($testimonials) > 0)
      <div class="feature-grid">
        @foreach($testimonials as $item)
          <article class="feature-card glass-card reveal">
            @if(is_array($item))
              <p style="font-style: italic; margin-bottom: 16px;">“{{ $item['quote'] ?? $item['body'] ?? $item['text'] ?? '' }}”</p>
              <strong>{{ $item['author'] ?? $item['name'] ?? '' }}</strong>
              @if(!empty($item['role']) || !empty($item['company']))
                <span style="display: block; opacity: 0.75; font-size: 0.9rem;">{{ trim(($item['role'] ?? '').' '.($item['company'] ?? '')) }}</span>
              @endif
            @else
              <p>“{{ $item }}”</p>
            @endif
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
