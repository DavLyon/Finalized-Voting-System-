<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

// Already logged in
if (isLoggedIn()) {
    redirect(APP_URL . ($_SESSION['role'] === 'voter' ? '/dashboard.php' : '/admin/index.php'));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) { $error = 'Invalid request. Please try again.'; }
    else {
        $studentId = trim($_POST['student_id'] ?? '');
        $password  = $_POST['password'] ?? '';

        if ($studentId === '' || $password === '') {
            $error = 'Please enter your Student ID and password.';
        } else {
            try {
                $db   = getDB();
                $stmt = $db->prepare('SELECT * FROM users WHERE student_id = ? LIMIT 1');
                $stmt->execute([$studentId]);
                $user = $stmt->fetch();

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $error = 'Invalid Student ID or password.';
                    logAudit(null, 'LOGIN_FAILED', 'Student ID: ' . $studentId);
                } elseif (!$user['is_active']) {
                    $error = 'Your account has been deactivated. Contact the administrator.';
                } elseif (!$user['is_verified']) {
                    // Generate new OTP and redirect to verify
                    $otp = generateOTP((int)$user['id']);
                    $_SESSION['pending_user_id']   = $user['id'];
                    $_SESSION['pending_user_name'] = $user['full_name'];
                    $_SESSION['otp_dev']           = $otp; // dev only
                    setFlash('warning', 'Please verify your email to continue.');
                    redirect(APP_URL . '/verify.php');
                } else {
                    // Regenerate session on login
                    session_regenerate_id(true);
                    $_SESSION['user_id']    = $user['id'];
                    $_SESSION['student_id'] = $user['student_id'];
                    $_SESSION['full_name']  = $user['full_name'];
                    $_SESSION['email']      = $user['email'];
                    $_SESSION['role']       = $user['role'];
                    logAudit((int)$user['id'], 'LOGIN', 'Successful login');
                    redirect(APP_URL . ($user['role'] === 'voter' ? '/dashboard.php' : '/admin/index.php'));
                }
            } catch (PDOException $e) {
                $error = 'A system error occurred. Please try again.';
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
<title>Login – <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <!-- Sidebar -->
  <div class="auth-sidebar">
    <div class="auth-sidebar-content">
      <div class="auth-logo">🛡️</div>
      <h2><?= APP_NAME ?></h2>
      <p><?= APP_TAGLINE ?></p>
      <div class="auth-features">
        <div class="auth-feature">
          <div class="feat-icon">🔒</div>
          <div>
            <strong>End-to-End Encrypted</strong>
            <p>Every ballot is cryptographically secured and anonymised.</p>
          </div>
        </div>
        <div class="auth-feature">
          <div class="feat-icon">✅</div>
          <div>
            <strong>Fully Verifiable</strong>
            <p>Voters can confirm their ballot was counted correctly.</p>
          </div>
        </div>
        <div class="auth-feature">
          <div class="feat-icon">🏛️</div>
          <div>
            <strong>Built for Universities</strong>
            <p>Secure student union & faculty elections, anywhere.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Form -->
  <div class="auth-main">
    <div class="auth-card">
      <h2>Welcome back</h2>
      <p class="sub">Sign in with your institutional credentials.</p>

      <?php if ($error): ?>
        <div class="alert alert-danger"><span class="alert-icon">✕</span><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php renderFlash(); ?>

      <form method="POST" action="index.php">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label" for="student_id">Student ID</label>
          <input type="text" id="student_id" name="student_id" class="form-control"
                 placeholder="e.g. CSC/2021/001" autocomplete="username"
                 value="<?= clean($_POST['student_id'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Your password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:.5rem;">
          Sign In →
        </button>
      </form>
      <hr class="divider">
      <p class="text-center" style="font-size:.9rem;">
        Don't have an account? <a href="register.php">Register here</a>
      </p>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
