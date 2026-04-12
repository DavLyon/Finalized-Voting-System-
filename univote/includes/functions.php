<?php
require_once __DIR__ . '/db.php';

// ── Session ───────────────────────────────────────────────────────────────────
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        $secure   = IS_PROD;   // true on Vercel (HTTPS only)
        $sameSite = IS_PROD ? 'None' : 'Strict'; // 'None' needed for Vercel cross-origin
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
        session_start();
    }
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['last_active'] = time();
}

function isLoggedIn(): bool { return isset($_SESSION['user_id']); }

function requireLogin(): void {
    if (!isLoggedIn()) redirect(APP_URL . '/index.php');
}

function requireAdmin(): void {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', ['admin','committee'])) {
        redirect(APP_URL . '/dashboard.php');
    }
}

// ── CSRF ──────────────────────────────────────────────────────────────────────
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
    $t = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}

// ── Redirect ──────────────────────────────────────────────────────────────────
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── Flash ─────────────────────────────────────────────────────────────────────
function setFlash(string $type, string $msg): void { $_SESSION['flash'] = ['type'=>$type,'message'=>$msg]; }
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function renderFlash(): void {
    $f = getFlash(); if (!$f) return;
    $icons = ['success'=>'✓','danger'=>'✕','warning'=>'⚠','info'=>'ℹ'];
    echo '<div class="alert alert-'.$f['type'].'">'
        .'<span class="alert-icon">'.($icons[$f['type']]??'ℹ').'</span>'
        .htmlspecialchars($f['message']).'</div>';
}

// ── Sanitise ──────────────────────────────────────────────────────────────────
function clean(string $v): string { return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8'); }

// ── OTP ───────────────────────────────────────────────────────────────────────
function generateOTP(int $userId): string {
    $db  = getDB();
    $otp = str_pad((string)random_int(0,999999), 6, '0', STR_PAD_LEFT);
    $exp = date('Y-m-d H:i:s', strtotime('+'.OTP_EXPIRY_MINUTES.' minutes'));
    $db->prepare('UPDATE otp_tokens SET is_used=1 WHERE user_id=?')->execute([$userId]);
    $db->prepare('INSERT INTO otp_tokens (user_id,otp_code,expires_at) VALUES (?,?,?)')->execute([$userId,$otp,$exp]);
    return $otp;
}
function verifyOTP(int $userId, string $otp): bool {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM otp_tokens WHERE user_id=? AND otp_code=? AND is_used=0 AND expires_at>NOW() ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId,$otp]);
    $row  = $stmt->fetch();
    if (!$row) return false;
    $db->prepare('UPDATE otp_tokens SET is_used=1 WHERE id=?')->execute([$row['id']]);
    return true;
}

// ── Audit ─────────────────────────────────────────────────────────────────────
function logAudit(?int $uid, string $action, string $details=''): void {
    try {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        // Vercel passes real IP in X-Forwarded-For; take first
        if (str_contains($ip, ',')) $ip = trim(explode(',', $ip)[0]);
        getDB()->prepare('INSERT INTO audit_log (user_id,action,details,ip_address) VALUES (?,?,?,?)')
               ->execute([$uid,$action,$details,$ip]);
    } catch (Throwable $e) { /* non-fatal */ }
}

// ── Election helpers ──────────────────────────────────────────────────────────
function syncElectionStatuses(): void {
    $db = getDB();
    $db->exec("UPDATE elections SET status='active'  WHERE status='pending' AND NOW()>=start_time AND NOW()<end_time");
    $db->exec("UPDATE elections SET status='closed'  WHERE status='active'  AND NOW()>=end_time");
}
function getElections(string $status=''): array {
    $db = getDB();
    if ($status) { $s=$db->prepare('SELECT * FROM elections WHERE status=? ORDER BY start_time DESC'); $s->execute([$status]); }
    else         { $s=$db->query('SELECT * FROM elections ORDER BY created_at DESC'); }
    return $s->fetchAll();
}
function getElection(int $id): ?array {
    $s = getDB()->prepare('SELECT * FROM elections WHERE id=?'); $s->execute([$id]);
    $r = $s->fetch(); return $r ?: null;
}
function getPositions(int $electionId): array {
    $s = getDB()->prepare('SELECT * FROM positions WHERE election_id=? ORDER BY display_order,id');
    $s->execute([$electionId]); return $s->fetchAll();
}
function getCandidates(int $positionId): array {
    $s = getDB()->prepare('SELECT * FROM candidates WHERE position_id=? ORDER BY full_name');
    $s->execute([$positionId]); return $s->fetchAll();
}
function hasVoted(int $uid, int $eid): bool {
    $s = getDB()->prepare('SELECT id FROM voter_registry WHERE user_id=? AND election_id=?');
    $s->execute([$uid,$eid]); return (bool)$s->fetch();
}
function getVoterToken(int $uid, int $eid): ?string {
    $s = getDB()->prepare('SELECT voter_token FROM voter_registry WHERE user_id=? AND election_id=?');
    $s->execute([$uid,$eid]); $r=$s->fetch(); return $r?$r['voter_token']:null;
}
function getTotalVoters(int $eid): int {
    $s = getDB()->prepare('SELECT COUNT(*) FROM voter_registry WHERE election_id=?');
    $s->execute([$eid]); return (int)$s->fetchColumn();
}
function getElectionResults(int $eid): array {
    $db=$getDB=getDB(); $positions=getPositions($eid); $results=[];
    foreach ($positions as $pos) {
        $s=$db->prepare('SELECT c.id,c.full_name,c.department,COUNT(v.id) AS vote_count FROM candidates c LEFT JOIN votes v ON v.candidate_id=c.id AND v.election_id=? WHERE c.position_id=? GROUP BY c.id ORDER BY vote_count DESC');
        $s->execute([$eid,$pos['id']]);
        $cands=$s->fetchAll();
        $results[]=['position'=>$pos,'candidates'=>$cands,'total_votes'=>array_sum(array_column($cands,'vote_count'))];
    }
    return $results;
}
function statusBadge(string $s): string {
    $m=['pending'=>['badge-warning','Pending'],'active'=>['badge-success','Active'],'closed'=>['badge-secondary','Closed']];
    [$c,$l]=$m[$s]??['badge-secondary',ucfirst($s)];
    return '<span class="badge '.$c.'">'.$l.'</span>';
}
