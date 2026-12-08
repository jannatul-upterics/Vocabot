<section id="conversation" class="section conversation">
    <div class="wrap convo-grid" id="demo">
        <div class="convo-copy reveal">
            <div class="eyebrow">WATCH AI WORK</div>
            <h2>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    Conversation goes in.<br><span>Action comes out.</span>
                @endif
            </h2>
            <p>
                {{ $content['subheading'] ?? 'Vocabot connects what customers say to what your business needs to do next.' }}
            </p>

            <div class="flow-list">
                <div><b>01</b><span>Capture intent</span><i>→</i></div>
                <div><b>02</b><span>Understand context</span><i>→</i></div>
                <div><b>03</b><span>Run workflow</span><i>→</i></div>
                <div><b>04</b><span>Complete action</span><i>✓</i></div>
            </div>
        </div>

        <div class="transcript reveal">
            <div class="trans-head">
                <span>LIVE CONVERSATION</span>
                <strong>● PLAYING</strong>
            </div>

            <div class="wave">
                <i></i><i></i><i></i><i></i><i></i>
                <i></i><i></i><i></i><i></i><i></i>
                <i></i><i></i><i></i><i></i><i></i>
            </div>

            <div class="line">
                <small>CUSTOMER</small>
                <p>“Can I book something for Friday afternoon?”</p>
            </div>

            <div class="line ai-line">
                <small>VOCABOT</small>
                <p>“Of course. I'll check Friday afternoon availability for you.”</p>
            </div>

            <div class="analysis">
                <div><small>INTENT</small><b>Reservation</b></div>
                <div><small>ACTION</small><b>Check availability</b></div>
                <div><small>STATUS</small><b class="live-text">Processing…</b></div>
            </div>

            <button class="play" id="playDemo" type="button">
                <span class="play-icon">▶</span>
                <span class="play-text">Play conversation</span>
            </button>
        </div>
    </div>
</section>
