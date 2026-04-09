<?php /* GrowMinion Writing Forge — Main UI */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GrowMinion Writing Forge — AI SEO Service Page Writer</title>
  <meta name="description" content="7-stage AI research and writing system. Analyzes your business, competitors, and market — then writes content that converts.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&family=DM+Mono:wght@400;500&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- ── NAVBAR ─────────────────────────────────────────────────── -->
<nav class="navbar">
  <div class="navbar-inner">
    <a class="nav-logo" href="#">
      <span class="logo-mark">GrowMinion</span><span class="logo-sub"> Writing Forge</span>
    </a>
    <span class="nav-badge">Powered by Claude AI</span>
  </div>
</nav>

<!-- ── HERO ───────────────────────────────────────────────────── -->
<section class="hero-section" id="hero">
  <div class="container hero-grid">
    <div class="hero-left">
      <div class="hero-label">&#10022; AI-Powered SEO Copywriting</div>
      <h1 class="hero-headline">Write Service Pages<br>That Actually Rank</h1>
      <p class="hero-sub">7-stage AI research and writing system. Analyzes your business, your competitors, and your market &mdash; then writes content that converts.</p>
      <div class="hero-pills">
        <span class="pill">&#10022; Website Analysis</span>
        <span class="pill">&#10022; Competitor Research</span>
        <span class="pill">&#10022; EEAT Compliant</span>
      </div>
      <a href="#form-section" class="hero-cta">Start Writing</a>
    </div>
    <div class="hero-right">
      <div class="hero-decoration">
        <img src="https://images.unsplash.com/photo-1542435503-ec7b0f43a6d0?w=600&q=70" alt="SEO analytics" loading="lazy">
      </div>
    </div>
  </div>
</section>

