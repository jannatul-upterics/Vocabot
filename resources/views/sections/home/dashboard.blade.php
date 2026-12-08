<section class="section dashboard-section">
  <div class="container dashboard-grid">
    <div class="dashboard-copy reveal">
      <span class="section-label">CONTROL CENTER</span>
      <h2>
        @if(!empty($content['heading']))
          {!! $content['heading'] !!}
        @else
          See what your AI agent is doing <span class="gradient-text">in real time.</span>
        @endif
      </h2>
      <p>{{ $content['subheading'] ?? 'Monitor guest conversations, reservations, and AI performance from one central dashboard.' }}</p>

      <div class="check-list">
        <div><i class="ri-checkbox-circle-fill"></i> Live call monitoring</div>
        <div><i class="ri-checkbox-circle-fill"></i> Reservation management</div>
        <div><i class="ri-checkbox-circle-fill"></i> Conversation history</div>
        <div><i class="ri-checkbox-circle-fill"></i> Call & booking analytics</div>
        <div><i class="ri-checkbox-circle-fill"></i> Human handoff visibility</div>
      </div>

      <a class="btn btn-primary" href="#contact" style="margin-top: 28px;">See Vocabot in Action <i class="ri-arrow-right-line"></i></a>
    </div>

    <div class="dashboard-window glass-card reveal" id="dashboardCard">
      <div class="dashboard-header">
        <div>
          <span>Vocabot Control Center</span>
          <strong>AI Agent Overview</strong>
        </div>
        <span class="status-pill"><i class="ri-checkbox-circle-fill"></i> Operational</span>
      </div>

      <div class="metric-grid">
        <div class="metric"><span>Active Calls</span><strong>12</strong><small><i class="ri-arrow-up-line"></i> Live now</small></div>
        <div class="metric"><span>Reservations</span><strong>38</strong><small><i class="ri-calendar-check-line"></i> Today</small></div>
        <div class="metric"><span>Calls Handled</span><strong>24</strong><small><i class="ri-user-follow-line"></i> Today</small></div>
        <div class="metric"><span>Bookings Completed</span><strong>96%</strong><small><i class="ri-checkbox-circle-line"></i> Automated</small></div>
      </div>

      <div class="activity">
        <div class="activity-title"><strong>Live Activity</strong><span>Updated now</span></div>
        <div class="activity-row"><span class="activity-icon"><i class="ri-calendar-check-fill"></i></span><div><strong>Reservation Confirmed</strong><span>Customer requested 3:00 PM</span></div><time>now</time></div>
        <div class="activity-row"><span class="activity-icon"><i class="ri-user-add-fill"></i></span><div><strong>Guest Query Resolved</strong><span>Customer asked about table availability</span></div><time>2m</time></div>
        <div class="activity-row"><span class="activity-icon"><i class="ri-phone-fill"></i></span><div><strong>Call Transfered</strong><span>Complex request routed to staff</span></div><time>5m</time></div>
      </div>
    </div>
  </div>
</section>
