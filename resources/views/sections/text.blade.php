<section class="section text-section" id="{{ $section['section_name'] ?? 'text' }}">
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

    @if(!empty($content['rich_body']) || !empty($content['html']))
      <div class="glass-card reveal" style="padding: 36px; margin: 20px auto; max-width: 900px; line-height: 1.8;">
        {!! $content['rich_body'] ?? $content['html'] !!}
      </div>
    @elseif(!empty($content['body']) || !empty($content['text']))
      <div class="glass-card reveal" style="padding: 36px; margin: 20px auto; max-width: 900px; line-height: 1.8;">
        {!! nl2br(e((string) ($content['body'] ?? $content['text']))) !!}
      </div>
    @endif
  </div>
</section>
