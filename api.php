<?php
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/config.php';

// ── Security headers ───────────────────────────────────────────────────────
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

// ── Method check ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Content-Type check ─────────────────────────────────────────────────────
$content_type = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($content_type, 'application/json') === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Content-Type must be application/json.']);
    exit;
}

// ── Rate limiting (file-based, 15 calls per IP per hour) ──────────────────
$rate_file = sys_get_temp_dir() . '/gm_rate_' . md5($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$calls     = file_exists($rate_file) ? (int) file_get_contents($rate_file) : 0;
$file_time = file_exists($rate_file) ? filemtime($rate_file) : 0;
if (time() - $file_time > 3600) {
    $calls = 0;
}
if ($calls >= 15) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Rate limit reached. Please wait before making more requests.']);
    exit;
}
file_put_contents($rate_file, $calls + 1);

// ── Parse JSON body ────────────────────────────────────────────────────────
$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
    exit;
}

// ── Validate stage ─────────────────────────────────────────────────────────
$stage = isset($input['stage']) ? (int) $input['stage'] : 0;
if ($stage < 1 || $stage > 7) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid stage number. Must be 1–7.']);
    exit;
}

$data           = is_array($input['data'] ?? null) ? $input['data'] : [];
$section_only   = !empty($input['section_only']);
$section_heading = clean($input['section_heading'] ?? '');

// ── Route to stage handler ─────────────────────────────────────────────────
switch ($stage) {
    case 1: $result = stage_1($data); break;
    case 2: $result = stage_2($data); break;
    case 3: $result = stage_3($data); break;
    case 4: $result = stage_4($data); break;
    case 5: $result = stage_5($data); break;
    case 6:
        $result = ($section_only && $section_heading)
            ? stage_6_section($data, $section_heading)
            : stage_6($data);
        break;
    case 7: $result = stage_7($data); break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown stage.']);
        exit;
}

echo json_encode(['success' => true, 'stage' => $stage, 'result' => $result]);
exit;

// ══════════════════════════════════════════════════════════════════════════════
// STAGE HANDLERS
// ══════════════════════════════════════════════════════════════════════════════

function stage_1(array $data): array
{
    $topic           = clean($data['topic']           ?? '');
    $location        = clean($data['location']        ?? '');
    $primary_keyword = clean($data['primary_keyword'] ?? '');

    $loc = $location ?: 'the target service area';

    $prompt = <<<PROMPT
You are an expert SEO researcher and local market analyst.

Research what problems people in {$loc} face related to this service: {$topic}
Primary keyword focus: {$primary_keyword}

Identify and provide:
1. pain_points: Array of 4–6 specific problems people in {$loc} face when looking for this service. Be specific and locally relevant — mention real obstacles, not generic statements.
2. local_context: A paragraph describing what makes this market unique — geography, demographics, climate, regulations, competition level, or seasonal demand patterns.
3. search_intent: One sentence describing the primary intent when people search for this in {$loc} — are they ready to buy, comparing options, or researching?
4. common_questions: Array of 5–7 real questions people ask about {$topic} in this area.

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"pain_points":[],"local_context":"","search_intent":"","common_questions":[]}
PROMPT;

    return call_api($prompt);
}

function stage_2(array $data): array
{
    $topic               = clean($data['topic']               ?? '');
    $primary_keyword     = clean($data['primary_keyword']     ?? '');
    $secondary_keywords  = clean($data['secondary_keywords']  ?? '');
    $entities            = clean($data['entities']            ?? '');
    $stage1              = $data['stage1'] ?? [];

    $pain_points   = is_array($stage1['pain_points']   ?? null) ? implode('; ', array_slice($stage1['pain_points'], 0, 4)) : '';
    $local_context = clean($stage1['local_context']    ?? '');
    $search_intent = clean($stage1['search_intent']    ?? '');

    $prompt = <<<PROMPT
You are an expert SEO strategist and keyword analyst.

Analyze the data below and select the best keywords and semantic entities for an SEO service page.

Topic: {$topic}
Primary Keyword: {$primary_keyword}
User-provided secondary keywords: {$secondary_keywords}
User-provided entities/terms: {$entities}
Known pain points: {$pain_points}
Local context: {$local_context}
Search intent: {$search_intent}

Your task:
1. selected_primary: Confirm or refine the primary keyword for maximum ranking potential. Return it exactly.
2. secondary_keywords: Array of 5–8 objects, each with "keyword" and "intent" fields. Intent must be one of: informational, transactional, commercial, navigational.
3. entities: Array of 8–12 key entities — brand names, industry standards, certification bodies, product names, techniques, or organizations relevant to this topic and location.
4. lsi_terms: Array of 10–15 LSI terms that support topical authority for this content.

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"selected_primary":"","secondary_keywords":[{"keyword":"","intent":""}],"entities":[],"lsi_terms":[]}
PROMPT;

    return call_api($prompt);
}

