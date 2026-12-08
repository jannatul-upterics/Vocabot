<section class="section showcase-section">
  <div class="container showcase-grid">
    <div class="showcase-visual glass-card reveal">
      <div class="screen-top">
        <span>Vocabot Workflow</span>
        <span class="screen-live"><i class="ri-circle-fill"></i> LIVE</span>
      </div>
      <div class="screen-image">
        <img id="showcaseImage" src="{{ asset('images/s1.webp') }}" alt="Vocabot AI receptionist interface showing live call automation" width="600" height="420" loading="lazy">
      </div>
      <div class="slider-controls">
        <button id="prevSlide" aria-label="Previous slide"><i class="ri-arrow-left-line"></i></button>
        <div class="slider-dots" id="sliderDots"></div>
        <button id="nextSlide" aria-label="Next slide"><i class="ri-arrow-right-line"></i></button>
      </div>
    </div>

    <div class="showcase-copy reveal">
      <span class="section-label">{{ $content['heading'] ?? 'ONE CONVERSATION. MANY OUTCOMES.' }}</span>
      <div class="showcase-slides" id="showcaseSlides">
        <article class="showcase-slide active">
          <span class="slide-tag">01 • ALWAYS ON</span>
          <h2>Never miss the first hello.</h2>
          <p>Your AI agent is ready to answer calls 24/7, capture key information, and start assisting customers instantly.</p>
        </article>
        <article class="showcase-slide">
          <span class="slide-tag">02 • SMART UNDERSTANDING</span>
          <h2>Understands what customers mean.</h2>
          <p>Natural conversation intelligence helps the agent understand caller intent without rigid scripts or phone menus.</p>
        </article>
        <article class="showcase-slide">
          <span class="slide-tag">03 • WORKFLOW AUTOMATION</span>
          <h2>Turn words into workflows.</h2>
          <p>Connect voice conversations directly to reservations, appointment bookings, lead qualification, and order processing.</p>
        </article>
        <article class="showcase-slide">
          <span class="slide-tag">04 • BUSINESS INTELLIGENCE</span>
          <h2>Make every conversation measurable.</h2>
          <p>Use conversation history, call transcripts, and performance insights to understand demand and improve operations.</p>
        </article>
      </div>
    </div>
  </div>
</section>
