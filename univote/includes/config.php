<?php
// ── Database ──────────────────────────────────────────────────────────────────
// Reads from environment variables (set in Vercel Dashboard or .env locally)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'evoting_db');

// ── Application ───────────────────────────────────────────────────────────────
// APP_URL is auto-detected on Vercel; falls back to env var or localhost
function detectAppUrl(): string {
    // Vercel sets these headers
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && !empty($_SERVER['HTTP_HOST'])) {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'];
        $host  = $_SERVER['HTTP_HOST'];
        return rtrim("{$proto}://{$host}", '/');
    }
    if (!empty($_SERVER['HTTP_HOST'])) {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return rtrim("{$proto}://{$_SERVER['HTTP_HOST']}", '/');
    }
    return getenv('APP_URL') ?: 'http://localhost';
}
define('APP_URL',     detectAppUrl());
define('APP_NAME',    getenv('APP_NAME')    ?: 'UniVote');
define('APP_TAGLINE', getenv('APP_TAGLINE') ?: 'Secure University Elections');

// ── Session ───────────────────────────────────────────────────────────────────
define('SESSION_TIMEOUT', 1800); // 30 minutes

// ── OTP ───────────────────────────────────────────────────────────────────────
define('OTP_EXPIRY_MINUTES', (int)(getenv('OTP_EXPIRY_MINUTES') ?: 10));

// ── Environment detection ─────────────────────────────────────────────────────
define('IS_VERCEL', !empty(getenv('VERCEL')) || !empty(getenv('VERCEL_ENV')));
define('IS_PROD',   IS_VERCEL || (getenv('APP_ENV') === 'production'));
