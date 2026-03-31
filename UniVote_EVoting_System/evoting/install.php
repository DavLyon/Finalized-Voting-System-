<?php
/**
 * UniVote – Installation Script
 * Run this ONCE via browser: http://localhost/evoting/install.php
 * Delete or rename the file after successful installation.
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'evoting_db');

$errors  = [];
$success = false;
$log     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminId    = trim($_POST['admin_id']    ?? 'ADMIN001');
    $adminName  = trim($_POST['admin_name']  ?? 'System Administrator');
    $adminEmail = trim($_POST['admin_email'] ?? 'admin@univote.edu');
    $adminPass  = $_POST['admin_pass'] ?? '';
    $adminPass2 = $_POST['admin_pass2'] ?? '';

    if (strlen($adminPass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($adminPass !== $adminPass2) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            // 1. Create database
            $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $log[] = '✓ Database created / verified.';

            // 2. Run schema
            $pdo->exec('USE `' . DB_NAME . '`');
            $sql = file_get_contents(__DIR__ . '/setup.sql');
            // Strip comments and split on semicolons
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $stmt) {
                if ($stmt) $pdo->exec($stmt);
            }
            $log[] = '✓ Schema created.';

            // 3. Create admin user
            $hash = password_hash($adminPass, PASSWORD_BCRYPT);
            $check = $pdo->prepare('SELECT id FROM users WHERE student_id=? OR email=?');
            $check->execute([$adminId, $adminEmail]);
            if (!$check->fetch()) {
                $ins = $pdo->prepare(
                    'INSERT INTO users (student_id, full_name, email, password_hash, role, is_verified, is_active)
                     VALUES (?,?,?,?,?,1,1)'
                );
                $ins->execute([$adminId, $adminName, $adminEmail, $hash, 'admin']);
                $log[] = '✓ Admin user created.';
            } else {
                $log[] = '⚠ Admin user already exists – skipped.';
            }

            $success = true;

        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>UniVote – Install</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:2rem; }
  .install-card { max-width:520px; width:100%; }
  .install-header { background:var(--navy); color:#fff; padding:2rem; border-radius:var(--radius) var(--radius) 0 0; text-align:center; }
  .install-header h2 { color:#fff; margin-bottom:.25rem; }
  .install-header p  { color:rgba(255,255,255,.65); margin:0; font-size:.9rem; }
  .install-body { background:#fff; padding:2rem; border-radius:0 0 var(--radius) var(--radius); box-shadow:var(--shadow-lg); }
  .log-item { padding:.4rem 0; font-size:.88rem; color:var(--slate); }
</style>
</head>
<body>
<div class="install-card">
  <div class="install-header">
    <div style="font-size:2.5rem;margin-bottom:.75rem;">🛡️</div>
    <h2>UniVote Installer</h2>
    <p>Secure Web-Based E-Voting System</p>
  </div>
  <div class="install-body">

<?php if ($success): ?>
    <div class="alert alert-success"><span class="alert-icon">✓</span> Installation completed successfully!</div>
    <?php foreach ($log as $l): ?>
      <div class="log-item"><?= htmlspecialchars($l) ?></div>
    <?php endforeach; ?>
    <hr class="divider">
    <div class="text-center">
      <p class="mb-2" style="color:var(--danger);font-weight:600;">⚠ Delete or rename install.php for security.</p>
      <a href="index.php" class="btn btn-primary btn-lg">Go to Login →</a>
    </div>
<?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors): ?>
    <?php foreach ($errors as $e): ?>
      <div class="alert alert-danger"><span class="alert-icon">✕</span><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (!$success): ?>
    <p class="mb-3" style="color:var(--slate);font-size:.9rem;">This will create the <strong>evoting_db</strong> database, run the schema, and create your admin account.</p>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">Admin Student ID</label>
        <input type="text" name="admin_id" class="form-control" value="ADMIN001" required>
      </div>
      <div class="form-group">
        <label class="form-label">Admin Full Name</label>
        <input type="text" name="admin_name" class="form-control" value="System Administrator" required>
      </div>
      <div class="form-group">
        <label class="form-label">Admin Email</label>
        <input type="email" name="admin_email" class="form-control" value="admin@univote.edu" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="admin_pass" class="form-control" placeholder="Min 8 chars" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="admin_pass2" class="form-control" placeholder="Repeat password" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Run Installation</button>
    </form>
<?php endif; ?>
  </div>
</div>
</body>
</html>
