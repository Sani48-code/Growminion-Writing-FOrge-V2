<?php
/**
 * GrowMinion Writing Forge — Configuration
 * Upload this file to public_html and set your API key below.
 * NEVER expose this file publicly or commit it to version control.
 */

define('ANTHROPIC_API_KEY', 'your_key_here');
define('ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages');
define('ANTHROPIC_MODEL',   'claude-sonnet-4-6');
define('ANTHROPIC_VERSION', '2023-06-01');
define('MAX_TOKENS', 8192);

// Allowed origin for CORS (set to your domain in production)
define('ALLOWED_ORIGIN', '*');
