<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');

$errors = [];
$vals   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) { $errors[] = 'Invalid request.'; }
    else {
        $vals = [
            'student_id' => trim($_POST['student_id'] ?? ''),
            'full_name'  => trim($_POST['full_name']  ?? ''),
            'email'      => trim($_POST['email']      ?? ''),
            'department' => trim($_POST['department'] ?? ''),
            'faculty'    => trim($_POST['faculty']    ?? ''),
            'level'      => trim($_POST['level']      ?? ''),
        ];
        $pass  = $_POST['password']  ?? '';
        $pass2 = $_POST['password2'] ?? '';

        if ($vals['student_id'] === '') $errors[] = 'Student ID is required.';
        if ($vals['full_name']  === '') $errors[] = 'Full name is required.';
        if (!filter_var($vals['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($pass !== $pass2) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            try {
                $db = getDB();
                // Check duplicates
                $chk = $db->prepare('SELECT id FROM users WHERE student_id=? OR email=?');
                $chk->execute([$vals['student_id'], $vals['email']]);
                if ($chk->fetch()) {
                    $errors[] = 'An account with this Student ID or email already exists.';
                } else {
                    $hash = password_hash($pass, PASSWORD_BCRYPT);
                    $ins  = $db->prepare(
                        'INSERT INTO users (student_id, full_name, email, department, faculty, level, password_hash, role, is_verified)
                         VALUES (?,?,?,?,?,?,?,\'voter\',0)'
                    );
                    $ins->execute([
                        $vals['student_id'], $vals['full_name'], $vals['email'],
                        $vals['department'], $vals['faculty'], $vals['level'], $hash,
                    ]);
                    $userId = (int)$db->lastInsertId();
                    $otp    = generateOTP($userId);
                    logAudit($userId, 'REGISTER', 'New voter registered');

                    $_SESSION['pending_user_id']   = $userId;
                    $_SESSION['pending_user_name'] = $vals['full_name'];
                    $_SESSION['otp_dev']           = $otp; // dev: shown on verify page

                    setFlash('success', 'Account created! Please verify your email with the OTP below.');
                    redirect(APP_URL . '/verify.php');
                }
            } catch (PDOException $e) {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register – <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-sidebar">
    <div class="auth-sidebar-content">
      <div class="auth-logo">🛡️</div>
      <h2><?= APP_NAME ?></h2>
      <p>Create your voter account to participate in university elections securely.</p>
      <div class="auth-features" style="margin-top:2rem;">
        <div class="auth-feature">
          <div class="feat-icon">🎓</div>
          <div><strong>Students Only</strong><p>Registration is open to enrolled students with valid institutional credentials.</p></div>
        </div>
        <div class="auth-feature">
          <div class="feat-icon">📧</div>
          <div><strong>OTP Verification</strong><p>Your account is secured with a one-time password sent to your email.</p></div>
        </div>
        <div class="auth-feature">
          <div class="feat-icon">🗳️</div>
          <div><strong>One Vote Per Election</strong><p>The system ensures each verified voter casts exactly one ballot.</p></div>
        </div>
      </div>
    </div>
  </div>
  <div class="auth-main" style="padding: 2rem 1.5rem; align-items: flex-start; overflow-y:auto;">
    <div class="auth-card" style="max-width:520px; margin-top:1rem;">
      <h2>Create Account</h2>
      <p class="sub">Fill in your institutional details to register.</p>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><span class="alert-icon">✕</span><?= htmlspecialchars($e) ?></div>
      <?php endforeach; ?>

      <form method="POST" action="register.php">
        <?= csrfField() ?>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Student ID <span style="color:var(--danger)">*</span></label>
            <input type="text" name="student_id" class="form-control" placeholder="CSC/2021/001"
                   value="<?= clean($vals['student_id'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Full Name <span style="color:var(--danger)">*</span></label>
            <input type="text" name="full_name" class="form-control" placeholder="David Okonkwo"
                   value="<?= clean($vals['full_name'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Institutional Email <span style="color:var(--danger)">*</span></label>
          <input type="email" name="email" class="form-control" placeholder="student@university.edu"
                 value="<?= clean($vals['email'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Faculty</label>
            <input type="text" name="faculty" class="form-control" placeholder="e.g. Sciences"
                   value="<?= clean($vals['faculty'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <input type="text" name="department" class="form-control" placeholder="Computer Science"
                   value="<?= clean($vals['department'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Level</label>
          <select name="level" class="form-control">
            <option value="">Select level</option>
            <?php foreach (['100','200','300','400','500','600','PG'] as $l): ?>
              <option value="<?= $l ?>" <?= ($vals['level'] ?? '') === $l ? 'selected' : '' ?>><?= $l ?> Level</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password <span style="color:var(--danger)">*</span></label>
            <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password <span style="color:var(--danger)">*</span></label>
            <input type="password" name="password2" class="form-control" placeholder="Repeat password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:.5rem;">
          Create Account →
        </button>
      </form>
      <hr class="divider">
      <p class="text-center" style="font-size:.9rem;">
        Already registered? <a href="index.php">Sign in here</a>
      </p>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