function stage_3(array $data): array
{
    $business_url = clean($data['business_url'] ?? '');
    $topic        = clean($data['topic']        ?? '');

    $website_content = '';
    $fetch_note      = 'Website URL was not provided or could not be fetched.';

    if ($business_url && filter_var($business_url, FILTER_VALIDATE_URL)) {
        if (is_safe_url($business_url)) {
            $fetched = fetch_url($business_url);
            if ($fetched) {
                $website_content = $fetched;
                $fetch_note      = 'Content fetched successfully.';
            } else {
                $fetch_note = 'Could not retrieve website content — analysis based on URL context only.';
            }
        } else {
            $fetch_note = 'URL blocked by security policy — analysis based on URL and topic only.';
        }
    }

    $content_block = $website_content
        ? "WEBSITE CONTENT EXTRACTED (first 8000 chars):\n" . $website_content
        : "NOTE: {$fetch_note} Website URL: {$business_url}";

    $prompt = <<<PROMPT
You are an expert business analyst and SEO content auditor.

Analyze this business website and build a comprehensive Business Blueprint for their {$topic} service page.

Website URL: {$business_url}

{$content_block}

Extract and analyze:
1. services: Array of all services this business offers, as found in the content.
2. gaps: Services or topics related to "{$topic}" that they are NOT currently covering or promoting on this page.
3. usp_found: Their unique selling points as extracted from the actual page content. Do not invent — only what is present.
4. tone: One word or short phrase — e.g. "formal", "casual", "technical", "friendly", "authoritative".
5. serving_areas: Any geographic areas or cities mentioned anywhere on the page.
6. trust_signals: Certifications, years in business, testimonial quotes, awards, guarantees, license numbers, review scores found.
7. content_sections: Array of objects with "heading" and "type" fields describing each section found on the page.
8. cta_style: The language they use in calls to action — list button text and action phrases found.
9. blueprint_summary: 3–4 sentence summary of the business, their content strengths, and the key opportunity this service page should capture.

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"services":[],"gaps":[],"usp_found":[],"tone":"","serving_areas":[],"trust_signals":[],"content_sections":[],"cta_style":"","blueprint_summary":""}
PROMPT;

    return call_api($prompt);
}

function stage_4(array $data): array
{
    $topic           = clean($data['topic']           ?? '');
    $location        = clean($data['location']        ?? '');
    $primary_keyword = clean($data['primary_keyword'] ?? '');
    $competitor_urls = is_array($data['competitor_urls'] ?? null) ? $data['competitor_urls'] : [];

    $competitors_block = '';
    $fetched_count     = 0;

    foreach ($competitor_urls as $url) {
        $url = clean($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) continue;
        if (!is_safe_url($url)) continue;

        $content = fetch_url($url);
        $fetched_count++;
        $competitors_block .= "\n--- COMPETITOR {$fetched_count} ---\n";
        $competitors_block .= "URL: {$url}\n";
        $competitors_block .= "Content:\n" . ($content ?: '(Could not fetch content)') . "\n";
    }

    if (!$competitors_block) {
        $competitors_block = "No competitor URLs were provided or accessible. Provide a general competitive analysis based on the topic and location.";
    }

    $prompt = <<<PROMPT
You are an expert SEO competitive analyst.

Analyze these competitor websites for the service: {$topic}
Location focus: {$location}
Primary keyword: {$primary_keyword}

{$competitors_block}

For each competitor analyze:
- headings: Array of strings — every H1, H2, H3 found and what topic each covers
- strengths: What they do well in their content (specificity, depth, trust signals, keyword use)
- weaknesses: What is weak, thin, or missing from their content
- missing_topics: Important topics related to "{$topic}" that are completely absent from their content — these are ranking opportunities
- word_count: Estimated total word count of their page
- cta_language: The calls to action they use — button text and action phrases

If fewer than 2 competitors were provided, also analyze 1–2 common content patterns for top-ranking {$topic} pages in {$location} based on your knowledge.

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"competitors":[{"url":"","headings":[],"strengths":[],"weaknesses":[],"missing_topics":[],"word_count":0,"cta_language":""}]}
PROMPT;

    return call_api($prompt);
}

