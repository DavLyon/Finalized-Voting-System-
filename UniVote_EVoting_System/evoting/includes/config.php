<?php
// ── Database ──────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'evoting_db');

// ── Application ───────────────────────────────────────────────
define('APP_NAME',    'UniVote');
define('APP_TAGLINE', 'Secure University Elections');
define('APP_URL',     'http://localhost/evoting');
define('APP_ROOT',    dirname(__DIR__));

// ── Session ───────────────────────────────────────────────────
define('SESSION_TIMEOUT', 1800); // 30 minutes

// ── OTP ───────────────────────────────────────────────────────
define('OTP_EXPIRY_MINUTES', 10);
