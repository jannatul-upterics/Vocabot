<section class="section demo-section" id="demo">
  <div class="container demo-grid">
    <div class="demo-copy reveal">
      <span class="section-label">{{ $content['tag'] ?? 'LIVE AI DEMO' }}</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          Hear how <span class="gradient-text">Vocabot talks.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Experience a sample AI conversation and see how a natural voice interaction can become a real business workflow.' }}</p>

      <div class="demo-points">
        <div><i class="ri-checkbox-circle-fill"></i><span>Natural conversational responses</span></div>
        <div><i class="ri-checkbox-circle-fill"></i><span>Context-aware questions and answers</span></div>
        <div><i class="ri-checkbox-circle-fill"></i><span>Workflow automation and human handoff</span></div>
      </div>
    </div>

    <div class="audio-card glass-card reveal">
      <div class="audio-top">
        <div class="audio-avatar"><i class="ri-mic-2-fill"></i></div>
        <div>
          <span>Vocabot AI</span>
          <strong>Voice Assistant Demo</strong>
        </div>
        <span class="live-badge"><i class="ri-radio-button-line"></i> DEMO</span>
      </div>

      <div class="audio-visualizer" id="audioVisualizer" aria-hidden="true">
        <i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
      </div>

      <audio id="demoAudio" controls preload="metadata">
        <source src="{{ asset(ltrim($content['audio_src'] ?? 'demo.mp3', '/')) }}" type="audio/mpeg">
        Your browser does not support the audio element.
      </audio>

      <div class="audio-caption">
        <span>Sample conversation</span>
        <span>AI Voice Agent</span>
      </div>
    </div>
  </div>
</section>