function stage_5(array $data): array
{
    $topic            = clean($data['topic']            ?? '');
    $location         = clean($data['location']         ?? '');
    $primary_keyword  = clean($data['primary_keyword']  ?? '');
    $usp              = clean($data['usp']              ?? '');
    $icp              = clean($data['icp']              ?? '');
    $pain_points      = clean($data['pain_points']      ?? '');
    $cta_goal         = clean($data['cta_goal']         ?? 'Get a Free Quote');
    $word_count       = clean($data['word_count']       ?? '2000 words');
    $specific_secs    = clean($data['specific_sections'] ?? '');

    $stage1 = $data['stage1'] ?? [];
    $stage2 = $data['stage2'] ?? [];
    $stage3 = $data['stage3'] ?? [];
    $stage4 = $data['stage4'] ?? [];

    $s1 = substr(json_encode($stage1), 0, 1500);
    $s2 = substr(json_encode($stage2), 0, 1500);
    $s3 = substr(json_encode($stage3), 0, 2000);
    $s4 = substr(json_encode($stage4), 0, 2000);

    $specific_note = $specific_secs ? "Required sections to include: {$specific_secs}" : '';

    $prompt = <<<PROMPT
You are an expert SEO content strategist and service page architect.

Build a comprehensive, section-by-section content outline for a high-ranking service page.

=== PROJECT DATA ===
Service Topic: {$topic}
Location: {$location}
Primary Keyword: {$primary_keyword}
USPs (use ONE only in final content): {$usp}
Ideal Customer (use ONE trait only): {$icp}
Pain Points (use ONE only): {$pain_points}
CTA Goal: {$cta_goal}
Target Word Count: {$word_count}
{$specific_note}

=== RESEARCH INPUTS ===
Stage 1 — Topic & Location Research: {$s1}
Stage 2 — Keyword Selection: {$s2}
Stage 3 — Business Blueprint: {$s3}
Stage 4 — Competitor Analysis: {$s4}

=== OUTLINE REQUIREMENTS ===
This is a SERVICE PAGE — not a blog post. Structure accordingly.
The outline must:
- Open with an H1 containing the primary keyword exactly
- Cover every topic competitors rank for that this business can legitimately claim
- Include sections for topics competitors are missing (content gap opportunities)
- Use the business tone identified in Stage 3
- Address the local pain points found in Stage 1
- Integrate selected keywords and entities from Stage 2
- Follow EEAT: Experience, Expertise, Authoritativeness, Trustworthiness
- Include a soft mid-body CTA section (trust-based, not salesy)
- Include a strong closing CTA section with primary keyword
- End with a FAQ section using 3–6 questions from Stage 1 common_questions

For EVERY section in the outline provide all six fields:
- heading: exact heading text to use
- level: H1, H2, or H3
- brief: 2–3 sentences describing exactly what to write in this section
- word_count: target word count for this section
- keywords: array of 2–4 keywords or entities to include
- tone_note: one sentence tone instruction

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"outline":[{"heading":"","level":"H2","brief":"","word_count":0,"keywords":[],"tone_note":""}]}
PROMPT;

    return call_api($prompt);
}

