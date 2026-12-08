<section id="contact" class="final">
    <div class="wrap final-card reveal">
        <div class="eyebrow">GET STARTED</div>
        <h2>
            @if(!empty($content['heading']))
                {!! $content['heading'] !!}
            @else
                Your next call could already be <span>automated.</span>
            @endif
        </h2>
        <p>{{ $content['subheading'] ?? 'See how a Vocabot AI voice workflow could fit your business.' }}</p>
        <a class="btn btn-primary btn-lg" href="{{ $content['button_url'] ?? url('/contact') }}">
            {{ $content['button_text'] ?? 'Book a Free Demo' }} <b>→</b>
        </a>
    </div>
</section>
