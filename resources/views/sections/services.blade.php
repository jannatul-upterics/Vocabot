<section class="section services-section" id="{{ $section['section_name'] ?? 'services' }}">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] ?? 'SERVICES' }}</span>
      <h2>{!! $content['heading'] ?? 'Our <span class="gradient-text">Services.</span>' !!}</h2>
      @if(!empty($content['subheading']))
        <p>{{ $content['subheading'] }}</p>
      @endif
    </div>

    @php
      $serviceItems = $content['services'] ?? $content['items'] ?? [];
      $icons = ['ri-phone-fill', 'ri-calendar-check-fill', 'ri-customer-service-2-fill', 'ri-user-follow-line'];
    @endphp

    @if(is_array($serviceItems) && count($serviceItems) > 0)
      <div class="feature-grid">
        @foreach($serviceItems as $idx => $item)
          <article class="feature-card glass-card reveal">
            <div class="feature-icon"><i class="{{ $icons[$idx % 4] }}"></i></div>
            @if(is_array($item))
              <h3>{{ $item['title'] ?? $item['name'] ?? '' }}</h3>
              <p>{{ $item['description'] ?? $item['body'] ?? '' }}</p>
            @else
              <h3>{{ $item }}</h3>
            @endif
          </article>
        @endforeach
      </div>
    @endif
  </div>
</section>
