<section class="section features-section" id="{{ $section['section_name'] ?? 'features' }}">
  <div class="container">
    @if(!empty($content['heading']) || !empty($content['subheading']) || !empty($content['tag']))
      <div class="section-heading center reveal">
        @if(!empty($content['tag']))
          <span class="section-label">{{ $content['tag'] }}</span>
        @endif
        @if(!empty($content['heading']))
          <h2>{!! $content['heading'] !!}</h2>
        @endif
        @if(!empty($content['subheading']))
          <p>{{ $content['subheading'] }}</p>
        @endif
      </div>
    @endif

    @if(!empty($content['features']) && is_array($content['features']))
      <div class="feature-grid">
        @foreach($content['features'] as $feat)
          <article class="feature-card glass-card reveal">
            @if(is_array($feat))
              <div class="feature-icon"><i class="ri-sparkling-fill"></i></div>
              <h3>{{ $feat['title'] ?? '' }}</h3>
              <p>{{ $feat['description'] ?? '' }}</p>
            @else
              <p>{{ $feat }}</p>
            @endif
          </article>
        @endforeach
      </div>
    @elseif(!empty($content['items']) && is_array($content['items']))
      <div class="feature-grid">
        @foreach($content['items'] as $item)
          <article class="feature-card glass-card reveal">
            @if(is_array($item))
              <h3>{{ $item['title'] ?? $item['heading'] ?? $item['name'] ?? '' }}</h3>
              <p>{{ $item['description'] ?? $item['body'] ?? '' }}</p>
            @else
              <p>{{ $item }}</p>
            @endif
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
