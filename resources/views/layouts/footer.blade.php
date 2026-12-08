@php
  $logoUrl = $cbhAppearance['logo_url'] ?? (asset('images/logo2.webp').'?v='.filemtime(public_path('images/logo2.webp')));
  $siteName = $cbhSiteContext['name'] ?? 'Vocabot';
  $socials = is_array($cbhSiteContext['social_links'] ?? null) ? $cbhSiteContext['social_links'] : [];
  $linkedinUrl = ! empty($socials['linkedin']) ? $socials['linkedin'] : url('/contact');
  $instagramUrl = ! empty($socials['instagram']) ? $socials['instagram'] : url('/contact');
  $facebookUrl = ! empty($socials['facebook']) ? $socials['facebook'] : url('/contact');
@endphp
<!-- ================= FOOTER ================= -->
<footer class="footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand logo" href="{{ url('/') }}">
        <img src="{{ $logoUrl }}"
             alt="{{ $siteName }} AI Voice Receptionist Logo"
             width="36"
             height="36"
             style="object-fit: contain; max-height: 36px; width: auto;"
             onerror="this.onerror=null; this.src='{{ asset('images/logo2.webp') }}';">
        @if(strtolower($siteName) === 'vocabot')
          <span><b>Voca</b>bot</span>
        @else
          <span>{{ $siteName }}</span>
        @endif
      </a>
      <p>{{ $cbhSiteContext['description'] ?? '24/7 AI voice receptionist that answers customer calls, manages reservations, and turns conversations into completed workflows.' }}</p>
      <div class="socials">
        <a href="{{ $linkedinUrl }}" aria-label="Contact {{ $siteName }} on LinkedIn"><i class="ri-linkedin-fill"></i></a>
        <a href="{{ $instagramUrl }}" aria-label="Contact {{ $siteName }} on Instagram"><i class="ri-instagram-line"></i></a>
        <a href="{{ $facebookUrl }}" aria-label="Contact {{ $siteName }} on Facebook"><i class="ri-facebook-fill"></i></a>
      </div>
    </div>

    <nav class="footer-nav" aria-label="Footer navigation">
      <div class="footer-col">
        <h3>Product</h3>
        <div class="footer-links">
          <a href="{{ url('/product') }}">Overview</a>
          <a href="{{ url('/how-it-works') }}">How It Works</a>
          <a href="{{ url('/#demo') }}">AI Voice Demo</a>
          <a href="{{ url('/integrations') }}">Integrations</a>
        </div>
      </div>

      <div class="footer-col">
        <h3>Solutions</h3>
        <div class="footer-links">
          <a href="{{ url('/solutions') }}">Restaurant Calls</a>
          <a href="{{ url('/solutions#use-cases') }}">Table Reservations</a>
          <a href="{{ url('/solutions#workflow') }}">Voice Workflows</a>
          <a href="{{ url('/solutions#benefits') }}">Impact & ROI</a>
        </div>
      </div>

      <div class="footer-col footer-col-company">
        <h3>Company</h3>
        <div class="footer-links">
          <a href="{{ url('/#faq') }}">FAQ</a>
          <a href="{{ url('/contact') }}">Contact</a>
          <a href="{{ url('/policy#privacy') }}">Privacy Policy</a>
          <a href="{{ url('/policy#terms') }}">Terms of Service</a>
        </div>
      </div>
    </nav>
  </div>

  <div class="container footer-bottom">
    <span>&copy; <span id="year">{{ date('Y') }}</span> {{ $siteName }}. All rights reserved.</span>
    <span>AI voice automation for modern businesses.</span>
  </div>
</footer>