function stage_6(array $data): array
{
    $topic           = clean($data['topic']           ?? '');
    $location        = clean($data['location']        ?? '');
    $primary_keyword = clean($data['primary_keyword'] ?? '');
    $business_name   = clean($data['business_name']   ?? '');
    $usp             = clean($data['usp']             ?? '');
    $icp             = clean($data['icp']             ?? '');
    $pain_points     = clean($data['pain_points']     ?? '');
    $cta_goal        = clean($data['cta_goal']        ?? 'Get a Free Quote');
    $years           = clean($data['years_in_business'] ?? '');
    $licenses        = clean($data['licenses']        ?? '');
    $trust_signals   = clean($data['trust_signals']   ?? '');
    $word_count      = clean($data['word_count']      ?? '2000 words');
    $existing        = clean($data['existing_content'] ?? '');

    $stage3 = $data['stage3'] ?? [];
    $stage5 = $data['stage5'] ?? [];

    $tone              = clean($stage3['tone'] ?? 'professional');
    $blueprint_summary = clean($stage3['blueprint_summary'] ?? '');
    $bp_trust          = is_array($stage3['trust_signals'] ?? null) ? implode(', ', array_slice($stage3['trust_signals'], 0, 5)) : '';
    $outline_json      = substr(json_encode($stage5['outline'] ?? []), 0, 3000);

    $existing_block = $existing
        ? "=== EXISTING CONTENT TO IMPROVE ===\n" . substr($existing, 0, 2000) . "\n\n"
        : '';

    $banned = 'Top-notch, Trailblazer, Treasure trove, Unleash, Unlock, Unravel, Amplify, Captivate, Catalyst, Cohesive, Comprehensive, Delve, Dive, Embark, Embrace, Encompass, Enhance, Illuminate, Holistic, Groundbreaking, Game-changer, Deep dive, Transformative, Cutting-edge, State-of-the-art, Robust, Seamless, Streamline, Scalable, Dynamic, Innovative, Empower, Foster, Navigate, Landscape, Paradigm, Pinnacle, Plethora, Moreover, Furthermore, In conclusion, In essence, It is crucial, It is essential, Remember that, Moving forward, At the end of the day, Simply put, Actionable insights, Best practices, Data-driven, Customer-centric, Value proposition, Touchpoint, Stakeholders, Roadmap, Mission-critical, Thought leadership, Impactful, Vibrant, Thriving, Exciting, Invaluable, Unparalleled, Remarkable, Synergy, Leverage, Resonate, Evolve, Revolutionise, Reinforce, Tapestry, Realm, Fusion, Ever-evolving, Revolutionize, Disruptive, Next-generation, Future-proof, World-class, Best-in-class, End-to-end, Cutting-edge solutions, Digital transformation, Thought leader, Ecosystem, Agile, Bandwidth, Bleeding edge, Deep-dive, Circle back, Boil the ocean, Move the needle, Low-hanging fruit, Synergize';

    $prompt = <<<PROMPT
You are an expert SEO copywriter specializing in conversion-focused local service pages.

Write the complete service page content following the outline provided below.

=== PROJECT DATA ===
Business Name: {$business_name}
Service Topic: {$topic}
Location: {$location}
Primary Keyword: {$primary_keyword}
USPs (use ONE only in the entire content): {$usp}
Ideal Customer Profile (use ONE trait only): {$icp}
Customer Pain Points (use ONE only): {$pain_points}
CTA Goal: {$cta_goal}
Target Word Count: {$word_count}
Years in Business: {$years}
Licenses/Certifications: {$licenses}
Trust Signals: {$trust_signals}
Additional trust signals from site: {$bp_trust}
Business Tone: {$tone}
Business Summary: {$blueprint_summary}

{$existing_block}=== CONTENT OUTLINE ===
{$outline_json}

=== CONTENT WRITING RULES ===
- Service page style: direct, benefit-led, conversion-focused. NOT a blog post.
- Do not open with a storytelling sentence. Do not write "In this guide we will cover".
- Open with a direct strong statement that puts the reader in the right context immediately.
- Maintain the {$tone} tone throughout. Match the actual business voice.
- Target a 9th-grade reading level: clear, simple, professional.
- Primary keyword "{$primary_keyword}" used EXACTLY ONCE in each of: H1, first 100 words, one H2 heading, conclusion paragraph — nowhere else.
- From each input list (USPs, ICP, Pain Points, Entities): use only ONE item per list in the entire content. Do not repeat items from these lists.
- Paragraphs: 2–4 lines maximum. No walls of text.
- Use bullet points for any list of 3+ items. Never write long unbroken prose lists.
- Each H2 section opens with a 1–2 sentence summary line.
- H3 sections follow this structure: state the problem, then the solution, then the benefit.
- Soft CTA: placed naturally mid-body. Trust-based language, no pressure, no salesy tone. Not in the intro.
- Strong closing CTA: contains primary keyword once, starts with a direct action verb, includes a bullet summary of 4–6 items covering specialties, benefits, USP, and guarantee.
- FAQ section: 3–6 questions, maximum 70 words per answer. First sentence answers the question directly.

=== BANNED WORDS — NEVER USE ANY OF THESE ===
{$banned}

=== HTML OUTPUT RULES ===
Use ONLY these HTML tags: h1 h2 h3 p ul ol li strong
Use section tags with ONLY these classes: service-section, cta-block, faq-section
No inline styles. No other classes. No div wrappers inside sections. No script or style tags.

Return your response as valid JSON only with this exact structure:
{"html":"...complete HTML content here..."}
Use only these HTML tags: h1 h2 h3 p ul ol li strong and section tags with classes service-section cta-block or faq-section.
No inline styles. No markdown. No backtick fences. No explanation outside JSON.
PROMPT;

    return call_api($prompt, 8000);
}

