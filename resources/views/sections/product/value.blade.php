<section class="section value">
    <div class="wrap value-grid">
        <div class="reveal">
            <div class="eyebrow">BUSINESS VALUE</div>
            <h2>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    What is one missed call <span>worth?</span>
                @endif
            </h2>
            <p>
                {{ $content['subheading'] ?? 'Every unanswered or delayed conversation can become a missed opportunity. Vocabot helps your team respond immediately and move routine conversations forward.' }}
            </p>
        </div>

        <div class="value-list reveal">
            <div><span>✓</span>Respond immediately</div>
            <div><span>✓</span>Capture customer intent</div>
            <div><span>✓</span>Automate repetitive conversations</div>
            <div><span>✓</span>Complete configured actions</div>
            <div><span>✓</span>Escalate when human help is needed</div>
        </div>
    </div>
</section>
