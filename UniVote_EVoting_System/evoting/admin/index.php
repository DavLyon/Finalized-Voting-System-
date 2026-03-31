<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();
syncElectionStatuses();

$db    = getDB();
$role  = $_SESSION['role'];

// Stats
$totalVoters    = (int)$db->query('SELECT COUNT(*) FROM users WHERE role="voter"')->fetchColumn();
$totalElections = (int)$db->query('SELECT COUNT(*) FROM elections')->fetchColumn();
$activeElect    = (int)$db->query('SELECT COUNT(*) FROM elections WHERE status="active"')->fetchColumn();
$totalVotesCast = (int)$db->query('SELECT COUNT(DISTINCT user_id) FROM voter_registry')->fetchColumn();

// Recent elections
$recentEl = $db->query('SELECT e.*, u.full_name as creator FROM elections e LEFT JOIN users u ON e.created_by=u.id ORDER BY e.created_at DESC LIMIT 6')->fetchAll();

// Recent audit entries
$recentAudit = $db->query(
    'SELECT a.*, u.full_name, u.student_id FROM audit_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 8'
)->fetchAll();

function adminNav(string $current = ''): void {
    $role  = $_SESSION['role'] ?? 'committee';
    $links = [
        ['href' => 'index.php',           'icon' => '📊', 'label' => 'Dashboard',   'name' => 'dashboard'],
        ['href' => 'elections.php',        'icon' => '🗳️', 'label' => 'Elections',   'name' => 'elections',  'adminOnly' => true],
        ['href' => 'voters.php',           'icon' => '👥', 'label' => 'Voters',      'name' => 'voters',     'adminOnly' => true],
        ['href' => 'results.php',          'icon' => '📈', 'label' => 'Results',     'name' => 'results'],
        ['href' => 'audit.php',            'icon' => '📋', 'label' => 'Audit Log',   'name' => 'audit'],
    ];
    echo '<nav class="admin-nav">';
    foreach ($links as $l) {
        if (!empty($l['adminOnly']) && $role !== 'admin') continue;
        $active = $current === $l['name'] ? ' active' : '';
        echo '<a href="' . $l['href'] . '" class="' . trim($active) . '">' . $l['icon'] . ' ' . $l['label'] . '</a>';
    }
    echo '</nav>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard – <?= APP_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand">
    <div class="brand-icon">🛡️</div>
    <div><?= APP_NAME ?><span class="brand-sub">Admin Panel</span></div>
  </div>
  <ul class="navbar-nav">
    <li><span class="navbar-user">
      <?= $role === 'admin' ? '🔑' : '📋' ?> <?= clean($_SESSION['full_name']) ?>
      <span style="font-size:.75rem;opacity:.6;margin-left:.35rem;">(<?= ucfirst($role) ?>)</span>
    </span></li>
    <li><a href="../dashboard.php" class="nav-link">Voter View</a></li>
    <li><a href="../logout.php" class="nav-link nav-danger">Sign Out</a></li>
  </ul>
</nav>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <h5>Navigation</h5>
    <?php adminNav('dashboard'); ?>
  </aside>
  <main class="admin-content">
    <?php renderFlash(); ?>

    <div class="page-header">
      <h2>Dashboard Overview</h2>
      <p>Welcome back, <?= clean(explode(' ', $_SESSION['full_name'])[0]) ?>. Here's what's happening.</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon teal">🗳️</div>
        <div><div class="stat-val"><?= $activeElect ?></div><div class="stat-label">Active Elections</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon navy">📋</div>
        <div><div class="stat-val"><?= $totalElections ?></div><div class="stat-label">Total Elections</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">👥</div>
        <div><div class="stat-val"><?= $totalVoters ?></div><div class="stat-label">Registered Voters</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber">✅</div>
        <div><div class="stat-val"><?= $totalVotesCast ?></div><div class="stat-label">Ballots Cast</div></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:flex-start;">
      <!-- Recent Elections -->
      <div class="card">
        <div class="card-header">
          <h4>Recent Elections</h4>
          <?php if ($role === 'admin'): ?>
            <a href="elections.php" class="btn btn-primary btn-sm">+ New</a>
          <?php endif; ?>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Title</th><th>Status</th><th>Votes</th></tr></thead>
            <tbody>
              <?php foreach ($recentEl as $el): ?>
                <tr>
                  <td>
                    <div style="font-weight:600;color:var(--navy);font-size:.88rem;"><?= clean($el['title']) ?></div>
                    <div style="font-size:.77rem;color:var(--slate);"><?= date('M d, Y', strtotime($el['created_at'])) ?></div>
                  </td>
                  <td><?= statusBadge($el['status']) ?></td>
                  <td>
                    <a href="results.php?id=<?= $el['id'] ?>" style="font-weight:700;color:var(--teal);">
                      <?= getTotalVoters((int)$el['id']) ?>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($recentEl)): ?>
                <tr><td colspan="3" class="text-center" style="color:var(--slate);padding:2rem;">No elections yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (!empty($recentEl)): ?>
          <div class="card-footer"><a href="elections.php" style="font-size:.85rem;">View all elections →</a></div>
        <?php endif; ?>
      </div>

      <!-- Recent Audit -->
      <div class="card">
        <div class="card-header">
          <h4>Recent Activity</h4>
          <a href="audit.php" class="btn btn-ghost btn-sm">Full Log</a>
        </div>
        <div style="padding:.5rem 0;">
          <?php foreach ($recentAudit as $log): ?>
            <div style="padding:.65rem 1.2rem;border-bottom:1px solid var(--light);font-size:.85rem;">
              <div class="d-flex justify-between">
                <span style="font-weight:600;color:var(--navy);"><?= clean($log['action']) ?></span>
                <span style="color:var(--slate);font-size:.77rem;"><?= date('M d, H:i', strtotime($log['created_at'])) ?></span>
              </div>
              <?php if ($log['full_name']): ?>
                <div style="color:var(--slate);margin-top:.15rem;"><?= clean($log['full_name']) ?> · <?= clean($log['student_id'] ?? '') ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <?php if (empty($recentAudit)): ?>
            <div class="empty-state" style="padding:2rem;"><p>No activity yet.</p></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin Panel</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
