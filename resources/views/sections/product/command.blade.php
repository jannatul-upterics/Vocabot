<section id="product" class="section command">
    <div class="wrap">
        <div class="section-head left reveal">
            <div class="eyebrow">THE PRODUCT</div>
            <h2>
                @if(!empty($content['heading']))
                    {!! $content['heading'] !!}
                @else
                    Your AI <span>command center.</span>
                @endif
            </h2>
            <p>
                {{ $content['subheading'] ?? 'See what your voice agent understands, what it is doing and where each conversation ends up.' }}
            </p>
        </div>

        <div class="dashboard reveal">
            <aside>
                <div class="side-logo">V<span>·</span>BOT</div>
                <div class="side-item active">◉ <span>Overview</span></div>
                <div class="side-item">◌ <span>Live Calls</span></div>
                <div class="side-item">◇ <span>Workflows</span></div>
                <div class="side-item">□ <span>Conversations</span></div>
                <div class="side-item">⚙ <span>Settings</span></div>

                <div class="side-user">
                    <div>V</div>
                    <span>
                        Vocabot Agent
                        <small>AI Voice Agent</small>
                    </span>
                </div>
            </aside>

            <div class="dash-main">
                <div class="dash-header">
                    <div>
                        <small>OVERVIEW</small>
                        <strong class="dash-greeting" style="display:block; font-size: 1.25rem; font-weight: 700;">Good morning.</strong>
                    </div>
                    <span class="status-pill">● Agent active</span>
                </div>

                <div class="metrics">
                    <div>
                        <small>LIVE CONVERSATIONS</small>
                        <strong>12</strong>
                        <span>Right now</span>
                    </div>
                    <div>
                        <small>WORKFLOWS RUNNING</small>
                        <strong>08</strong>
                        <span>In progress</span>
                    </div>
                    <div>
                        <small>ACTIONS COMPLETED</small>
                        <strong>24</strong>
                        <span>This session</span>
                    </div>
                </div>

                <div class="dash-grid">
                    <div class="activity">
                        <div class="box-title">
                            <b>Live activity</b>
                            <span>View all →</span>
                        </div>
                        <div class="activity-row">
                            <i class="dot"></i>
                            <div>
                                <b>Reservation Intent Detected</b>
                                <small>Customer call · 12 sec ago</small>
                            </div>
                            <strong>Running</strong>
                        </div>
                        <div class="activity-row">
                            <i class="dot"></i>
                            <div>
                                <b>Calls Handled</b>
                                <small>Customer call · 31 sec ago</small>
                            </div>
                            <strong>Completed</strong>
                        </div>
                        <div class="activity-row">
                            <i class="dot"></i>
                            <div>
                                <b>Support question answered</b>
                                <small>Customer call · 48 sec ago</small>
                            </div>
                            <strong>Completed</strong>
                        </div>
                    </div>

                    <div class="intent">
                        <div class="box-title">
                            <b>Current intent</b>
                            <span>LIVE</span>
                        </div>
                        <div class="intent-ring">
                            <strong>92%</strong>
                            <small>confidence</small>
                        </div>
                        <strong class="intent-title" style="display:block; font-size: 1.15rem; font-weight: 700; margin-bottom: 6px;">Table Reservation</strong>
                        <p>
                            AI is checking configured availability
                            and preparing the next action.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
