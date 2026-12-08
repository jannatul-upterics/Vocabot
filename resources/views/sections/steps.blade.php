<section class="section workflow-section" id="{{ $section['section_name'] ?? 'workflow' }}">
  <div class="container">
    @if(!empty($content['heading']) || !empty($content['subheading']) || !empty($content['tag']))
      <div class="section-heading center reveal">
        @if(!empty($content['tag']))
          <span class="section-label">{{ $content['tag'] }}</span>
        @endif
        @if(!empty($content['heading']))
          <h2>{!! $content['heading'] !!}</h2>
        @endif
        @if(!empty($content['subheading']))
          <p>{{ $content['subheading'] }}</p>
        @endif
      </div>
    @endif

    @if(!empty($content['steps']) && is_array($content['steps']))
      @php
        $stepIcons = ['ri-phone-fill', 'ri-sparkling-2-fill', 'ri-flow-chart', 'ri-checkbox-circle-fill'];
      @endphp
      <div class="steps">
        @foreach($content['steps'] as $idx => $step)
          <div class="step reveal">
            <div class="step-number">{{ $step['step'] ?? sprintf('%02d', $idx + 1) }}</div>
            <div class="step-line"></div>
            <div class="step-icon"><i class="{{ $stepIcons[$idx % 4] }}"></i></div>
            <h3>{{ $step['title'] ?? '' }}</h3>
            <p>{{ $step['description'] ?? '' }}</p>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</section>