function stage_6_section(array $data, string $heading): array
{
    $topic           = clean($data['topic']           ?? '');
    $location        = clean($data['location']        ?? '');
    $primary_keyword = clean($data['primary_keyword'] ?? '');
    $business_name   = clean($data['business_name']   ?? '');
    $stage3          = $data['stage3'] ?? [];
    $stage5          = $data['stage5'] ?? [];

    $tone = clean($stage3['tone'] ?? 'professional');

    // Find matching outline section
    $section_brief = '';
    foreach ($stage5['outline'] ?? [] as $sec) {
        if (isset($sec['heading']) && strtolower(trim($sec['heading'])) === strtolower($heading)) {
            $section_brief = json_encode($sec);
            break;
        }
    }

    $prompt = <<<PROMPT
You are an expert SEO copywriter. Rewrite ONLY the section with this exact heading: "{$heading}"

Service page context:
Business: {$business_name}
Topic: {$topic}
Location: {$location}
Primary Keyword: {$primary_keyword}
Tone: {$tone}
Section brief: {$section_brief}

Write the complete HTML for this section only.
Wrap in <section class="service-section">.
Use <h2> for the section heading. Use <h3> for subsections.
No inline styles. No other HTML tags except h2 h3 p ul ol li strong.

Return your response as valid JSON only with this exact structure:
{"html":"...section HTML here..."}
No markdown. No backtick fences. No explanation outside JSON.
PROMPT;

    return call_api($prompt);
}

function stage_7(array $data): array
{
    $html_content    = clean($data['html_content']    ?? '');
    $primary_keyword = clean($data['primary_keyword'] ?? '');
    $stage5          = $data['stage5'] ?? [];

    $outline_headings = [];
    foreach ($stage5['outline'] ?? [] as $sec) {
        if (!empty($sec['heading'])) {
            $outline_headings[] = $sec['heading'];
        }
    }
    $outline_list = implode(' | ', $outline_headings);

    $content_preview = substr($html_content, 0, 6000);

    $banned = 'Top-notch, Trailblazer, Treasure trove, Unleash, Unlock, Unravel, Amplify, Captivate, Catalyst, Cohesive, Comprehensive, Delve, Dive, Embark, Embrace, Encompass, Enhance, Illuminate, Holistic, Groundbreaking, Game-changer, Transformative, Cutting-edge, State-of-the-art, Robust, Seamless, Streamline, Scalable, Dynamic, Innovative, Empower, Foster, Navigate, Landscape, Paradigm, Pinnacle, Plethora, Moreover, Furthermore, In conclusion, In essence, It is crucial, It is essential, Remember that, Moving forward, At the end of the day, Simply put, Actionable insights, Best practices, Data-driven, Customer-centric, Value proposition, Synergy, Leverage, Resonate, Evolve, Revolutionize, Disruptive, Next-generation, World-class, Ecosystem, Agile, Low-hanging fruit, Synergize';

    $prompt = <<<PROMPT
You are an expert SEO content auditor. Run a thorough quality audit on this service page.

Primary keyword to check: "{$primary_keyword}"
Expected outline sections: {$outline_list}
Banned words to check for: {$banned}

=== CONTENT TO AUDIT ===
{$content_preview}

Run this audit and return all fields:

1. keyword_count: Exact number of times "{$primary_keyword}" appears (count carefully)
2. banned_words_found: Array of any banned words actually found in the content (empty array if none)
3. readability_grade: Estimated reading grade level as a string — e.g. "Grade 7", "Grade 9", "Grade 11"
4. missing_sections: Array of section headings from the outline that were skipped or absent
5. soft_cta_present: true if there is a trust-based mid-body CTA; false otherwise
6. strong_cta_present: true if there is a strong closing CTA with action verb and bullet list; false otherwise
7. faq_present: true if there is a FAQ section; false otherwise
8. eeat_signals: Array of specific EEAT signals found — list each one (e.g. "15 years in business mentioned", "license number included", "customer testimonial quoted")
9. word_count: Estimated total word count (strip tags, count words)
10. quality_score: Score out of 100 based on: SEO optimization (25pts), readability (20pts), conversion focus (25pts), EEAT signals (15pts), structure completeness (15pts)
11. improvement_notes: Array of exactly 3 specific, actionable improvement suggestions

Return your response as valid JSON only. No markdown formatting. No backtick code fences. No explanation text outside the JSON object.
{"keyword_count":0,"banned_words_found":[],"readability_grade":"","missing_sections":[],"soft_cta_present":true,"strong_cta_present":true,"faq_present":true,"eeat_signals":[],"word_count":0,"quality_score":0,"improvement_notes":[]}
PROMPT;

    return call_api($prompt);
}

