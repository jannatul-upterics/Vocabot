<section class="section about-section" id="{{ $section['section_name'] ?? 'about' }}">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] ?? 'ABOUT' }}</span>
      <h2>{!! $content['heading'] ?? 'About <span class="gradient-text">Vocabot.</span>' !!}</h2>
      @if(!empty($content['subheading']))
        <p>{{ $content['subheading'] }}</p>
      @endif
    </div>

    @if(!empty($content['body']) || !empty($content['description']))
      <div class="glass-card reveal" style="padding: 36px; margin: 24px auto 0; max-width: 900px; line-height: 1.8;">
        <p>{{ $content['body'] ?? $content['description'] }}</p>
      </div>
    @endif

    @if(!empty($content['items']) && is_array($content['items']))
      <div class="feature-grid" style="margin-top: 32px;">
        @foreach($content['items'] as $item)
          <article class="feature-card glass-card reveal">
            @if(is_array($item))
              <h3>{{ $item['title'] ?? $item['heading'] ?? '' }}</h3>
              <p>{{ $item['description'] ?? $item['body'] ?? $item['text'] ?? '' }}</p>
            @else
              <p>{{ $item }}</p>
            @endif
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
