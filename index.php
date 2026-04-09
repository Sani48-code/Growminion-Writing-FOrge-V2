<?php
/**
 * GrowMinion Writing Forge — Main UI
 * Upload to public_html. No build step required.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GrowMinion Writing Forge — AI Service Page Generator</title>
  <meta name="description" content="AI-powered SEO service page copywriting tool. Generate conversion-optimised service pages instantly.">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

  <!-- ── Top Bar ─────────────────────────────────────────────── -->
  <header class="topbar">
    <a class="logo" href="#">
      <span class="logo-icon">✦</span>
      GrowMinion
      <span class="badge">Writing Forge</span>
    </a>
    <div style="display:flex;align-items:center;gap:.75rem;">
      <span style="font-size:.8rem;color:var(--text-subtle);">AI-Powered · SEO-Optimised · Instant</span>
    </div>
  </header>

  <!-- ── App Layout ───────────────────────────────────────────── -->
  <div class="app-layout">

    <!-- ── Left: Input Form ──────────────────────────────────── -->
    <aside class="form-panel">
      <h2>Brief Your Page</h2>

      <form id="forge-form" novalidate>

        <!-- Service Topic -->
        <div class="form-group">
          <label for="topic">Service Topic <span class="required">*</span></label>
          <input
            type="text"
            id="topic"
            name="topic"
            placeholder="e.g. Commercial Plumbing Repair"
            autocomplete="off"
            required
          >
        </div>

        <!-- Website URL -->
        <div class="form-group">
          <label for="url">Website URL</label>
          <input
            type="url"
            id="url"
            name="url"
            placeholder="https://yourwebsite.com"
          >
        </div>

        <!-- Competitor URLs -->
        <div class="form-group">
          <label for="competitor_urls">Competitor URLs</label>
          <textarea
            id="competitor_urls"
            name="competitor_urls"
            placeholder="https://competitor1.com&#10;https://competitor2.com"
            style="min-height:60px;"
          ></textarea>
        </div>

        <hr class="form-divider">

        <!-- Location -->
        <div class="form-group">
          <label for="location">Location / Service Area</label>
          <input
            type="text"
            id="location"
            name="location"
            placeholder="e.g. Dallas, TX or Greater London"
          >
        </div>

        <!-- Primary Keyword -->
        <div class="form-group">
          <label for="primary_keyword">Primary Keyword <span class="required">*</span></label>
          <input
            type="text"
            id="primary_keyword"
            name="primary_keyword"
            placeholder="e.g. commercial plumber Dallas"
            required
          >
        </div>

        <!-- Secondary Keywords -->
        <div class="form-group">
          <label for="secondary_keywords">Secondary Keywords</label>
          <input
            type="text"
            id="secondary_keywords"
            name="secondary_keywords"
            placeholder="e.g. pipe repair, drain cleaning, 24hr plumber"
          >
        </div>

        <hr class="form-divider">

        <!-- USP -->
        <div class="form-group">
          <label for="usp">Unique Selling Points</label>
          <textarea
            id="usp"
            name="usp"
            placeholder="e.g. 20 years experience, same-day service, fully insured, 5-star rated"
          ></textarea>
        </div>

        <!-- Pain Points -->
        <div class="form-group">
          <label for="pain_points">Customer Pain Points</label>
          <textarea
            id="pain_points"
            name="pain_points"
            placeholder="e.g. Unreliable contractors, hidden costs, long wait times, damage not fixed properly"
          ></textarea>
        </div>

        <!-- CTA Goal -->
        <div class="form-group">
          <label for="cta_goal">CTA Goal</label>
          <input
            type="text"
            id="cta_goal"
            name="cta_goal"
            placeholder="e.g. Book a free quote, Call us today, Request a callback"
          >
        </div>

        <hr class="form-divider">

        <!-- Submit -->
        <button type="submit" class="btn btn-primary" id="generate-btn">
          <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
          </svg>
          Generate Service Page
        </button>

      </form>
    </aside>

    <!-- ── Right: Output Panel ───────────────────────────────── -->
    <main class="output-panel">

      <!-- Error Box -->
      <div class="error-box" id="error-box" role="alert"></div>

      <!-- Progress -->
      <div class="progress-wrap" id="progress-wrap">
        <div class="progress-label" id="progress-label">
          <span class="spinner"></span>
          Analysing your brief…
        </div>
        <div class="progress-bar-track">
          <div class="progress-bar-fill" id="progress-bar"></div>
        </div>
      </div>

      <!-- Output Header (hidden until content loads) -->
      <div class="output-header" id="output-header" hidden>
        <h2>Generated Service Page</h2>
        <div class="output-actions">
          <button class="btn btn-outline" id="copy-all-btn" title="Copy all sections as HTML">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="9" y="9" width="13" height="13" rx="2"/>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
            </svg>
            Copy All HTML
          </button>
          <button class="btn btn-green" id="export-btn" title="Download as standalone HTML file">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="7 10 12 15 17 10"/>
              <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Export HTML
          </button>
        </div>
      </div>

      <!-- Section Cards rendered here by app.js -->
      <div id="output-wrap"></div>

      <!-- Empty State -->
      <div class="empty-state" id="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/>
          <polyline points="10 9 9 9 8 9"/>
        </svg>
        <h3>Your page will appear here</h3>
        <p>Fill in the brief on the left and click <strong>Generate Service Page</strong> to create AI-written, SEO-optimised copy.</p>
      </div>

    </main>
  </div>

  <!-- Toast container -->
  <div class="toast-container" id="toast-container" aria-live="polite"></div>

  <script src="assets/app.js"></script>
</body>
</html>
