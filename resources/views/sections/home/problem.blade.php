<section class="section problem-section">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? 'THE PROBLEM' }}</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Every missed call can become a <span class="gradient-text">missed opportunity.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Customers do not always wait. Vocabot makes sure your business can respond when your team is busy, offline or unavailable.' }}</p>
    </div>

    <div class="problem-grid">
      @if(!empty($content['stats']) && is_array($content['stats']))
        @foreach($content['stats'] as $stat)
          <article class="problem-card glass-card reveal">
            <div class="icon-box"><i class="ri-phone-line"></i></div>
            <h3>{{ $stat['value'] ?? '' }} {{ $stat['unit'] ?? '' }}</h3>
            <p><strong>{{ $stat['label'] ?? '' }}</strong> - {{ $stat['detail'] ?? '' }}</p>
          </article>
        @endforeach
      @else
        <article class="problem-card glass-card reveal">
          <div class="icon-box"><i class="ri-phone-line"></i></div>
          <h3>Missed Calls</h3>
          <p>Busy teams cannot answer every inbound call. Vocabot responds instantly.</p>
        </article>

        <article class="problem-card glass-card reveal">
          <div class="icon-box"><i class="ri-time-line"></i></div>
          <h3>After-Hours Demand</h3>
          <p>Keep conversations moving outside normal business hours without adding shifts.</p>
        </article>

        <article class="problem-card glass-card reveal">
          <div class="icon-box"><i class="ri-repeat-2-line"></i></div>
          <h3>Repetitive Questions</h3>
          <p>Let AI handle routine questions so your people can focus on higher-value work.</p>
        </article>

        <article class="problem-card glass-card reveal">
          <div class="icon-box"><i class="ri-user-forbid-line"></i></div>
          <h3>Long Wait Times</h3>
          <p>Callers hang up when kept on hold or sent to voicemail. Vocabot picks up on the first ring.</p>
        </article>
      @endif
    </div>
  </div>
</section>
