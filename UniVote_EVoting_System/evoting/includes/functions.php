<?php
require_once __DIR__ . '/db.php';

// ── Session ───────────────────────────────────────────────────
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,   // set true when using HTTPS
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
    // Timeout check
    if (isset($_SESSION['last_active']) &&
        (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_active'] = time();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect(APP_URL . '/index.php');
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', ['admin', 'committee'])) {
        redirect(APP_URL . '/dashboard.php');
    }
}

function requireRole(string $role): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== $role) {
        redirect(APP_URL . '/index.php');
    }
}

// ── CSRF ──────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function validateCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

// ── Redirect ──────────────────────────────────────────────────
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── Flash messages ────────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): void {
    $flash = getFlash();
    if (!$flash) return;
    $icons = ['success' => '✓', 'danger' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
    $icon  = $icons[$flash['type']] ?? 'ℹ';
    echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . '">'
       . '<span class="alert-icon">' . $icon . '</span>'
       . htmlspecialchars($flash['message'])
       . '</div>';
}

// ── Sanitize ──────────────────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

// ── OTP ───────────────────────────────────────────────────────
function generateOTP(int $userId): string {
    $db  = getDB();
    $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $exp = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
    // Invalidate previous OTPs
    $db->prepare('UPDATE otp_tokens SET is_used = 1 WHERE user_id = ?')
       ->execute([$userId]);
    $stmt = $db->prepare('INSERT INTO otp_tokens (user_id, otp_code, expires_at) VALUES (?,?,?)');
    $stmt->execute([$userId, $otp, $exp]);
    return $otp;
}

function verifyOTP(int $userId, string $otp): bool {
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT id FROM otp_tokens
         WHERE user_id=? AND otp_code=? AND is_used=0 AND expires_at > NOW()
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$userId, $otp]);
    $row = $stmt->fetch();
    if (!$row) return false;
    $db->prepare('UPDATE otp_tokens SET is_used=1 WHERE id=?')->execute([$row['id']]);
    return true;
}

// ── Audit Log ─────────────────────────────────────────────────
function logAudit(?int $userId, string $action, string $details = ''): void {
    try {
        $db   = getDB();
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $db->prepare(
            'INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?,?,?,?)'
        );
        $stmt->execute([$userId, $action, $details, $ip]);
    } catch (Throwable $e) { /* non-fatal */ }
}

// ── Elections ─────────────────────────────────────────────────
function getElections(string $status = ''): array {
    $db = getDB();
    if ($status) {
        $stmt = $db->prepare('SELECT * FROM elections WHERE status=? ORDER BY start_time DESC');
        $stmt->execute([$status]);
    } else {
        $stmt = $db->query('SELECT * FROM elections ORDER BY created_at DESC');
    }
    return $stmt->fetchAll();
}

function getElection(int $id): ?array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM elections WHERE id=?');
    $stmt->execute([$id]);
    $row  = $stmt->fetch();
    return $row ?: null;
}

function getPositions(int $electionId): array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM positions WHERE election_id=? ORDER BY display_order, id');
    $stmt->execute([$electionId]);
    return $stmt->fetchAll();
}

function getCandidates(int $positionId): array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM candidates WHERE position_id=? ORDER BY full_name');
    $stmt->execute([$positionId]);
    return $stmt->fetchAll();
}

function hasVoted(int $userId, int $electionId): bool {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM voter_registry WHERE user_id=? AND election_id=?');
    $stmt->execute([$userId, $electionId]);
    return (bool)$stmt->fetch();
}

function getVoterToken(int $userId, int $electionId): ?string {
    $db   = getDB();
    $stmt = $db->prepare('SELECT voter_token FROM voter_registry WHERE user_id=? AND election_id=?');
    $stmt->execute([$userId, $electionId]);
    $row  = $stmt->fetch();
    return $row ? $row['voter_token'] : null;
}

function getElectionResults(int $electionId): array {
    $db        = getDB();
    $positions = getPositions($electionId);
    $results   = [];
    foreach ($positions as $pos) {
        $stmt = $db->prepare(
            'SELECT c.id, c.full_name, c.department, COUNT(v.id) AS vote_count
             FROM candidates c
             LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = ?
             WHERE c.position_id = ?
             GROUP BY c.id
             ORDER BY vote_count DESC'
        );
        $stmt->execute([$electionId, $pos['id']]);
        $candidates = $stmt->fetchAll();
        $total      = array_sum(array_column($candidates, 'vote_count'));
        $results[]  = [
            'position'   => $pos,
            'candidates' => $candidates,
            'total_votes'=> $total,
        ];
    }
    return $results;
}

function getTotalVoters(int $electionId): int {
    $db   = getDB();
    $stmt = $db->prepare('SELECT COUNT(*) FROM voter_registry WHERE election_id=?');
    $stmt->execute([$electionId]);
    return (int)$stmt->fetchColumn();
}

// ── Status badge HTML ─────────────────────────────────────────
function statusBadge(string $status): string {
    $map = [
        'pending' => ['badge-warning', 'Pending'],
        'active'  => ['badge-success', 'Active'],
        'closed'  => ['badge-secondary', 'Closed'],
    ];
    [$cls, $label] = $map[$status] ?? ['badge-secondary', ucfirst($status)];
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

// ── Auto-update election status ───────────────────────────────
function syncElectionStatuses(): void {
    $db = getDB();
    $db->exec("UPDATE elections SET status='active'  WHERE status='pending' AND NOW() >= start_time AND NOW() < end_time");
    $db->exec("UPDATE elections SET status='closed'  WHERE status='active'  AND NOW() >= end_time");
}
