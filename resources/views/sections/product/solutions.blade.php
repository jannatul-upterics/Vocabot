<section id="solutions" class="section dark">
    <div class="wrap">
        <div class="center-head reveal">
            <div class="eyebrow">ONE AGENT · MANY JOBS</div>
            <h2>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    Voice that does <span>more than talk.</span>
                @endif
            </h2>
        </div>

        <div class="jobs reveal">
            @if(!empty($content['jobs']) && is_array($content['jobs']))
                @php
                    $jobIcons = ['◉', '◫', '◌', '↗'];
                @endphp
                @foreach($content['jobs'] as $idx => $job)
                    <article>
                        <b>{{ sprintf('%02d', $idx + 1) }}</b>
                        <div class="job-icon">{{ $jobIcons[$idx % 4] }}</div>
                        <h3>{{ is_array($job) ? ($job['title'] ?? '') : $job }}</h3>
                        <p>{{ is_array($job) ? ($job['description'] ?? '') : 'Specialized AI workflow.' }}</p>
                    </article>
                @endforeach
            @else
                <article>
                    <b>01</b>
                    <div class="job-icon">◉</div>
                    <h3>24/7 Call Answering</h3>
                    <p>Answer inbound calls instantly on the first ring and keep conversations moving.</p>
                </article>
                <article>
                    <b>02</b>
                    <div class="job-icon">◫</div>
                    <h3>Reservations & Booking</h3>
                    <p>Book, reschedule, or cancel reservations based on your real-time availability rules.</p>
                </article>
                <article>
                    <b>03</b>
                    <div class="job-icon">◌</div>
                    <h3>Guest FAQs & Support</h3>
                    <p>Answer recurring questions about hours, directions, menus, and policies instantly.</p>
                </article>
                <article>
                    <b>04</b>
                    <div class="job-icon">↗</div>
                    <h3>Live Staff Handoff</h3>
                    <p>Route complex inquiries, VIP customers, or sensitive calls directly to your team.</p>
                </article>
            @endif
        </div>
    </div>
</section>
