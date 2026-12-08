<section class="section faq-section" id="{{ $section['section_name'] ?? 'faq' }}">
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
      @endif
    </div>
  </div>
</section>
