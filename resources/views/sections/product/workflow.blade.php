<section id="how-it-works" class="section workflow-section">
    <div class="wrap">
        <div class="center-head reveal">
            <div class="eyebrow">WORKFLOW ENGINE</div>
            <h2>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    Built around how your <span>business works.</span>
                @endif
            </h2>
            <p>
                {{ $content['subheading'] ?? 'From a simple answer to a multi-step workflow, Vocabot can turn conversations into configured actions.' }}
            </p>
        </div>

        <div class="workflow-map reveal">
            <div class="node customer-node">
                <small>01</small>
                <b>Customer Call</b>
                <span>“I need an appointment.”</span>
            </div>
            <div class="connector">→</div>
            <div class="node">
                <small>02</small>
                <b>AI Understands</b>
                <span>Intent · Context · Details</span>
            </div>
            <div class="connector">→</div>
            <div class="node">
                <small>03</small>
                <b>Workflow Runs</b>
                <span>Rules · Systems · Actions</span>
            </div>
            <div class="connector">→</div>
            <div class="node outcome">
                <small>04</small>
                <b>Action Completed</b>
                <span>Booking · Lead · Answer</span>
            </div>
        </div>
    </div>
</section>