<!-- ── FORM SECTION ────────────────────────────────────────────── -->
<section class="form-section" id="form-section">
  <div class="container">
    <div class="section-eyebrow">Fill in your project details below</div>
    <h2 class="section-title">Tell us about your business and goal</h2>

    <div class="form-card" id="form-card">
      <form id="forge-form" novalidate>

        <!-- SECTION 1 -->
        <div class="form-section-divider">
          <span class="form-section-label">Section 1 &mdash; Business Information</span>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="business_name">Business Name <span class="req">*</span></label>
            <input type="text" id="business_name" name="business_name" autocomplete="off" required>
            <span class="field-error" id="err-business_name"></span>
          </div>
          <div class="form-group">
            <label for="business_url">Business Website URL <span class="req">*</span></label>
            <input type="url" id="business_url" name="business_url" placeholder="https://yourbusiness.com" required>
            <span class="field-error" id="err-business_url"></span>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="location">Location / Service Area <span class="req">*</span></label>
            <input type="text" id="location" name="location" placeholder="e.g. Panama City Beach, FL" required>
            <span class="field-error" id="err-location"></span>
          </div>
          <div class="form-group">
            <label for="years_in_business">Years in Business</label>
            <input type="text" id="years_in_business" name="years_in_business" placeholder="e.g. 15 years">
          </div>
        </div>

        <div class="form-group">
          <label for="licenses">Licenses and Certifications</label>
          <input type="text" id="licenses" name="licenses" placeholder="e.g. CRC#1333752, ASME certified">
        </div>

        <div class="form-group">
          <label for="trust_signals">Trust Signals and Awards</label>
          <textarea id="trust_signals" name="trust_signals" rows="3" placeholder="e.g. 500+ installs, A+ BBB rating, Google 4.9 stars"></textarea>
        </div>

        <!-- SECTION 2 -->
        <div class="form-section-divider">
          <span class="form-section-label">Section 2 &mdash; Service and Content Focus</span>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="topic">Service Topic Name <span class="req">*</span></label>
            <input type="text" id="topic" name="topic" placeholder="e.g. Residential Elevator Installation" required>
            <span class="field-error" id="err-topic"></span>
          </div>
          <div class="form-group">
            <label for="primary_keyword">Primary Keyword (one only) <span class="req">*</span></label>
            <input type="text" id="primary_keyword" name="primary_keyword" placeholder="e.g. home elevator installation Florida" required>
            <span class="field-error" id="err-primary_keyword"></span>
          </div>
        </div>

        <div class="form-group">
          <label for="secondary_keywords">Secondary and Long-tail Keywords</label>
          <textarea id="secondary_keywords" name="secondary_keywords" rows="3" placeholder="comma separated — e.g. residential lift, home elevator cost"></textarea>
        </div>

        <div class="form-group">
          <label for="entities">Entities and Terms</label>
          <textarea id="entities" name="entities" rows="2" placeholder="e.g. Savaria S-2000, ASME A17.1, pneumatic vacuum elevator"></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="page_title_intent">Page Title and H1 Intent</label>
            <input type="text" id="page_title_intent" name="page_title_intent" placeholder="e.g. Home Elevator Installation in Florida">
          </div>
          <div class="form-group">
            <label for="word_count">Target Word Count</label>
            <select id="word_count" name="word_count">
              <option value="1500 words">1500 words</option>
              <option value="2000 words" selected>2000 words</option>
              <option value="2500 words">2500 words</option>
              <option value="3000+ words">3000+ words</option>
            </select>
          </div>
        </div>

        <!-- SECTION 3 -->
        <div class="form-section-divider">
          <span class="form-section-label">Section 3 &mdash; Business Strategy</span>
        </div>

        <div class="form-group">
          <label for="usp">Unique Selling Points</label>
          <textarea id="usp" name="usp" rows="4" placeholder="List all USPs — the system will select and use one only"></textarea>
        </div>

        <div class="form-group">
          <label for="icp">Ideal Customer Profile</label>
          <textarea id="icp" name="icp" rows="3" placeholder="Describe your ideal customers — system uses one trait only"></textarea>
        </div>

        <div class="form-group">
          <label for="pain_points">Customer Pain Points</label>
          <textarea id="pain_points" name="pain_points" rows="3" placeholder="List known pain points — system uses one only"></textarea>
        </div>

        <div class="form-group">
          <label for="cta_goal">Primary CTA Goal</label>
          <select id="cta_goal" name="cta_goal">
            <option value="Get a Free Quote">Get a Free Quote</option>
            <option value="Book a Consultation">Book a Consultation</option>
            <option value="Call Now">Call Now</option>
            <option value="Request a Site Visit">Request a Site Visit</option>
            <option value="Download a Free Guide">Download a Free Guide</option>
            <option value="Get a Free Estimate">Get a Free Estimate</option>
          </select>
        </div>

        <!-- SECTION 4 -->
        <div class="form-section-divider">
          <span class="form-section-label">Section 4 &mdash; Competitor Research</span>
        </div>

        <div id="competitor-fields">
          <div class="form-group competitor-field">
            <label>Competitor URL 1</label>
            <input type="url" class="competitor-url-input" placeholder="https://competitor1.com">
          </div>
          <div class="form-group competitor-field">
            <label>Competitor URL 2</label>
            <input type="url" class="competitor-url-input" placeholder="https://competitor2.com">
          </div>
          <div class="form-group competitor-field">
            <label>Competitor URL 3</label>
            <input type="url" class="competitor-url-input" placeholder="https://competitor3.com">
          </div>
        </div>
        <button type="button" id="add-competitor-btn" class="add-competitor-btn">+ Add Competitor</button>

        <!-- SECTION 5 -->
        <div class="form-section-divider">
          <span class="form-section-label">Section 5 &mdash; Additional Context (optional)</span>
        </div>

        <div class="form-group">
          <label for="existing_content">Existing content to improve</label>
          <textarea id="existing_content" name="existing_content" rows="4" placeholder="Paste any current page content you want us to improve"></textarea>
        </div>

        <div class="form-group">
          <label for="specific_sections">Specific sections to include</label>
          <textarea id="specific_sections" name="specific_sections" rows="2" placeholder="Any specific H2 sections you want included"></textarea>
        </div>

        <!-- SUBMIT -->
        <button type="submit" class="submit-btn" id="submit-btn">Start Writing Process</button>
        <p class="submit-hint">This process runs 7 research and writing stages. Average time: 3&ndash;5 minutes.</p>

      </form>
    </div><!-- .form-card -->
  </div>
</section>

<!-- ── PROGRESS SECTION ─────────────────────────────────────────── -->
<section class="progress-section" id="progress-section" style="display:none">
  <div class="container">
    <div class="progress-panel">
      <h2 class="progress-title">Running your content pipeline</h2>

      <div class="progress-bar-container">
        <div class="progress-bar-inner" id="progress-bar-inner" style="width:0%"></div>
      </div>

      <div class="stage-list">

        <div class="stage-row" id="stage-row-1">
          <div class="stage-icon" id="stage-icon-1" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 1 &mdash; Researching topic and location</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-1">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-1"></span>
            </div>
            <div class="stage-summary" id="stage-summary-1"></div>
            <div class="stage-error" id="stage-error-1"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-1"></div>
        </div>

        <div class="stage-row" id="stage-row-2">
          <div class="stage-icon" id="stage-icon-2" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 2 &mdash; Selecting keywords and entities</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-2">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-2"></span>
            </div>
            <div class="stage-summary" id="stage-summary-2"></div>
            <div class="stage-error" id="stage-error-2"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-2"></div>
        </div>

        <div class="stage-row" id="stage-row-3">
          <div class="stage-icon" id="stage-icon-3" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 3 &mdash; Analyzing your website</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-3">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-3"></span>
            </div>
            <div class="stage-summary" id="stage-summary-3"></div>
            <div class="stage-error" id="stage-error-3"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-3"></div>
        </div>

        <div class="stage-row" id="stage-row-4">
          <div class="stage-icon" id="stage-icon-4" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 4 &mdash; Analyzing competitors</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-4">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-4"></span>
            </div>
            <div class="stage-summary" id="stage-summary-4"></div>
            <div class="stage-error" id="stage-error-4"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-4"></div>
        </div>

        <div class="stage-row" id="stage-row-5">
          <div class="stage-icon" id="stage-icon-5" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 5 &mdash; Building content outline</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-5">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-5"></span>
            </div>
            <div class="stage-summary" id="stage-summary-5"></div>
            <div class="stage-error" id="stage-error-5"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-5"></div>
        </div>

        <div class="stage-row" id="stage-row-6">
          <div class="stage-icon" id="stage-icon-6" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 6 &mdash; Writing service page content</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-6">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-6"></span>
            </div>
            <div class="stage-summary" id="stage-summary-6"></div>
            <div class="stage-error" id="stage-error-6"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-6"></div>
        </div>

        <div class="stage-row" id="stage-row-7">
          <div class="stage-icon" id="stage-icon-7" data-state="waiting"></div>
          <div class="stage-info">
            <div class="stage-name">Stage 7 &mdash; Running quality check</div>
            <div class="stage-meta">
              <span class="stage-status-lbl" id="stage-status-7">Waiting</span>
              <span class="stage-time-lbl" id="stage-time-7"></span>
            </div>
            <div class="stage-summary" id="stage-summary-7"></div>
            <div class="stage-error" id="stage-error-7"></div>
          </div>
          <div class="stage-retry-wrap" id="stage-retry-7"></div>
        </div>

      </div><!-- .stage-list -->
    </div><!-- .progress-panel -->
  </div>
