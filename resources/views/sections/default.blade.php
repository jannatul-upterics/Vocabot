<section class="section section-{{ $section['section_name'] ?? 'custom' }}" id="{{ $section['section_name'] ?? '' }}">
  <div class="container">
    @if(!empty($content['heading']) || !empty($content['subheading']) || !empty($content['tag']) || !empty($content['eyebrow']))
      <div class="section-heading center reveal">
        @if(!empty($content['tag']) || !empty($content['eyebrow']))
          <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] }}</span>
        @endif
        @if(!empty($content['heading']))
          <h2>{!! $content['heading'] !!}</h2>
        @endif
        @if(!empty($content['subheading']))
          <p>{{ $content['subheading'] }}</p>
        @endif
      </div>
    @endif

    @if(!empty($content['body']))
      <div class="glass-card reveal" style="padding: 30px; margin: 20px auto; max-width: 900px; color: #e2e8f0; line-height: 1.8;">
        {!! nl2br(e($content['body'])) !!}
      </div>
    @endif

    @if(!empty($content['items']) && is_array($content['items']))
      <div class="feature-grid" style="margin-top: 30px;">
        @foreach($content['items'] as $item)
          <article class="feature-card glass-card reveal">
            @if(is_array($item))
              @if(!empty($item['icon']))
                <div class="feature-icon"><i class="{{ $item['icon'] }}"></i></div>
              @endif
              <h3>{{ $item['title'] ?? $item['heading'] ?? $item['name'] ?? '' }}</h3>
              <p>{{ $item['description'] ?? $item['body'] ?? $item['text'] ?? '' }}</p>
            @else
              <p>{{ $item }}</p>
            @endif
          </article>
        @endforeach
      </div>
    @endif

    @if(!empty($content['button_text']) && !empty($content['button_url']))
      <div style="text-align: center; margin-top: 30px;">
        <a href="{{ $content['button_url'] }}" class="btn btn-primary btn-lg">
          {{ $content['button_text'] }} <i class="ri-arrow-right-line"></i>
        </a>
      </div>
    @endif
  </div>
</section>
