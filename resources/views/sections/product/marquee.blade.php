<section class="marquee-band" aria-hidden="true">
    <div class="marquee-track">
        @php
            $items = $content['items'] ?? [
                'ANSWER CALLS',
                'UNDERSTAND REQUESTS',
                'CHECK AVAILABILITY',
                'MANAGE BOOKINGS',
                'ANSWER QUESTIONS',
                'HANDLE CANCELLATIONS',
            ];
        @endphp
        <!-- First set -->
        <div class="marquee-set" aria-hidden="true">
            @foreach($items as $item)
                <span>{{ strtoupper($item) }}</span>
                <b>✦</b>
            @endforeach
        </div>
        <!-- Duplicate for seamless loop -->
        <div class="marquee-set" aria-hidden="true">
            @foreach($items as $item)
                <span>{{ strtoupper($item) }}</span>
                <b>✦</b>
            @endforeach
        </div>
    </div>
</section>
