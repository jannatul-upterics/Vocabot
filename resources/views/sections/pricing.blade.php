<section class="section pricing-section" id="{{ $section['section_name'] ?? 'pricing' }}">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? $content['eyebrow'] ?? 'PRICING' }}</span>
      <h2>{!! $content['heading'] ?? 'Simple, <span class="gradient-text">transparent plans.</span>' !!}</h2>
      @if(!empty($content['subheading']))
        <p>{{ $content['subheading'] }}</p>
      @endif
    </div>

    @php
      $plans = $content['plans'] ?? $content['items'] ?? [];
    @endphp

    @if(is_array($plans) && count($plans) > 0)
      <div class="feature-grid">
        @foreach($plans as $plan)
          @if(is_array($plan))
            <article class="pricing-card glass-card reveal" style="padding: 32px; display: flex; flex-direction: column; gap: 16px;">
              <div>
                <h3>{{ $plan['name'] ?? $plan['title'] ?? '' }}</h3>
                @if(!empty($plan['price']))
                  <div style="font-size: 2rem; font-weight: 800; margin-top: 8px;">{{ $plan['price'] }}</div>
                @endif
                @if(!empty($plan['description']))
                  <p style="margin-top: 8px; opacity: 0.85;">{{ $plan['description'] }}</p>
                @endif
              </div>

              @if(!empty($plan['features']) && is_array($plan['features']))
                <div class="check-list" style="margin-top: 8px;">
                  @foreach($plan['features'] as $feature)
                    <div><i class="ri-checkbox-circle-fill"></i> {{ is_array($feature) ? ($feature['label'] ?? $feature['text'] ?? '') : $feature }}</div>
                  @endforeach
                </div>
              @endif

              @if(!empty($plan['cta_text']) || !empty($plan['button_text']))
                <div style="margin-top: auto; padding-top: 12px;">
                  <a href="{{ $plan['cta_url'] ?? $plan['button_url'] ?? url('/contact') }}" class="btn btn-primary" style="width: 100%; justify-content: center;">
                    {{ $plan['cta_text'] ?? $plan['button_text'] }}
                  </a>
                </div>
              @endif
            </article>
          @endif
        @endforeach
      </div>
    @endif
  </div>
</section>
