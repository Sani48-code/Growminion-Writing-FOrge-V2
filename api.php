<?php
/**
 * GrowMinion Writing Forge — API Handler
 * Receives POST requests from app.js, calls the Anthropic API,
 * and returns JSON with the generated HTML content.
 */

require_once __DIR__ . '/config.php';

// ── Headers ────────────────────────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

// ── Parse & sanitise input ─────────────────────────────────────────────────
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    json_error('Invalid JSON payload.');
}

$action = sanitize($data['action'] ?? 'generate');

if ($action === 'generate') {
    handle_generate($data);
} elseif ($action === 'regenerate_section') {
    handle_regenerate($data);
} else {
    json_error('Unknown action.');
}

// ── Action: full page generation ───────────────────────────────────────────
function handle_generate(array $data): void
{
    $fields = [
        'topic'            => sanitize($data['topic']            ?? ''),
        'url'              => sanitize($data['url']              ?? ''),
        'competitor_urls'  => sanitize($data['competitor_urls']  ?? ''),
        'location'         => sanitize($data['location']         ?? ''),
        'primary_keyword'  => sanitize($data['primary_keyword']  ?? ''),
        'secondary_keywords' => sanitize($data['secondary_keywords'] ?? ''),
        'usp'              => sanitize($data['usp']              ?? ''),
        'pain_points'      => sanitize($data['pain_points']      ?? ''),
        'cta_goal'         => sanitize($data['cta_goal']         ?? ''),
    ];

    if (empty($fields['topic']) || empty($fields['primary_keyword'])) {
        json_error('Service topic and primary keyword are required.');
    }

    $prompt = build_full_page_prompt($fields);
    $html   = call_anthropic($prompt);

    json_ok(['html' => $html]);
}

// ── Action: single-section regeneration ───────────────────────────────────
function handle_regenerate(array $data): void
{
    $section        = sanitize($data['section']         ?? '');
    $topic          = sanitize($data['topic']           ?? '');
    $primary_keyword = sanitize($data['primary_keyword'] ?? '');
    $location       = sanitize($data['location']        ?? '');
    $extra_context  = sanitize($data['extra_context']   ?? '');

    if (empty($section) || empty($topic)) {
        json_error('Section name and topic are required for regeneration.');
    }

    $prompt = build_section_prompt($section, $topic, $primary_keyword, $location, $extra_context);
    $html   = call_anthropic($prompt);

    json_ok(['html' => $html, 'section' => $section]);
}

// ── Prompt builders ────────────────────────────────────────────────────────
function build_full_page_prompt(array $f): string
{
    $competitor_note = $f['competitor_urls']
        ? "Competitor URLs (for positioning reference only): {$f['competitor_urls']}"
        : '';

    $location_note = $f['location']
        ? "Geographic focus: {$f['location']} — weave local signals naturally into the copy."
        : '';

    return <<<PROMPT
You are an elite SEO copywriter who specialises in high-converting service pages.
Your writing is clear, persuasive, and naturally rich with the target keyword.

━━━━━━━━━━━  PROJECT BRIEF  ━━━━━━━━━━━
Service / Topic       : {$f['topic']}
Website URL           : {$f['url']}
Primary Keyword       : {$f['primary_keyword']}
Secondary Keywords    : {$f['secondary_keywords']}
Unique Selling Points : {$f['usp']}
Customer Pain Points  : {$f['pain_points']}
CTA Goal              : {$f['cta_goal']}
{$competitor_note}
{$location_note}
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Generate a COMPLETE, conversion-optimised HTML service page.
Include EXACTLY these eight sections, in order:

1. hero          — H1 headline, persuasive subheadline, 2-sentence intro
2. overview      — What the service is & who it's for (2 paragraphs)
3. benefits      — 4–6 key benefits as <li> items with a bold lead-in per item
4. why-us        — 3–4 differentiators (why choose this company over rivals)
5. pain-points   — Empathise with 3 pain points, then pivot to the solution
6. process       — Numbered step-by-step breakdown of how you work (4–6 steps)
7. faq           — 4 FAQ pairs using <details>/<summary> elements
8. cta           — Strong closing CTA aligned to: {$f['cta_goal']}

FORMATTING RULES — follow precisely:
• Wrap every section like this:
  <section data-section="SECTION_NAME" class="gm-section">
    ...
  </section>
  Replace SECTION_NAME with: hero, overview, benefits, why-us, pain-points, process, faq, cta
• Hero section MUST contain an <h1>; all others use <h2>.
• Use semantic HTML only (<p>, <ul>, <li>, <ol>, <details>, <summary>).
• DO NOT include <html>, <head>, <body>, <style>, or <script> tags.
• DO NOT add any explanation or markdown — return ONLY the HTML sections.
• Naturally use the primary keyword at least once per major section.
• Tone: professional, confident, benefit-led, never salesy or spammy.
PROMPT;
}

