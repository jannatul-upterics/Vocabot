<section class="hero" id="home">
    <div class="container hero-grid">
        <div class="hero-copy reveal">
            <div class="eyebrow"><span></span> {{ $content['eyebrow'] ?? 'AI VOICE AGENTS • AVAILABLE 24/7' }}</div>

            <h1>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    Power Your
                    <br>
                    Business
                    <span class="gradient-text">With Intelligent Voice.</span>
                @endif
            </h1>

            <p class="hero-lead">
                {{ $content['subheading'] ?? 'Vocabot answers, understands and takes action across your business — from the first hello to the final workflow.' }}
            </p>

            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="{{ $content['cta_url'] ?? url('/contact') }}">
                    {{ $content['cta_primary'] ?? 'Book a Free Demo' }} <i class="ri-arrow-right-line"></i>
                </a>

                <a class="btn btn-ghost btn-lg" href="#demo">
                    See AI in action
                    <span>↓</span>
                </a>
            </div>

            <div class="micro-proof">
                <span>●</span>
                Natural conversations connected to real business workflows.
            </div>
        </div>

        <!-- Phone / AI Conversation Stage -->
        <div class="phone-stage">
            <div class="ring r1" aria-hidden="true"></div>
            <div class="ring r2" aria-hidden="true"></div>

            <div class="call-card">
                <header class="call-top">
                    <div class="status-badge"></div>
                </header>

                <div class="thinking" aria-live="polite">
                    <span class="dot" aria-hidden="true"></span>
                    <span class="dot" aria-hidden="true"></span>
                    <span class="dot" aria-hidden="true"></span>
                </div>
            </div>
        </div>
    </div>
</section>
