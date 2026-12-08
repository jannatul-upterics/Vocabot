<section class="section workflow-section" id="how-it-works">
  <div class="container">
    <div class="section-heading center reveal">
      <span class="section-label">{{ $content['tag'] ?? 'HOW IT WORKS' }}</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          From conversation to <span class="gradient-text">completion.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Vocabot combines natural voice conversations with workflow automation.' }}</p>
    </div>

    <div class="steps">
      @if(!empty($content['steps']) && is_array($content['steps']))
        @php
          $stepIcons = ['ri-phone-fill', 'ri-sparkling-2-fill', 'ri-flow-chart', 'ri-checkbox-circle-fill'];
        @endphp
        @foreach($content['steps'] as $idx => $step)
          <div class="step reveal">
            <div class="step-number">{{ $step['step'] ?? sprintf('%02d', $idx + 1) }}</div>
            <div class="step-line"></div>
            <div class="step-icon"><i class="{{ $stepIcons[$idx % 4] }}"></i></div>
            <h3>{{ $step['title'] ?? '' }}</h3>
            <p>{{ $step['description'] ?? '' }}</p>
          </div>
        @endforeach
      @else
        <div class="step reveal">
          <div class="step-number">01</div>
          <div class="step-line"></div>
          <div class="step-icon"><i class="ri-phone-fill"></i></div>
          <h3>Inbound Call</h3>
          <p>A customer calls your business to make a reservation, book an appointment, or ask a question.</p>
        </div>

        <div class="step reveal">
          <div class="step-number">02</div>
          <div class="step-line"></div>
          <div class="step-icon"><i class="ri-sparkling-2-fill"></i></div>
          <h3>AI Understands</h3>
          <p>Vocabot AI listens, processes caller intent, and responds with natural voice conversation in real time.</p>
        </div>

        <div class="step reveal">
          <div class="step-number">03</div>
          <div class="step-line"></div>
          <div class="step-icon"><i class="ri-flow-chart"></i></div>
          <h3>Workflow Automation</h3>
          <p>It verifies availability, qualifies requests, captures details, and triggers business workflow actions.</p>
        </div>

        <div class="step reveal">
          <div class="step-number">04</div>
          <div class="step-icon"><i class="ri-checkbox-circle-fill"></i></div>
          <h3>Task Confirmed</h3>
          <p>The AI completes the task, confirms with the customer, and syncs updates to your system without manual work.</p>
        </div>
      @endif
    </div>
  </div>
</section>
