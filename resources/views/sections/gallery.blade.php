<section class="section gallery-section" id="{{ $section['section_name'] ?? 'gallery' }}">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] ?? 'GALLERY' }}</span>
      <h2>{!! $content['heading'] ?? 'Inside <span class="gradient-text">Vocabot.</span>' !!}</h2>
      @if(!empty($content['subheading']))
        <p>{{ $content['subheading'] }}</p>
      @endif
    </div>

    @php
      $images = $content['images'] ?? $content['items'] ?? [];
    @endphp

    @if(is_array($images) && count($images) > 0)
      <div class="feature-grid">
        @foreach($images as $item)
          @php
            $imgUrl = is_array($item) ? ($item['url'] ?? $item['src'] ?? $item['image'] ?? '') : (string) $item;
            $altText = is_array($item) ? ($item['alt'] ?? $item['alt_text'] ?? $item['title'] ?? 'Vocabot gallery image') : 'Vocabot gallery image';
            $caption = is_array($item) ? ($item['caption'] ?? $item['title'] ?? '') : '';
          @endphp
          @if(!empty($imgUrl))
            <figure class="glass-card reveal" style="padding: 16px; overflow: hidden;">
              <img src="{{ $imgUrl }}" alt="{{ $altText }}" loading="lazy" style="width: 100%; border-radius: 10px; object-fit: cover;">
              @if(!empty($caption))
                <figcaption style="margin-top: 10px; font-size: 0.9rem; opacity: 0.85;">{{ $caption }}</figcaption>
              @endif
            </figure>
          @endif
        @endforeach
      </div>
    @endif
  </div>
</section>
