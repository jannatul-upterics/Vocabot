<section class="section product-section" id="product">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? 'THE VOCABOT PLATFORM' }}</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          One AI voice agent.<br><span class="gradient-text">Endless workflows.</span>
        @endif
      </h2>
      <p style="max-width: 100%; white-space: nowrap;">{{ $content['subheading'] ?? 'From the first hello to the final action, Vocabot turns natural conversations into completed business tasks.' }}</p>
    </div>

    <div class="feature-grid">
      @if(!empty($content['features']) && is_array($content['features']))
        @php
          $icons = ['ri-phone-fill', 'ri-calendar-check-fill', 'ri-customer-service-2-fill', 'ri-user-follow-line'];
        @endphp
        @foreach($content['features'] as $idx => $feat)
          <article class="feature-card glass-card reveal">
            <div class="feature-icon"><i class="{{ $icons[$idx % 4] }}"></i></div>
            <h3>{{ $feat['title'] ?? '' }}</h3>
            <p>{{ $feat['description'] ?? '' }}</p>
            <a href="{{ url('/product') }}" class="feature-link">Learn more <i class="ri-arrow-right-line"></i></a>
          </article>
        @endforeach
      @else
        <article class="feature-card glass-card reveal">
          <div class="feature-icon"><i class="ri-phone-fill"></i></div>
          <h3>24/7 Call Answering</h3>
          <p>Answer inbound calls instantly and keep customer conversations moving around the clock.</p>
          <a href="{{ url('/product') }}" class="feature-link">Always on <i class="ri-arrow-right-line"></i></a>
        </article>

        <article class="feature-card glass-card reveal">
          <div class="feature-icon"><i class="ri-calendar-check-fill"></i></div>
          <h3>Table & Reservations</h3>
          <p>Book, reschedule and cancel reservations using your real-time rules and calendar availability.</p>
          <a href="{{ url('/product') }}" class="feature-link">Automated booking <i class="ri-arrow-right-line"></i></a>
        </article>

        <article class="feature-card glass-card reveal">
          <div class="feature-icon"><i class="ri-customer-service-2-fill"></i></div>
          <h3>Guest FAQs & Support</h3>
          <p>Answer common questions about hours, directions, menus, and policies accurately.</p>
          <a href="{{ url('/product') }}" class="feature-link">Instant answers <i class="ri-arrow-right-line"></i></a>
        </article>

        <article class="feature-card glass-card reveal">
          <div class="feature-icon"><i class="ri-user-follow-line"></i></div>
          <h3>Smart Staff Escalation</h3>
          <p>Seamlessly transfer complex requests, large group inquiries, or VIP callers directly to staff.</p>
          <a href="{{ url('/product') }}" class="feature-link">Live handoff <i class="ri-arrow-right-line"></i></a>
        </article>
      @endif
    </div>
  </div>
</section>
