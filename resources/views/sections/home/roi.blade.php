<section class="section roi-section" id="roi">
  <div class="container roi-card glass-card reveal">
    <div class="roi-copy">
      <span class="section-label">BUSINESS IMPACT</span>
      <h2>{{ $content['heading'] ?? 'What could faster call response mean for your business?' }}</h2>
      <p>{{ $content['subheading'] ?? 'Use this simple estimator to explore the potential value of conversations that are currently missed. This is an estimate, not a guaranteed result.' }}</p>
    </div>

    <div class="roi-calculator" id="roi-calculator">
      <label>
        Average value per conversion
        <div class="input-wrap"><span>₹</span><input id="dealValue" type="number" min="0" value="1500"></div>
      </label>

      <label>
        Missed opportunities per day
        <div class="input-wrap"><i class="ri-phone-off-line"></i><input id="missedCalls" type="number" min="0" value="5"></div>
      </label>

      <label>
        Working days per month
        <div class="input-wrap"><i class="ri-calendar-line"></i><input id="workingDays" type="number" min="1" value="26"></div>
      </label>

      <div class="roi-result">
        <span>Estimated monthly opportunity</span>
        <strong id="roiValue">₹1,95,000</strong>
        <small>Based on the assumptions above.</small>
      </div>
    </div>
  </div>
</section>
