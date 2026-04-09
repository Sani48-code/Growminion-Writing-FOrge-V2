/**
 * GrowMinion Writing Forge — Frontend App
 * Vanilla JS, no dependencies, no build step required.
 */

(function () {
  'use strict';

  // ── DOM refs ──────────────────────────────────────────────────────────────
  const form         = document.getElementById('forge-form');
  const generateBtn  = document.getElementById('generate-btn');
  const outputWrap   = document.getElementById('output-wrap');
  const emptyState   = document.getElementById('empty-state');
  const progressWrap = document.getElementById('progress-wrap');
  const progressBar  = document.getElementById('progress-bar');
  const progressLbl  = document.getElementById('progress-label');
  const errorBox     = document.getElementById('error-box');
  const copyAllBtn   = document.getElementById('copy-all-btn');
  const exportBtn    = document.getElementById('export-btn');
  const outputHeader = document.getElementById('output-header');

  // Stored form data for section regeneration
  let lastFormData = {};

  // Section display names
  const SECTION_NAMES = {
    'hero':         'Hero / Headline',
    'overview':     'Service Overview',
    'benefits':     'Key Benefits',
    'why-us':       'Why Choose Us',
    'pain-points':  'Pain Points & Solutions',
    'process':      'Our Process',
    'faq':          'FAQ',
    'cta':          'Call To Action',
  };

  // ── Form submit ───────────────────────────────────────────────────────────
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    await generateFullPage();
  });

  async function generateFullPage() {
    const data = collectFormData();
    if (!data) return;

    lastFormData = data;

    setLoading(true, 'Crafting your service page…');
    clearOutput();
    hideError();

    try {
      animateProgress();

      const response = await postToApi({ action: 'generate', ...data });

      stopProgress(100);

      renderOutput(response.html);
      showToast('Page generated successfully.', 'success');
    } catch (err) {
      stopProgress(0);
      showError(err.message || 'Something went wrong. Please try again.');
    } finally {
      setLoading(false);
    }
  }

  // ── Collect & validate form data ──────────────────────────────────────────
  function collectFormData() {
    const get = (id) => document.getElementById(id)?.value?.trim() ?? '';

    const topic   = get('topic');
    const keyword = get('primary_keyword');

    if (!topic) {
      showError('Please enter a Service Topic.');
      document.getElementById('topic').focus();
      return null;
    }
    if (!keyword) {
      showError('Please enter a Primary Keyword.');
      document.getElementById('primary_keyword').focus();
      return null;
    }

    return {
      topic,
      url:                get('url'),
      competitor_urls:    get('competitor_urls'),
      location:           get('location'),
      primary_keyword:    keyword,
      secondary_keywords: get('secondary_keywords'),
      usp:                get('usp'),
      pain_points:        get('pain_points'),
      cta_goal:           get('cta_goal'),
    };
  }

  // ── API call ──────────────────────────────────────────────────────────────
  async function postToApi(payload) {
    const res = await fetch('api.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(payload),
    });

    const json = await res.json();

    if (!json.success) {
      throw new Error(json.error || 'API error.');
    }

    return json;
  }

  // ── Render output ─────────────────────────────────────────────────────────
  function renderOutput(html) {
    clearOutput();

    // Parse the returned HTML into section blocks
    const parser = new DOMParser();
    const doc    = parser.parseFromString(`<div>${html}</div>`, 'text/html');
    const sections = doc.querySelectorAll('section[data-section]');

    if (sections.length === 0) {
      // Fallback: show raw output in one card
      appendSectionCard('output', 'Generated Content', html);
    } else {
      sections.forEach((sec, i) => {
        const key   = sec.getAttribute('data-section');
        const label = SECTION_NAMES[key] || key;
        appendSectionCard(key, label, sec.innerHTML, i);
      });
    }

    emptyState.hidden = true;
    outputHeader.hidden = false;
  }

  function appendSectionCard(key, label, innerHtml, index = 0) {
    const card = document.createElement('div');
    card.className = 'section-card';
    card.id = `card-${key}`;
    card.style.animationDelay = `${index * 60}ms`;

    card.innerHTML = `
      <div class="section-card-header" data-key="${key}">
        <span class="section-label">
          <span class="section-badge"></span>
          ${escHtml(label)}
        </span>
        <div class="section-card-actions">
          <button class="btn btn-outline regen-btn" data-key="${key}" title="Regenerate this section">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 4v6h6M23 20v-6h-6"/>
              <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4-4.64 4.36A9 9 0 0 1 3.51 15"/>
            </svg>
            Regenerate
          </button>
          <button class="btn btn-ghost copy-section-btn" data-key="${key}" title="Copy section HTML">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="9" y="9" width="13" height="13" rx="2"/>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
            </svg>
          </button>
          <button class="btn btn-ghost collapse-btn" data-key="${key}" title="Collapse">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <polyline points="18 15 12 9 6 15"/>
            </svg>
          </button>
        </div>
      </div>
      <div class="section-body" id="body-${key}">${innerHtml}</div>
    `;

    outputWrap.appendChild(card);

    // Collapse toggle
    card.querySelector('.section-card-header').addEventListener('click', function (e) {
      if (e.target.closest('button')) return; // let buttons handle themselves
      toggleCollapse(key);
    });
    card.querySelector('.collapse-btn').addEventListener('click', () => toggleCollapse(key));

    // Copy section
    card.querySelector('.copy-section-btn').addEventListener('click', () => {
      const body = document.getElementById(`body-${key}`);
      copyToClipboard(body.innerHTML.trim(), 'Section HTML copied.');
    });

    // Regenerate
    card.querySelector('.regen-btn').addEventListener('click', () => regenerateSection(key));
  }

  function toggleCollapse(key) {
    const body = document.getElementById(`body-${key}`);
    const card = document.getElementById(`card-${key}`);
    const btn  = card.querySelector('.collapse-btn svg');

    if (body.classList.contains('collapsed')) {
      body.style.maxHeight = body.scrollHeight + 'px';
      body.classList.remove('collapsed');
      btn.innerHTML = '<polyline points="18 15 12 9 6 15"/>';
    } else {
      body.style.maxHeight = body.scrollHeight + 'px';
      requestAnimationFrame(() => {
        body.classList.add('collapsed');
      });
      btn.innerHTML = '<polyline points="6 9 12 15 18 9"/>';
    }
  }

  // ── Section regeneration ──────────────────────────────────────────────────
  async function regenerateSection(key) {
    const card = document.getElementById(`card-${key}`);
    const body = document.getElementById(`body-${key}`);
    const btn  = card.querySelector('.regen-btn');

    if (!card || !body) return;

    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Rewriting…';
    card.classList.add('regenerating');

    try {
      const res = await postToApi({
        action:          'regenerate_section',
        section:         key,
        topic:           lastFormData.topic           || '',
        primary_keyword: lastFormData.primary_keyword || '',
        location:        lastFormData.location        || '',
        extra_context:   lastFormData.usp             || '',
      });

      // Parse the returned section HTML
      const parser = new DOMParser();
      const doc    = parser.parseFromString(`<div>${res.html}</div>`, 'text/html');
      const sec    = doc.querySelector('section[data-section]') || doc.querySelector('div > *');
      body.innerHTML = sec ? sec.innerHTML : res.html;

      // Pulse animation
      body.animate([
        { opacity: .4 },
        { opacity: 1 },
      ], { duration: 400, easing: 'ease' });

      showToast(`${SECTION_NAMES[key] || key} regenerated.`, 'success');
    } catch (err) {
      showToast(err.message || 'Regeneration failed.', 'error');
    } finally {
      btn.disabled = false;
      btn.innerHTML = origText;
      card.classList.remove('regenerating');
    }
  }

  // ── Copy all / Export ─────────────────────────────────────────────────────
  if (copyAllBtn) {
    copyAllBtn.addEventListener('click', () => {
      const cards  = outputWrap.querySelectorAll('.section-body');
      const pieces = [];
      cards.forEach(b => pieces.push(b.innerHTML.trim()));
      const combined = pieces.join('\n\n');
      copyToClipboard(combined, 'All sections copied to clipboard.');
    });
  }

  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      const cards  = outputWrap.querySelectorAll('.section-body');
      const pieces = [];
      cards.forEach(b => pieces.push(b.innerHTML.trim()));
      const html   = buildExportHtml(pieces.join('\n\n'));
      downloadFile(html, 'service-page.html', 'text/html');
      showToast('HTML file downloaded.', 'success');
    });
  }

  function buildExportHtml(bodyHtml) {
    const topic = lastFormData.topic || 'Service Page';
    return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>${escHtml(topic)}</title>
  <style>
    body { font-family: system-ui, sans-serif; line-height: 1.7; color: #1a1a2e; max-width: 860px; margin: 0 auto; padding: 2rem; }
    h1 { font-size: 2.2rem; margin-bottom: .5rem; }
    h2 { font-size: 1.5rem; margin-top: 2rem; margin-bottom: .75rem; color: #1e3a5f; }
    p  { margin-bottom: 1rem; }
    ul, ol { margin: .5rem 0 1rem 1.5rem; }
    li { margin-bottom: .4rem; }
    details { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: .25rem; margin-bottom: .75rem; }
    summary { padding: .75rem 1rem; cursor: pointer; font-weight: 600; }
    section { margin-bottom: 3rem; }
  </style>
</head>
<body>
${bodyHtml}
</body>
</html>`;
  }

  function downloadFile(content, filename, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
  }

  // ── Progress animation ────────────────────────────────────────────────────
  let progressTimer = null;

  function animateProgress() {
    progressWrap.classList.add('visible');
    let pct = 0;
    progressBar.style.width = '0%';

    progressTimer = setInterval(() => {
      // Simulate progress (real completion comes from the API response)
      const step = pct < 30 ? 4 : pct < 65 ? 2 : pct < 88 ? 0.5 : 0.1;
      pct = Math.min(pct + step, 90);
      progressBar.style.width = pct + '%';

      const messages = [
        [0,  'Analysing your brief…'],
        [20, 'Crafting hero section…'],
        [35, 'Writing service overview…'],
        [50, 'Building benefits & features…'],
        [65, 'Optimising for SEO…'],
        [78, 'Polishing CTA & FAQ…'],
        [88, 'Finalising content…'],
      ];
      for (let i = messages.length - 1; i >= 0; i--) {
        if (pct >= messages[i][0]) {
          progressLbl.textContent = messages[i][1];
          break;
        }
      }
    }, 200);
  }

  function stopProgress(finalPct) {
    clearInterval(progressTimer);
    progressBar.style.width = finalPct + '%';
    if (finalPct >= 100) {
      progressLbl.textContent = 'Done!';
      setTimeout(() => progressWrap.classList.remove('visible'), 800);
    } else {
      progressWrap.classList.remove('visible');
    }
  }

  // ── UI helpers ────────────────────────────────────────────────────────────
  function setLoading(on, label = 'Generating…') {
    generateBtn.disabled = on;
    generateBtn.innerHTML = on
      ? `<span class="spinner"></span> ${label}`
      : `<svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
           <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
         </svg> Generate Service Page`;
  }

  function clearOutput() {
    outputWrap.innerHTML = '';
    errorBox.classList.remove('visible');
  }

  function showError(msg) {
    errorBox.textContent = msg;
    errorBox.classList.add('visible');
    emptyState.hidden = false;
    outputHeader.hidden = true;
  }

  function hideError() {
    errorBox.classList.remove('visible');
  }

  function showToast(msg, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast     = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = msg;
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity .3s';
      setTimeout(() => toast.remove(), 300);
    }, 3200);
  }

  function copyToClipboard(text, successMsg = 'Copied!') {
    navigator.clipboard.writeText(text)
      .then(() => showToast(successMsg, 'success'))
      .catch(() => {
        // Fallback
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        showToast(successMsg, 'success');
      });
  }

  function escHtml(str) {
    return str.replace(/[&<>"']/g, c => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

})();
