<section class="trust-strip">
  <div class="container">
    <span>{{ $content['heading'] ?? 'BUILT FOR BUSINESSES THAT DEPEND ON EVERY CALL' }}</span>
    <div class="trust-items">
      @if(!empty($content['brands']) && is_array($content['brands']))
        @foreach($content['brands'] as $brand)
          <span><i class="ri-checkbox-circle-fill"></i> {{ $brand }}</span>
        @endforeach
      @else
        <span><i class="ri-phone-line"></i> Call Handling</span>
        <span><i class="ri-calendar-check-line"></i> Booking</span>
        <span><i class="ri-customer-service-2-line"></i> Support</span>
      @endif
    </div>
  </div>
</section>
