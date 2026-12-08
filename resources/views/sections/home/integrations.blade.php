<section class="section integrations-section" id="integrations">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">INTEGRATIONS</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Works with your <span class="gradient-text">existing workflow.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Connect Vocabot with the tools your business relies on — from table management and calendar systems to telephony lines and CRM tools.' }}</p>
    </div>

    <div class="integration-grid">
      @if(!empty($content['integrations']) && is_array($content['integrations']))
        @php
          $intIcons = ['ri-calendar-line', 'ri-database-2-line', 'ri-shopping-cart-line', 'ri-phone-line', 'ri-flow-chart', 'ri-bar-chart-2-line'];
        @endphp
        @foreach($content['integrations'] as $idx => $intName)
          <div class="integration-card glass-card reveal">
            <i class="{{ $intIcons[$idx % 6] }}"></i>
            <span>{{ $intName }}</span>
          </div>
        @endforeach
      @else
        <div class="integration-card glass-card reveal"><i class="ri-calendar-line"></i><span>Calendars</span></div>
        <div class="integration-card glass-card reveal"><i class="ri-database-2-line"></i><span>CRM</span></div>
        <div class="integration-card glass-card reveal"><i class="ri-shopping-cart-line"></i><span>Commerce</span></div>
        <div class="integration-card glass-card reveal"><i class="ri-phone-line"></i><span>Telephony</span></div>
        <div class="integration-card glass-card reveal"><i class="ri-flow-chart"></i><span>Automation</span></div>
        <div class="integration-card glass-card reveal"><i class="ri-bar-chart-2-line"></i><span>Analytics</span></div>
      @endif
    </div>
  </div>
</section>