function build_section_prompt(
    string $section,
    string $topic,
    string $keyword,
    string $location,
    string $extra
): string {
    $location_note = $location ? "Geographic focus: $location." : '';
    $extra_note    = $extra    ? "Additional context: $extra"   : '';

    $section_guides = [
        'hero'         => 'H1 headline, persuasive subheadline, 2-sentence intro',
        'overview'     => 'What the service is & who it\'s for (2 paragraphs)',
        'benefits'     => '4–6 key benefits as <li> items with a bold lead-in per item',
        'why-us'       => '3–4 differentiators explaining why to choose this company',
        'pain-points'  => 'Empathise with 3 pain points, then pivot to the solution',
        'process'      => 'Numbered step-by-step breakdown of how you work (4–6 steps)',
        'faq'          => '4 FAQ pairs using <details>/<summary> elements',
        'cta'          => 'Strong closing call-to-action section',
    ];

    $guide = $section_guides[$section] ?? "Content for the '{$section}' section";

    return <<<PROMPT
You are an elite SEO copywriter. Rewrite ONLY the "{$section}" section for a service page.

Service Topic    : {$topic}
Primary Keyword  : {$keyword}
{$location_note}
{$extra_note}

Section guide    : {$guide}

FORMATTING RULES:
• Return a SINGLE <section data-section="{$section}" class="gm-section"> block.
• Hero section uses <h1>; all others use <h2>.
• Use semantic HTML only. No <html>/<body>/<style>/<script> tags.
• No explanation or markdown — return ONLY the HTML.
• Naturally use the primary keyword at least once.
PROMPT;
}

// ── Anthropic API call ─────────────────────────────────────────────────────
function call_anthropic(string $prompt): string
{
    if (ANTHROPIC_API_KEY === 'your_anthropic_api_key_here' || empty(ANTHROPIC_API_KEY)) {
        json_error('API key not configured. Open config.php and set ANTHROPIC_API_KEY.');
    }

    $payload = json_encode([
        'model'      => ANTHROPIC_MODEL,
        'max_tokens' => MAX_TOKENS,
        'messages'   => [
            ['role' => 'user', 'content' => $prompt],
        ],
    ]);

    $ch = curl_init(ANTHROPIC_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-api-key: ' . ANTHROPIC_API_KEY,
            'anthropic-version: ' . ANTHROPIC_VERSION,
        ],
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        json_error('cURL error: ' . $curl_error);
    }

    $parsed = json_decode($response, true);

    if ($http_code !== 200) {
        $msg = $parsed['error']['message'] ?? 'Anthropic API error (HTTP ' . $http_code . ').';
        json_error($msg, 502);
    }

    $text = $parsed['content'][0]['text'] ?? '';
    if (empty($text)) {
        json_error('Empty response from Anthropic API.');
    }

    return $text;
}

// ── Helpers ────────────────────────────────────────────────────────────────
function sanitize(mixed $value): string
{
    if (!is_string($value)) {
        $value = (string) $value;
    }
    return trim(strip_tags($value));
}

function json_ok(array $payload): never
{
    echo json_encode(array_merge(['success' => true], $payload), JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400): never
{
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