</section>

<!-- ── OUTPUT SECTION ───────────────────────────────────────────── -->
<section class="output-section" id="output-section" style="display:none">
  <div class="container">

    <!-- Action Buttons -->
    <div class="action-buttons-row">
      <button class="action-btn action-btn-primary" id="btn-copy-html">Copy HTML</button>
      <button class="action-btn action-btn-outline" id="btn-export-html">Export .html File</button>
      <button class="action-btn action-btn-outline" id="btn-copy-text">Copy as Plain Text</button>
      <button class="action-btn action-btn-outline" id="btn-download-txt">Download .txt File</button>
      <div class="regen-dropdown-wrap" id="regen-dropdown-wrap">
        <button class="action-btn action-btn-surface" id="btn-regen-section">Regenerate Section &#9660;</button>
        <div class="regen-dropdown" id="regen-dropdown"></div>
      </div>
      <button class="action-btn action-btn-ghost" id="btn-start-over">Start Over</button>
    </div>

    <!-- Tabs -->
    <div class="output-tabs" id="output-tabs">
      <button class="tab-btn active" data-tab="final">Final Content</button>
      <button class="tab-btn" data-tab="raw">Raw HTML</button>
      <button class="tab-btn" data-tab="outline">Content Outline</button>
      <button class="tab-btn" data-tab="qa">QA Report</button>
      <button class="tab-btn" data-tab="blueprint">Business Blueprint</button>
      <button class="tab-btn" data-tab="plaintext">Plain Text View</button>
    </div>

    <!-- Tab: Final Content -->
    <div class="tab-panel" id="tab-final">
      <div class="content-display-card" id="final-content-display"></div>
    </div>

    <!-- Tab: Raw HTML -->
    <div class="tab-panel" id="tab-raw" style="display:none">
      <pre class="raw-html-block" id="raw-html-display"></pre>
    </div>

    <!-- Tab: Content Outline -->
    <div class="tab-panel" id="tab-outline" style="display:none">
      <div class="content-display-card" id="outline-display"></div>
    </div>

    <!-- Tab: QA Report -->
    <div class="tab-panel" id="tab-qa" style="display:none">
      <div class="qa-grid" id="qa-display"></div>
    </div>

    <!-- Tab: Business Blueprint -->
    <div class="tab-panel" id="tab-blueprint" style="display:none">
      <div class="content-display-card" id="blueprint-display"></div>
    </div>

    <!-- Tab: Plain Text View -->
    <div class="tab-panel" id="tab-plaintext" style="display:none">
      <div class="plaintext-info-bar">
        <span class="plaintext-word-count" id="plaintext-word-count"></span>
        <div class="plaintext-mini-actions">
          <button class="action-btn action-btn-sm" id="btn-plaintext-copy">Copy Text</button>
          <button class="action-btn action-btn-sm" id="btn-plaintext-download">Download .txt</button>
        </div>
      </div>
      <textarea class="plaintext-area" id="plaintext-display" readonly></textarea>
    </div>

  </div>
</section>

<!-- ── FOOTER ──────────────────────────────────────────────────── -->
<footer class="site-footer">
  <div class="container footer-inner">
    <span class="footer-brand">GrowMinion Writing Forge</span>
    <span class="footer-tagline">Built for SEO agencies and digital marketers</span>
  </div>
</footer>

<!-- Toast container -->
<div class="toast-container" id="toast-container"></div>

<script src="assets/app.js"></script>
</body>
</html>
