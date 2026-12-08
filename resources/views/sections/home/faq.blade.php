<section class="section faq-section" id="faq">
  <div class="container faq-grid">
    <div class="section-heading reveal">
      <span class="section-label">FAQ</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Questions, <span class="gradient-text">answered.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Everything you need to know before seeing Vocabot in action.' }}</p>
    </div>

    <div class="faq-list reveal">
      @if(!empty($content['items']) && is_array($content['items']))
        @foreach($content['items'] as $idx => $item)
          <article class="faq-item {{ $idx === 0 ? 'active' : '' }}">
            <button class="faq-question"><span>{{ $item['question'] ?? '' }}</span><i class="ri-add-line"></i></button>
            <div class="faq-answer"><p>{{ $item['answer'] ?? '' }}</p></div>
          </article>
        @endforeach
      @else
        <article class="faq-item active">
          <button class="faq-question"><span>What can Vocabot do?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>Vocabot is an AI voice receptionist that answers inbound phone calls 24/7. It understands customer intent, manages reservations and bookings, answers business FAQs, captures caller information, and transfers calls to your team when human assistance is required.</p></div>
        </article>

        <article class="faq-item">
          <button class="faq-question"><span>Who is Vocabot built for?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>Vocabot is designed for customer-facing businesses where missed phone calls result in lost revenue. It provides specialized out-of-the-box workflows for restaurants, hospitality, and appointment-driven services, while adapting easily to any business with high inbound call volumes.</p></div>
        </article>

        <article class="faq-item">
          <button class="faq-question"><span>Can Vocabot transfer a call to a human?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>Yes. You can define custom escalation rules so that complex requests, VIP callers, special events, or sensitive situations are transferred directly to your staff.</p></div>
        </article>

        <article class="faq-item">
          <button class="faq-question"><span>Can it connect to our existing systems?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>Yes. Vocabot integrates with calendars, reservation platforms, and custom business tools via webhooks and APIs to verify live availability and record bookings automatically.</p></div>
        </article>

        <article class="faq-item">
          <button class="faq-question"><span>Does it work outside business hours?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>Yes. Vocabot operates continuously 24/7/365, allowing your business to take table bookings and answer guest questions late at night, before opening, or during peak rush hours.</p></div>
        </article>

        <article class="faq-item">
          <button class="faq-question"><span>How long does setup take?</span><i class="ri-add-line"></i></button>
          <div class="faq-answer"><p>We work with your team to configure your business rules, hours, frequently asked questions, and booking parameters. Once tested, call forwarding is enabled and your AI voice agent goes live.</p></div>
        </article>
      @endif
    </div>
  </div>
</section>
