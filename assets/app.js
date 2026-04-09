/**
 * GrowMinion Writing Forge — Frontend App
 * 7-stage sequential pipeline. Vanilla JS, no dependencies.
 */

(function () {
  'use strict';

  // ── State ─────────────────────────────────────────────────────────────────
  let formData = {};
  let stageResults = {};
  let pipelineRunning = false;
  let currentStage = 0;

  const STAGE_TIMES = ['', '~15s', '~10s', '~30s', '~45s', '~20s', '~60s', '~15s'];

  // ── DOM helpers ───────────────────────────────────────────────────────────
  const $ = id => document.getElementById(id);
  const get = id => ($(''+id)?.value?.trim() ?? '');

  // ── Init ──────────────────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', function () {
    setupForm();
    setupActionButtons();
    setupTabs();
    setupAddCompetitor();
  });

  // ── Form setup ────────────────────────────────────────────────────────────
  function setupForm() {
    const form = $('forge-form');
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (pipelineRunning) return;
      startPipeline();
    });
  }

  function setupAddCompetitor() {
    const btn = $('add-competitor-btn');
    if (!btn) return;
    let count = 3;
    btn.addEventListener('click', function () {
      if (count >= 6) {
        showToast('Maximum 6 competitor URLs allowed.', 'warning');
        return;
      }
      count++;
      const container = $('competitor-fields');
      const div = document.createElement('div');
      div.className = 'form-group competitor-field';
      div.innerHTML = `<label>Competitor URL ${count}</label>
        <input type="url" class="competitor-url-input" placeholder="https://competitor${count}.com">`;
      container.appendChild(div);
      if (count >= 6) btn.style.display = 'none';
    });
  }

  // ── Collect form data ─────────────────────────────────────────────────────
  function collectFormData() {
    const competitorUrls = [];
    document.querySelectorAll('.competitor-url-input').forEach(function (inp) {
      const v = inp.value.trim();
      if (v) competitorUrls.push(v);
    });

    return {
      business_name:      get('business_name'),
      business_url:       get('business_url'),
      location:           get('location'),
      years_in_business:  get('years_in_business'),
      licenses:           get('licenses'),
      trust_signals:      get('trust_signals'),
      topic:              get('topic'),
      primary_keyword:    get('primary_keyword'),
      secondary_keywords: get('secondary_keywords'),
      entities:           get('entities'),
      page_title_intent:  get('page_title_intent'),
      word_count:         get('word_count'),
      usp:                get('usp'),
      icp:                get('icp'),
      pain_points:        get('pain_points'),
      cta_goal:           get('cta_goal'),
      competitor_urls:    competitorUrls,
      existing_content:   get('existing_content'),
      specific_sections:  get('specific_sections'),
    };
  }

  // ── Validate form ─────────────────────────────────────────────────────────
  function validateForm(data) {
    const required = [
      { key: 'business_name',   id: 'business_name',   label: 'Business Name' },
      { key: 'business_url',    id: 'business_url',    label: 'Business Website URL' },
      { key: 'location',        id: 'location',        label: 'Location / Service Area' },
      { key: 'topic',           id: 'topic',           label: 'Service Topic Name' },
      { key: 'primary_keyword', id: 'primary_keyword', label: 'Primary Keyword' },
    ];

    let firstError = null;
    let valid = true;

    // Clear all existing errors
    required.forEach(function (f) {
      const errEl = $('err-' + f.id);
      if (errEl) errEl.textContent = '';
    });

    required.forEach(function (f) {
      const errEl = $('err-' + f.id);
      if (!data[f.key]) {
        if (errEl) errEl.textContent = f.label + ' is required.';
        if (!firstError) firstError = $(f.id);
        valid = false;
      }
    });

    if (!valid && firstError) {
      firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
      firstError.focus();
    }

    return valid;
  }

  // ── Pipeline ──────────────────────────────────────────────────────────────
  async function startPipeline() {
    formData = collectFormData();
    if (!validateForm(formData)) return;

    stageResults = {};
    pipelineRunning = true;
    currentStage = 0;

    // Fade out form, show progress
    fadeOutEl($('form-card'));
    setTimeout(function () {
      $('form-section').style.display = 'none';
      showEl($('progress-section'));
      $('output-section').style.display = 'none';
    }, 400);

    // Reset all stage rows
    for (let i = 1; i <= 7; i++) {
      setStageState(i, 'waiting', '', '');
    }
    setProgress(0);

    try {
      for (let stage = 1; stage <= 7; stage++) {
        currentStage = stage;
        await runStage(stage);
      }
      // All done — show output
      showOutputPanel();
    } catch (err) {
      // Error already displayed in stage row
      showToast('Pipeline stopped at Stage ' + currentStage + '. You can retry that stage.', 'error');
    } finally {
      pipelineRunning = false;
    }
  }

  async function runStage(stage) {
    setStageState(stage, 'running', '', '');
    $('stage-time-' + stage).textContent = STAGE_TIMES[stage];
    setProgress(Math.round((stage - 1) * 14));

    const payload = buildStagePayload(stage);

    try {
      const result = await callApi(stage, payload);
      stageResults[stage] = result;

      const summary = getResultSummary(stage, result);
      setStageState(stage, 'complete', summary, '');
      setProgress(Math.round(stage * 14));
      $('stage-time-' + stage).textContent = '';
    } catch (err) {
      setStageState(stage, 'error', '', err.message);
      $('stage-time-' + stage).textContent = '';
      addRetryButton(stage);
      throw err;
    }
  }

  function buildStagePayload(stage) {
    switch (stage) {
      case 1:
        return {
          topic:           formData.topic,
          location:        formData.location,
          primary_keyword: formData.primary_keyword,
        };
      case 2:
        return {
          topic:               formData.topic,
          primary_keyword:     formData.primary_keyword,
          secondary_keywords:  formData.secondary_keywords,
          entities:            formData.entities,
          stage1:              stageResults[1] || {},
        };
      case 3:
        return {
          business_url: formData.business_url,
          topic:        formData.topic,
        };
      case 4:
        return {
          topic:            formData.topic,
          location:         formData.location,
          primary_keyword:  formData.primary_keyword,
          competitor_urls:  formData.competitor_urls,
          stage1:           stageResults[1] || {},
        };
      case 5:
        return Object.assign({}, formData, {
          stage1: stageResults[1] || {},
          stage2: stageResults[2] || {},
          stage3: stageResults[3] || {},
          stage4: stageResults[4] || {},
        });
      case 6:
        return Object.assign({}, formData, {
          stage1: stageResults[1] || {},
          stage2: stageResults[2] || {},
          stage3: stageResults[3] || {},
          stage4: stageResults[4] || {},
          stage5: stageResults[5] || {},
        });
      case 7:
        return {
          html_content:    (stageResults[6] || {}).html || '',
          primary_keyword: formData.primary_keyword,
          stage5:          stageResults[5] || {},
        };
      default:
        return {};
    }
  }

  function getResultSummary(stage, result) {
    try {
      switch (stage) {
        case 1: {
          const pp = result.pain_points;
          return pp && pp.length ? pp[0].substring(0, 80) + '…' : 'Research complete';
        }
        case 2: {
          const kw = result.selected_primary;
          return kw ? 'Primary: ' + kw.substring(0, 60) : 'Keywords selected';
        }
        case 3: {
          const s = result.services;
          return s && s.length ? s.slice(0, 2).join(', ') : 'Analysis complete';
        }
        case 4: {
          const c = result.competitors;
          return c ? c.length + ' competitor(s) analyzed' : 'Analysis complete';
        }
        case 5: {
          const o = result.outline;
          return o ? o.length + ' sections outlined' : 'Outline complete';
        }
        case 6: {
          return result.html ? 'Content written (' + countWords(result.html) + ' approx words)' : 'Content written';
        }
        case 7: {
          return result.quality_score ? 'Score: ' + result.quality_score + '/100 · ' + (result.word_count || '?') + ' words' : 'QA complete';
        }
        default: return 'Complete';
      }
    } catch (e) {
      return 'Complete';
    }
  }

  function countWords(html) {
    const text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    return text.split(' ').filter(Boolean).length;
  }

  // ── API call ──────────────────────────────────────────────────────────────
  async function callApi(stage, data) {
    let res;
    try {
      res = await fetchWithTimeout('api.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ stage: stage, data: data }),
      }, 90000);
    } catch (fetchErr) {
      if (fetchErr.name === 'AbortError') {
        throw new Error('This stage is taking too long. Try again or check your API key.');
      }
      throw new Error('Connection issue. Please check your internet and try again.');
    }

    let json;
    try {
      json = await res.json();
    } catch (e) {
      throw new Error('Invalid response from server. Please try again.');
    }

    if (res.status === 429) {
      throw new Error('AI API limit reached. Please wait a moment and try again.');
    }

    if (!json.success || json.error) {
      throw new Error(json.message || 'Stage ' + stage + ' failed. Please try again.');
    }

    return json.result || {};
  }

  function fetchWithTimeout(url, options, timeout) {
    const controller = new AbortController();
    const id = setTimeout(function () { controller.abort(); }, timeout);
    return fetch(url, Object.assign({}, options, { signal: controller.signal }))
      .finally(function () { clearTimeout(id); });
  }

  // ── Stage UI ──────────────────────────────────────────────────────────────
  function setStageState(stage, state, summary, errorMsg) {
    const row    = $('stage-row-' + stage);
    const icon   = $('stage-icon-' + stage);
    const status = $('stage-status-' + stage);
    const sum    = $('stage-summary-' + stage);
    const err    = $('stage-error-' + stage);

    if (!row) return;

    row.dataset.state  = state;
    icon.dataset.state = state;

    const labels = { waiting: 'Waiting', running: 'Running...', complete: 'Complete', error: 'Error' };
    status.textContent  = labels[state] || state;
    status.className    = 'stage-status-lbl ' + state;

    if (summary) {
      sum.textContent = summary;
    }

    if (errorMsg) {
      err.textContent = errorMsg;
    } else {
      err.textContent = '';
    }
  }

  function addRetryButton(stage) {
    const wrap = $('stage-retry-' + stage);
    if (!wrap) return;
    wrap.innerHTML = '';
    const btn = document.createElement('button');
    btn.className = 'retry-btn';
    btn.textContent = 'Retry';
    btn.addEventListener('click', async function () {
      wrap.innerHTML = '';
      $('stage-error-' + stage).textContent = '';
      try {
        await runStage(stage);
        // Re-run subsequent stages
        for (let s = stage + 1; s <= 7; s++) {
          currentStage = s;
          await runStage(s);
        }
        showOutputPanel();
      } catch (e) {
        // Already handled in runStage
      }
    });
    wrap.appendChild(btn);
  }

  function setProgress(pct) {
    const bar = $('progress-bar-inner');
    if (bar) bar.style.width = Math.min(100, pct) + '%';
  }

  // ── Output panel ──────────────────────────────────────────────────────────
  function showOutputPanel() {
    setProgress(100);
    showEl($('output-section'));
    $('output-section').scrollIntoView({ behavior: 'smooth', block: 'start' });

    populateFinalContent();
    populateRawHTML();
    populateOutline();
    populateQAReport();
    populateBlueprint();
    populatePlainText();
    populateRegenDropdown();

    showToast('All 7 stages complete. Your content is ready.', 'success');
  }

  function populateFinalContent() {
    const html = (stageResults[6] || {}).html || '';
    const el = $('final-content-display');
    if (el) el.innerHTML = html;
  }

  function populateRawHTML() {
    const html = (stageResults[6] || {}).html || '';
    const el = $('raw-html-display');
    if (el) el.textContent = html;
  }

  function populateOutline() {
    const outline = (stageResults[5] || {}).outline || [];
    const el = $('outline-display');
    if (!el) return;
    if (!outline.length) { el.innerHTML = '<p>No outline data available.</p>'; return; }

    let html = '<h2>Content Outline</h2>';
    outline.forEach(function (sec) {
      const level = (sec.level || 'H2').toLowerCase();
      html += '<' + level + '>' + escHtml(sec.heading || '') + '</' + level + '>';
      if (sec.brief) html += '<p><em>' + escHtml(sec.brief) + '</em></p>';
      if (sec.word_count) html += '<p><strong>Target words:</strong> ' + sec.word_count + '</p>';
      if (sec.keywords && sec.keywords.length) {
        html += '<p><strong>Keywords:</strong> ' + escHtml(sec.keywords.join(', ')) + '</p>';
      }
      if (sec.tone_note) html += '<p><strong>Tone:</strong> ' + escHtml(sec.tone_note) + '</p>';
    });
    el.innerHTML = html;
  }

  function populateQAReport() {
    const qa = stageResults[7] || {};
    const el = $('qa-display');
    if (!el) return;
    if (!Object.keys(qa).length) { el.innerHTML = '<p style="color:var(--text-secondary)">No QA data available.</p>'; return; }

    const kwCount = qa.keyword_count || 0;
    const kwClass = kwCount > 4 ? 'bad' : kwCount >= 1 ? 'good' : 'warn';

    const score = qa.quality_score || 0;
    const scoreClass = score >= 80 ? 'good' : score >= 60 ? 'warn' : 'bad';
    const scoreBarW = score + '%';

    const banned = qa.banned_words_found || [];
    const missing = qa.missing_sections || [];
    const eeat = qa.eeat_signals || [];
    const notes = qa.improvement_notes || [];

    el.innerHTML =
      card('Quality Score', '<span class="qa-card-value ' + scoreClass + '">' + score + ' / 100</span>' +
        '<div class="score-bar-track"><div class="score-bar-fill" style="width:' + scoreBarW + '"></div></div>', '') +
      card('Word Count', '<span class="qa-card-value">' + (qa.word_count || 0).toLocaleString() + '</span>', '') +
      card('Keyword Count', '<span class="qa-card-value ' + kwClass + '">' + kwCount + '</span>', '') +
      card('Reading Level', '<span class="qa-card-value">' + escHtml(qa.readability_grade || '—') + '</span>', '') +
      card('Soft CTA', '<span class="qa-card-value ' + (qa.soft_cta_present ? 'good' : 'bad') + '">' + (qa.soft_cta_present ? 'Yes' : 'No') + '</span>', '') +
      card('Strong CTA', '<span class="qa-card-value ' + (qa.strong_cta_present ? 'good' : 'bad') + '">' + (qa.strong_cta_present ? 'Yes' : 'No') + '</span>', '') +
      card('FAQ Present', '<span class="qa-card-value ' + (qa.faq_present ? 'good' : 'bad') + '">' + (qa.faq_present ? 'Yes' : 'No') + '</span>', '') +
      card('Banned Words', banned.length
        ? '<ul class="qa-list">' + banned.map(function (w) { return '<li>' + escHtml(w) + '</li>'; }).join('') + '</ul>'
        : '<span class="qa-card-value good">None found</span>', '') +
      card('Missing Sections', missing.length
        ? '<ul class="qa-list">' + missing.map(function (s) { return '<li>' + escHtml(s) + '</li>'; }).join('') + '</ul>'
        : '<span class="qa-card-value good">None</span>', '') +
      card('EEAT Signals', eeat.length
        ? '<ul class="qa-list">' + eeat.map(function (s) { return '<li>' + escHtml(s) + '</li>'; }).join('') + '</ul>'
        : '<span class="qa-card-value warn">Not detected</span>', '') +
      card('Improvement Notes', notes.length
        ? '<ul class="qa-list">' + notes.map(function (n) { return '<li>' + escHtml(n) + '</li>'; }).join('') + '</ul>'
        : '<span class="qa-card-value">—</span>', 'full-width');

    function card(label, valueHtml, extraClass) {
      return '<div class="qa-card ' + extraClass + '"><div class="qa-card-label">' + label + '</div>' + valueHtml + '</div>';
    }
  }

  function populateBlueprint() {
    const bp = stageResults[3] || {};
    const el = $('blueprint-display');
    if (!el) return;
    if (!Object.keys(bp).length) { el.innerHTML = '<p>No blueprint data available.</p>'; return; }

    let html = '<h2>Business Blueprint</h2>';
    if (bp.blueprint_summary) html += '<p>' + escHtml(bp.blueprint_summary) + '</p>';
    if (bp.tone) html += '<p><strong>Tone of voice:</strong> ' + escHtml(bp.tone) + '</p>';
    if (bp.cta_style) html += '<p><strong>CTA style:</strong> ' + escHtml(bp.cta_style) + '</p>';

    if (bp.services && bp.services.length) {
      html += '<h3>Services Found</h3><ul>' + bp.services.map(function (s) { return '<li>' + escHtml(s) + '</li>'; }).join('') + '</ul>';
    }
    if (bp.gaps && bp.gaps.length) {
      html += '<h3>Content Gaps</h3><ul>' + bp.gaps.map(function (g) { return '<li>' + escHtml(g) + '</li>'; }).join('') + '</ul>';
    }
    if (bp.usp_found && bp.usp_found.length) {
      html += '<h3>USPs Found</h3><ul>' + bp.usp_found.map(function (u) { return '<li>' + escHtml(u) + '</li>'; }).join('') + '</ul>';
    }
    if (bp.trust_signals && bp.trust_signals.length) {
      html += '<h3>Trust Signals</h3><ul>' + bp.trust_signals.map(function (t) { return '<li>' + escHtml(t) + '</li>'; }).join('') + '</ul>';
    }
    if (bp.serving_areas && bp.serving_areas.length) {
      html += '<h3>Serving Areas</h3><ul>' + bp.serving_areas.map(function (a) { return '<li>' + escHtml(a) + '</li>'; }).join('') + '</ul>';
    }
    el.innerHTML = html;
  }

  function populatePlainText() {
    const html = (stageResults[6] || {}).html || '';
    if (!html) return;
    const plain = convertHtmlToPlainText(html);
    const ta = $('plaintext-display');
    if (ta) ta.value = plain;
    const wc = $('plaintext-word-count');
    if (wc) {
      const words = plain.trim().split(/\s+/).filter(Boolean).length;
      wc.textContent = words.toLocaleString() + ' words';
    }
  }

  function populateRegenDropdown() {
    const outline = (stageResults[5] || {}).outline || [];
    const dropdown = $('regen-dropdown');
    if (!dropdown) return;
    dropdown.innerHTML = '';

    const h2sections = outline.filter(function (s) {
      return (s.level || 'H2').toUpperCase() === 'H2' && s.heading;
    });

    if (!h2sections.length) {
      $('regen-dropdown-wrap').style.display = 'none';
      return;
    }

    h2sections.forEach(function (sec) {
      const btn = document.createElement('button');
      btn.className = 'regen-dropdown-item';
      btn.textContent = sec.heading;
      btn.addEventListener('click', async function () {
        dropdown.classList.remove('open');
        await regenerateSection(sec.heading);
      });
      dropdown.appendChild(btn);
    });
  }

  // ── Regenerate section ────────────────────────────────────────────────────
  async function regenerateSection(heading) {
    showToast('Regenerating: ' + heading, 'info');

    const payload = Object.assign({}, formData, {
      stage1: stageResults[1] || {},
      stage2: stageResults[2] || {},
      stage3: stageResults[3] || {},
      stage4: stageResults[4] || {},
      stage5: stageResults[5] || {},
    });

    let res;
    try {
      const fetchRes = await fetchWithTimeout('api.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ stage: 6, section_only: true, section_heading: heading, data: payload }),
      }, 90000);
      res = await fetchRes.json();
    } catch (err) {
      showToast('Regeneration failed: ' + (err.message || 'Network error'), 'error');
      return;
    }

    if (!res.success || !res.result || !res.result.html) {
      showToast('Regeneration failed: ' + (res.message || 'Empty response'), 'error');
      return;
    }

    const newSectionHtml = res.result.html;
    const currentHtml = (stageResults[6] || {}).html || '';
    const updatedHtml = replaceSectionInHtml(currentHtml, heading, newSectionHtml);

    if (!stageResults[6]) stageResults[6] = {};
    stageResults[6].html = updatedHtml;

    populateFinalContent();
    populateRawHTML();
    populatePlainText();

    showToast('Section regenerated successfully.', 'success');
  }

  function replaceSectionInHtml(fullHtml, heading, newSectionHtml) {
    const parser = new DOMParser();
    const doc = parser.parseFromString('<div>' + fullHtml + '</div>', 'text/html');
    const sections = doc.querySelectorAll('section');

    let found = false;
    sections.forEach(function (sec) {
      const h = sec.querySelector('h2, h3');
      if (h && h.textContent.trim().toLowerCase() === heading.toLowerCase()) {
        const newDoc = parser.parseFromString('<div>' + newSectionHtml + '</div>', 'text/html');
        const newSec = newDoc.querySelector('section') || newDoc.querySelector('div > *');
        if (newSec) {
          sec.replaceWith(newSec.cloneNode(true));
          found = true;
        }
      }
    });

    if (!found) {
      // Append at end if not found
      return fullHtml + '\n' + newSectionHtml;
    }

    const result = doc.querySelector('body > div');
    return result ? result.innerHTML : fullHtml;
  }

  // ── Action buttons ────────────────────────────────────────────────────────
  function setupActionButtons() {
    // Copy HTML
    const btnCopyHtml = $('btn-copy-html');
    if (btnCopyHtml) {
      btnCopyHtml.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        copyToClipboard(html, btnCopyHtml, 'Copy HTML', 'Copied ✓');
      });
    }

    // Export HTML
    const btnExport = $('btn-export-html');
    if (btnExport) {
      btnExport.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        const slug = makeSlug(formData.business_name, formData.topic);
        downloadFile(buildExportHtml(html), slug + '-service-page.html', 'text/html');
        showToast('HTML file downloaded.', 'success');
      });
    }

    // Copy as Plain Text
    const btnCopyText = $('btn-copy-text');
    if (btnCopyText) {
      btnCopyText.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        const plain = convertHtmlToPlainText(html);
        copyToClipboard(plain, btnCopyText, 'Copy as Plain Text', 'Copied as Text ✓');
      });
    }

    // Download .txt
    const btnDlTxt = $('btn-download-txt');
    if (btnDlTxt) {
      btnDlTxt.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        const plain = convertHtmlToPlainText(html);
        const slug = makeSlug(formData.business_name, formData.topic);
        downloadFile(plain, slug + '-service-page.txt', 'text/plain;charset=utf-8');
        showToast('.txt file downloaded.', 'success');
      });
    }

    // Regenerate section dropdown toggle
    const btnRegen = $('btn-regen-section');
    const regenDropdown = $('regen-dropdown');
    if (btnRegen && regenDropdown) {
      btnRegen.addEventListener('click', function (e) {
        e.stopPropagation();
        regenDropdown.classList.toggle('open');
      });
      document.addEventListener('click', function () {
        regenDropdown.classList.remove('open');
      });
    }

    // Start Over
    const btnStartOver = $('btn-start-over');
    if (btnStartOver) {
      btnStartOver.addEventListener('click', function () {
        stageResults = {};
        formData = {};
        currentStage = 0;
        for (let i = 1; i <= 7; i++) {
          setStageState(i, 'waiting', '', '');
          const retryWrap = $('stage-retry-' + i);
          if (retryWrap) retryWrap.innerHTML = '';
        }
        $('output-section').style.display = 'none';
        $('progress-section').style.display = 'none';
        $('form-section').style.display = '';
        $('form-card').style.opacity = '1';
        $('form-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    // Plain text tab buttons
    const btnPtCopy = $('btn-plaintext-copy');
    if (btnPtCopy) {
      btnPtCopy.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        const plain = convertHtmlToPlainText(html);
        copyToClipboard(plain, btnPtCopy, 'Copy Text', 'Copied ✓');
      });
    }
    const btnPtDl = $('btn-plaintext-download');
    if (btnPtDl) {
      btnPtDl.addEventListener('click', function () {
        const html = (stageResults[6] || {}).html || '';
        const plain = convertHtmlToPlainText(html);
        const slug = makeSlug(formData.business_name, formData.topic);
        downloadFile(plain, slug + '-service-page.txt', 'text/plain;charset=utf-8');
        showToast('.txt file downloaded.', 'success');
      });
    }
  }

  // ── Tab switching ─────────────────────────────────────────────────────────
  function setupTabs() {
    const tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const tab = btn.dataset.tab;
        tabs.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');

        const panels = ['final', 'raw', 'outline', 'qa', 'blueprint', 'plaintext'];
        panels.forEach(function (p) {
          const el = $('tab-' + p);
          if (el) el.style.display = p === tab ? '' : 'none';
        });

        // Update plain text when switching to that tab
        if (tab === 'plaintext') populatePlainText();
      });
    });
  }

  // ── Plain text conversion ─────────────────────────────────────────────────
  function convertHtmlToPlainText(html) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');

    function processNode(node) {
      if (node.nodeType === 3) { // TEXT_NODE
        return node.textContent;
      }
      if (node.nodeType !== 1) return ''; // Not ELEMENT_NODE

      const tag = node.tagName.toLowerCase();

      function getInnerText() {
        let s = '';
        node.childNodes.forEach(function (c) { s += processNode(c); });
        return s;
      }

      switch (tag) {
        case 'h1': {
          const t = getInnerText().trim().toUpperCase();
          const line = '='.repeat(t.length);
          return '\n\n' + t + '\n' + line + '\n\n';
        }
        case 'h2': {
          const t = getInnerText().trim();
          const line = '-'.repeat(t.length);
          return '\n\n' + t + '\n' + line + '\n';
        }
        case 'h3': {
          const t = getInnerText().trim();
          return '\n\u25b8 ' + t + '\n';
        }
        case 'p': {
          return getInnerText().trim() + '\n\n';
        }
        case 'ul': {
          let s = '';
          Array.from(node.children).forEach(function (li) {
            if (li.tagName.toLowerCase() === 'li') {
              let liText = '';
              li.childNodes.forEach(function (c) { liText += processNode(c); });
              s += '\u2022 ' + liText.trim() + '\n';
            }
          });
          return s + '\n';
        }
        case 'ol': {
          let s = '';
          let idx = 1;
          Array.from(node.children).forEach(function (li) {
            if (li.tagName.toLowerCase() === 'li') {
              let liText = '';
              li.childNodes.forEach(function (c) { liText += processNode(c); });
              s += idx + '. ' + liText.trim() + '\n';
              idx++;
            }
          });
          return s + '\n';
        }
        case 'strong':
        case 'b': {
          return '*' + getInnerText().trim() + '*';
        }
        case 'br': return '\n';
        case 'section': {
          const cls = node.className || '';
          if (cls.includes('cta-block')) {
            const sep = '-'.repeat(40);
            return '\n' + sep + '\n' + getInnerText() + sep + '\n';
          }
          if (cls.includes('faq-section')) {
            const header = 'FREQUENTLY ASKED QUESTIONS';
            const uline = '='.repeat(header.length);
            return '\n\n' + header + '\n' + uline + '\n' + getInnerText();
          }
          return getInnerText();
        }
        case 'script':
        case 'style': return '';
        default: return getInnerText();
      }
    }

    let text = '';
    doc.body.childNodes.forEach(function (node) {
      text += processNode(node);
    });

    // Decode HTML entities
    text = text
      .replace(/&amp;/g, '&')
      .replace(/&nbsp;/g, ' ')
      .replace(/&lt;/g, '<')
      .replace(/&gt;/g, '>')
      .replace(/&quot;/g, '"')
      .replace(/&#39;/g, "'")
      .replace(/&mdash;/g, '—')
      .replace(/&ndash;/g, '–')
      .replace(/&hellip;/g, '...');

    // Clean up multiple blank lines
    text = text.replace(/\n{3,}/g, '\n\n');
    return text.trim();
  }

  // ── File helpers ──────────────────────────────────────────────────────────
  function buildExportHtml(bodyHtml) {
    const title = escHtml(formData.topic || 'Service Page');
    return '<!DOCTYPE html>\n<html lang="en">\n<head>\n<meta charset="UTF-8">\n' +
      '<meta name="viewport" content="width=device-width, initial-scale=1.0">\n' +
      '<title>' + title + '</title>\n<style>\n' +
      'body{font-family:system-ui,sans-serif;line-height:1.7;color:#1c1c1c;max-width:860px;margin:0 auto;padding:2rem}\n' +
      'h1{font-size:2.2rem;margin-bottom:.5rem}\n' +
      'h2{font-size:1.5rem;margin-top:2rem;margin-bottom:.75rem;border-top:1px solid #e2e0dc;padding-top:1.5rem}\n' +
      'h3{font-size:1.1rem;margin:1.25rem 0 .5rem}\n' +
      'p{margin-bottom:1rem}\nul,ol{margin:.5rem 0 1rem 1.5rem}\nli{margin-bottom:.4rem}\n' +
      '.cta-block{background:#f0f9f4;border-left:4px solid #1a4d35;padding:1.5rem 2rem;margin:2rem 0}\n' +
      '</style>\n</head>\n<body>\n' + bodyHtml + '\n</body>\n</html>';
  }

  function makeSlug(business, topic) {
    const b = (business || 'business').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const t = (topic || 'page').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    return (b + '-' + t).substring(0, 80);
  }

  function downloadFile(content, filename, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }

  // ── UI helpers ────────────────────────────────────────────────────────────
  function showEl(el) {
    if (!el) return;
    el.style.display = '';
    el.style.opacity = '0';
    requestAnimationFrame(function () {
      el.style.transition = 'opacity 0.4s ease';
      el.style.opacity = '1';
    });
  }

  function fadeOutEl(el) {
    if (!el) return;
    el.style.transition = 'opacity 0.4s ease';
    el.style.opacity = '0';
  }

  function showToast(msg, type) {
    type = type || 'info';
    const container = $('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    toast.textContent = msg;
    container.appendChild(toast);
    setTimeout(function () {
      toast.style.transition = 'opacity 0.3s ease';
      toast.style.opacity = '0';
      setTimeout(function () { toast.remove(); }, 300);
    }, 3500);
  }

  function copyToClipboard(text, btn, originalLabel, successLabel) {
    navigator.clipboard.writeText(text).then(function () {
      if (btn) {
        btn.textContent = successLabel;
        setTimeout(function () { btn.textContent = originalLabel; }, 2000);
      }
      showToast(successLabel, 'success');
    }).catch(function () {
      // Fallback
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.cssText = 'position:fixed;left:-9999px;top:0';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
      if (btn) {
        btn.textContent = successLabel;
        setTimeout(function () { btn.textContent = originalLabel; }, 2000);
      }
      showToast(successLabel, 'success');
    });
  }

  function escHtml(str) {
    return String(str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

})();