// ══════════════════════════════════════════════════════════════════════════════
// HELPER FUNCTIONS
// ══════════════════════════════════════════════════════════════════════════════

/**
 * Sanitize a string input — strip tags, HTML-encode, trim.
 */
function clean(mixed $value): string
{
    if (!is_string($value)) {
        $value = is_array($value) ? json_encode($value) : (string) $value;
    }
    return trim(htmlspecialchars(strip_tags($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

/**
 * SSRF protection — resolve hostname and block private/reserved IPs.
 */
function is_safe_url(string $url): bool
{
    $parsed = parse_url($url);
    if (!$parsed || empty($parsed['host'])) return false;

    $host = strtolower($parsed['host']);

    // Block localhost names
    if (in_array($host, ['localhost', '::1', '[::1]', '0.0.0.0'], true)) return false;

    // Resolve hostname
    $ip = gethostbyname($host);

    // If gethostbyname returned the same string, it failed to resolve
    if ($ip === $host) {
        // Could be a valid IPv4 literal — validate it
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
    }

    // Block private and reserved ranges using PHP flags
    $safe = filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    );

    return $safe !== false;
}

/**
 * Fetch URL content with cURL, strip tags, return plain text (max 8000 chars).
 */
function fetch_url(string $url): string
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; GrowMinion/1.0; +https://growminion.com)');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml',
        'Accept-Language: en-US,en;q=0.9',
    ]);

    $html  = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error || !$html) return '';

    $text = strip_tags($html);
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);

    return substr($text, 0, 8000);
}

/**
 * Call the Anthropic API and return the raw text response.
 * Exits with JSON error if the call fails.
 */
function call_anthropic(string $prompt, int $tokens = 0): string
{
    if (ANTHROPIC_API_KEY === 'your_key_here' || ANTHROPIC_API_KEY === '') {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'API key not configured. Set ANTHROPIC_API_KEY in config.php.']);
        exit;
    }

    $max = $tokens > 0 ? $tokens : MAX_TOKENS;

    $payload = json_encode([
        'model'      => ANTHROPIC_MODEL,
        'max_tokens' => $max,
        'messages'   => [
            ['role' => 'user', 'content' => $prompt],
        ],
    ]);

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01',
    ]);

    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);

    if ($curl_err) {
        http_response_code(502);
        echo json_encode(['success' => false, 'message' => 'Connection error. Please check your internet and try again.']);
        exit;
    }

    $parsed = json_decode($response, true);

    if ($http_code === 429) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'AI API limit reached. Please wait a moment and try again.']);
        exit;
    }

    if ($http_code !== 200) {
        $msg = ($parsed['error']['message'] ?? null) ?: 'AI API error (HTTP ' . $http_code . '). Please try again.';
        http_response_code(502);
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    $text = $parsed['content'][0]['text'] ?? '';
    if (empty($text)) {
        http_response_code(502);
        echo json_encode(['success' => false, 'message' => 'Empty response from AI API. Please try again.']);
        exit;
    }

    return $text;
}

/**
 * Call API and parse the JSON response, with fallback regex extraction.
 */
function call_api(string $prompt, int $tokens = 0): array
{
    $raw = call_anthropic($prompt, $tokens);

    // Direct JSON parse
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return $decoded;
    }

    // Strip markdown code fences
    if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $raw, $m)) {
        $decoded = json_decode(trim($m[1]), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
    }

    // Extract first JSON object
    if (preg_match('/(\{[\s\S]*\})/s', $raw, $m)) {
        $decoded = json_decode($m[1], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
    }

    // Extract first JSON array
    if (preg_match('/(\[[\s\S]*\])/s', $raw, $m)) {
        $decoded = json_decode($m[1], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return ['items' => $decoded];
        }
    }

    // Return raw for debugging
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Could not parse AI response as JSON. Please try again.',
    ]);
    exit;
}
