<section class="section contact-section" id="contact">
  <div class="container contact-card glass-card">
    <div class="contact-copy reveal">
      <span class="section-label">READY TO AUTOMATE?</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Let's build your <span class="gradient-text">AI voice workflow.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Tell us about your business and the calls you want to automate. We\'ll show you where Vocabot can fit into your workflow.' }}</p>

      @php
        $sectionContactEmail = $cbhSiteContext['contact_email'] ?? 'hello@vocabot.ai';
        $sectionBusinessHours = $cbhSiteContext['business_hours'] ?? 'Mon – Fri, 9:00 AM – 6:00 PM';
      @endphp
      <div class="contact-details">
        <a href="mailto:{{ $sectionContactEmail }}"><i class="ri-mail-fill"></i> {{ $sectionContactEmail }}</a>
        <span class="contact-schedule"><i class="ri-time-line"></i> {{ $sectionBusinessHours }}</span>
      </div>
    </div>

    <form class="contact-form reveal" id="contactForm" novalidate method="POST" action="{{ route('contact.submit') }}">
      @csrf
      <input type="hidden" name="interest" value="Homepage Demo Request">

      <div class="form-row">
        <div class="form-group">
          <label for="name">Name</label>
          <input type="text" id="name" name="name" placeholder="Your name" required>
          <div class="error-message" id="error-name"></div>
        </div>
        <div class="form-group">
          <label for="email">Your Email</label>
          <input type="email" id="email" name="email" placeholder="you@gmail.com" required>
          <div class="error-message" id="error-email"></div>
        </div>
      </div>
      <div class="form-group">
        <label for="phone">Contact Number</label>
        <input type="tel" id="phone" name="phone" placeholder="+1 (555) 123-4567" autocomplete="tel">
        <div class="error-message" id="error-phone"></div>
      </div>
      <div class="form-group">
        <label for="message">What would you like to automate?</label>
        <textarea id="message" name="message" rows="4" placeholder="Tell us about your calls, bookings, or guest inquiry workflow..." required></textarea>
        <div class="error-message" id="error-message"></div>
      </div>
      <button class="btn btn-primary btn-lg" type="submit" id="submitBtn">{{ $content['button_text'] ?? 'Request a Demo' }} <i class="ri-arrow-right-line"></i></button>
      <p class="form-status" id="formStatus" role="status" aria-live="polite"></p>
    </form>
  </div>
</section>
