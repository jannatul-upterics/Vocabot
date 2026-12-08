<section class="hero section" id="home">
  <div class="container hero-grid">
    <div class="hero-copy reveal">
      <div class="eyebrow">
        <span class="live-dot"></span>
        {{ $content['eyebrow'] ?? 'AI Voice Agents • Available 24/7' }}
      </div>

      <h1>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Turn Every Call Into
          <span class="gradient-text">an Opportunity.</span>
        @endif
      </h1>

      <p class="hero-lead">
        {{ $content['subheading'] ?? 'Vocabot is a 24/7 AI voice receptionist built for restaurants and appointment-driven businesses. It answers inbound calls instantly, checks availability, manages reservations, and resolves customer questions with natural voice intelligence.' }}
      </p>

      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="{{ $content['primary_cta_url'] ?? '#contact' }}">
          {{ $content['primary_cta_text'] ?? 'Book a Free Demo' }} <i class="ri-arrow-right-line"></i>
        </a>
        <a class="btn btn-ghost btn-lg" href="{{ $content['secondary_cta_url'] ?? '#demo' }}">
          <i class="ri-play-circle-line"></i> {{ $content['secondary_cta_text'] ?? 'Listen to AI' }}
        </a>
      </div>

      <div class="hero-proof">
        <div class="proof-icon"><i class="ri-phone-fill"></i></div>
        <div>
          <strong>{{ $content['proof_title'] ?? 'One AI agent. Every conversation.' }}</strong>
          <span>{{ $content['proof_subtitle'] ?? 'Inbound calls, automation and handoffs in one place.' }}</span>
        </div>
      </div>
    </div>

    <div class="hero-visual reveal">
      <div class="hero-orbit orbit-a"></div>
      <div class="hero-orbit orbit-b"></div>

      <div class="call-window glass-card">
        <div class="window-top">
          <div class="window-dots"><span></span><span></span><span></span></div>
          <span class="window-title">{{ $content['card_title'] ?? 'Vocabot Live Agent' }}</span>
          <span class="status-pill"><i class="ri-checkbox-circle-fill"></i> Live</span>
        </div>

        <div class="call-profile">
          <div class="avatar">V</div>
          <div>
            <strong>Incoming conversation</strong>
            <span>Customer • +1 (555) 018-2040</span>
          </div>
          <div class="call-time">00:42</div>
        </div>

        <div class="conversation">
          <div class="message customer">
            <span>Customer</span>
            “Hi, I need an appointment tomorrow afternoon.”
          </div>
          <div class="message ai">
            <span>Vocabot AI</span>
            “Absolutely. I can check availability and book that for you.”
          </div>
          <div class="message customer">
            <span>Customer</span>
            “Around 3 PM would be perfect.”
          </div>
        </div>

        <div class="agent-status">
          <div class="waveform" aria-hidden="true">
            <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
          </div>
          <span>AI is listening…</span>
          <button aria-label="End call"><i class="ri-phone-fill"></i></button>
        </div>
      </div>
    </div>
  </div>
</section>
