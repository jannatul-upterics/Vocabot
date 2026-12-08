<section class="section sectors-section" id="sectors">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['heading'] ?? 'SOLUTIONS FOR EVERY SECTOR' }}</span>
      <h2>One platform.<br><span class="gradient-text">Every industry.</span></h2>
      <p>{{ $content['subheading'] ?? 'Vocabot can be configured around the workflows, terminology and customer journeys of different industries.' }}</p>
    </div>

    <div class="sector-grid">
      @if(!empty($content['sectors']) && is_array($content['sectors']))
        @foreach($content['sectors'] as $sector)
          <article class="sector-card glass-card reveal">
            <i class="ri-checkbox-circle-fill"></i>
            <h3>{{ $sector }}</h3>
            <p>Specialized workflows and voice intelligence.</p>
          </article>
        @endforeach
      @else
        <article class="sector-card glass-card reveal"><i class="ri-hospital-line"></i><h3>Healthcare</h3><p>Appointments, patient questions and call routing.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-restaurant-2-line"></i><h3>Restaurants</h3><p>Reservations, orders, FAQs and customer calls.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-building-2-line"></i><h3>Real Estate</h3><p>Lead qualification, property inquiries and follow-ups.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-bank-line"></i><h3>Banking</h3><p>Customer information, routing and service workflows.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-shield-check-line"></i><h3>Insurance</h3><p>Lead intake, policy questions and customer support.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-store-2-line"></i><h3>Retail</h3><p>Product questions, orders and customer assistance.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-hotel-line"></i><h3>Hospitality</h3><p>Bookings, guest requests and service conversations.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-graduation-cap-line"></i><h3>Education</h3><p>Admissions inquiries, scheduling and support.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-truck-line"></i><h3>Logistics</h3><p>Customer updates, scheduling and inbound requests.</p></article>
        <article class="sector-card glass-card reveal"><i class="ri-customer-service-2-line"></i><h3>Professional Services</h3><p>Lead intake, qualification and appointment booking.</p></article>
      @endif
    </div>
  </div>
</section>
