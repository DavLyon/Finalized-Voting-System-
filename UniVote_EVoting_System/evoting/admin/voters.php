<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();
if ($_SESSION['role'] !== 'admin') { setFlash('danger','Access denied.'); redirect(APP_URL.'/admin/index.php'); }

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_active') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $curr = (int)($_POST['current'] ?? 1);
        $new  = $curr ? 0 : 1;
        $db->prepare('UPDATE users SET is_active=? WHERE id=? AND role="voter"')->execute([$new, $uid]);
        logAudit((int)$_SESSION['user_id'], 'VOTER_STATUS_CHANGED', "User: $uid → " . ($new ? 'active' : 'inactive'));
        setFlash('success', 'Voter status updated.');
        redirect(APP_URL . '/admin/voters.php');
    }

    if ($action === 'change_role') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? '';
        if (in_array($role, ['voter','admin','committee'])) {
            $db->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role, $uid]);
            logAudit((int)$_SESSION['user_id'], 'ROLE_CHANGED', "User: $uid → $role");
            setFlash('success', 'Role updated.');
        }
        redirect(APP_URL . '/admin/voters.php');
    }

    if ($action === 'reset_verify') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $db->prepare('UPDATE users SET is_verified=0 WHERE id=?')->execute([$uid]);
        logAudit((int)$_SESSION['user_id'], 'VERIFICATION_RESET', "User: $uid");
        setFlash('info', 'Verification reset. User must re-verify.');
        redirect(APP_URL . '/admin/voters.php');
    }
}

// Search
$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

if ($search) {
    $like  = '%' . $search . '%';
    $count = $db->prepare('SELECT COUNT(*) FROM users WHERE (student_id LIKE ? OR full_name LIKE ? OR email LIKE ?)');
    $count->execute([$like, $like, $like]);
    $stmt  = $db->prepare('SELECT * FROM users WHERE (student_id LIKE ? OR full_name LIKE ? OR email LIKE ?) ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->execute([$like, $like, $like, $limit, $offset]);
} else {
    $count = $db->query('SELECT COUNT(*) FROM users');
    $stmt  = $db->prepare('SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->execute([$limit, $offset]);
}
$totalUsers = (int)$count->fetchColumn();
$users      = $stmt->fetchAll();
$totalPages = (int)ceil($totalUsers / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Voters – <?= APP_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand"><div class="brand-icon">🛡️</div><div><?= APP_NAME ?><span class="brand-sub">Admin Panel</span></div></div>
  <ul class="navbar-nav">
    <li><span class="navbar-user">🔑 <?= clean($_SESSION['full_name']) ?></span></li>
    <li><a href="../logout.php" class="nav-link nav-danger">Sign Out</a></li>
  </ul>
</nav>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <h5>Navigation</h5>
    <nav class="admin-nav">
      <a href="index.php">📊 Dashboard</a>
      <a href="elections.php">🗳️ Elections</a>
      <a href="voters.php" class="active">👥 Voters</a>
      <a href="results.php">📈 Results</a>
      <a href="audit.php">📋 Audit Log</a>
    </nav>
  </aside>
  <main class="admin-content">
    <?php renderFlash(); ?>

    <div class="d-flex justify-between align-center mb-3">
      <div><h2>User Management</h2><p><?= $totalUsers ?> registered users.</p></div>
    </div>

    <!-- Search -->
    <form method="GET" style="display:flex;gap:.75rem;margin-bottom:1.5rem;">
      <input type="text" name="q" class="form-control" placeholder="Search by name, student ID or email…"
             value="<?= clean($search) ?>" style="max-width:380px;">
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?><a href="voters.php" class="btn btn-ghost">Clear</a><?php endif; ?>
    </form>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Student ID</th><th>Name</th><th>Email</th><th>Department</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td style="font-family:monospace;font-size:.85rem;"><?= clean($u['student_id']) ?></td>
                <td style="font-weight:600;color:var(--navy);"><?= clean($u['full_name']) ?></td>
                <td style="font-size:.83rem;"><?= clean($u['email']) ?></td>
                <td style="font-size:.83rem;"><?= clean($u['department']) ?: '—' ?></td>
                <td>
                  <?php
                    $roleBadge = ['voter' => 'badge-info', 'admin' => 'badge-danger', 'committee' => 'badge-warning'];
                    echo '<span class="badge ' . ($roleBadge[$u['role']] ?? 'badge-secondary') . '">' . ucfirst($u['role']) . '</span>';
                  ?>
                </td>
                <td>
                  <span class="badge <?= $u['is_verified'] ? 'badge-success' : 'badge-warning' ?>">
                    <?= $u['is_verified'] ? '✓ Verified' : '⏳ Unverified' ?>
                  </span>
                  <?php if (!$u['is_active']): ?>
                    <span class="badge badge-danger" style="margin-top:.25rem;display:block;">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                  <div class="btn-group">
                    <!-- Toggle active -->
                    <form method="POST" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="toggle_active">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <input type="hidden" name="current" value="<?= $u['is_active'] ?>">
                      <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-success' ?>"
                              data-confirm="<?= $u['is_active'] ? 'Deactivate this user?' : 'Reactivate this user?' ?>">
                        <?= $u['is_active'] ? '🚫' : '✅' ?>
                      </button>
                    </form>
                    <!-- Change role -->
                    <button class="btn btn-outline btn-sm" data-modal="roleModal_<?= $u['id'] ?>">Role</button>
                    <!-- Reset verify -->
                    <?php if ($u['is_verified']): ?>
                    <form method="POST" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="reset_verify">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Reset email verification for this user?">Re-verify</button>
                    </form>
                    <?php endif; ?>
                  </div>
                  <?php else: ?>
                    <span class="text-muted" style="font-size:.8rem;">Current user</span>
                  <?php endif; ?>
                </td>
              </tr>

              <!-- Role Modal -->
              <div class="modal-backdrop" id="roleModal_<?= $u['id'] ?>">
                <div class="modal" style="max-width:340px;">
                  <div class="modal-header">
                    <h4>Change Role</h4>
                    <button class="modal-close">×</button>
                  </div>
                  <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_role">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <div class="modal-body">
                      <p style="margin-bottom:1rem;font-size:.9rem;">Changing role for <strong><?= clean($u['full_name']) ?></strong>.</p>
                      <div class="form-group">
                        <label class="form-label">New Role</label>
                        <select name="role" class="form-control">
                          <option value="voter"     <?= $u['role']==='voter'     ?'selected':'' ?>>Voter</option>
                          <option value="committee" <?= $u['role']==='committee' ?'selected':'' ?>>Committee Member</option>
                          <option value="admin"     <?= $u['role']==='admin'     ?'selected':'' ?>>Administrator</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-ghost" data-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-primary">Update Role</button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
              <tr><td colspan="7" class="text-center" style="padding:3rem;color:var(--slate);">No users found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="d-flex gap-1" style="margin-top:1.25rem;justify-content:center;">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?page=<?= $p ?>&q=<?= urlencode($search) ?>"
           class="btn <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?> btn-sm"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
