<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();

$db = getDB();

// Filters
$filterAction = trim($_GET['action'] ?? '');
$filterUser   = trim($_GET['user']   ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$limit        = 30;
$offset       = ($page - 1) * $limit;

// Build query
$where  = [];
$params = [];
if ($filterAction) { $where[] = 'a.action = ?';              $params[] = $filterAction; }
if ($filterUser)   { $where[] = '(u.full_name LIKE ? OR u.student_id LIKE ?)'; $params[] = "%$filterUser%"; $params[] = "%$filterUser%"; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $db->prepare("SELECT COUNT(*) FROM audit_log a LEFT JOIN users u ON a.user_id=u.id $whereSQL");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRows / $limit);

$dataStmt = $db->prepare(
    "SELECT a.*, u.full_name, u.student_id, u.role AS user_role
     FROM audit_log a
     LEFT JOIN users u ON a.user_id = u.id
     $whereSQL
     ORDER BY a.created_at DESC
     LIMIT ? OFFSET ?"
);
$dataStmt->execute(array_merge($params, [$limit, $offset]));
$logs = $dataStmt->fetchAll();

// Distinct actions for filter dropdown
$actions = $db->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

// Action colour map
function actionBadge(string $action): string {
    $map = [
        'LOGIN'                  => 'badge-success',
        'LOGOUT'                 => 'badge-secondary',
        'LOGIN_FAILED'           => 'badge-danger',
        'REGISTER'               => 'badge-info',
        'ACCOUNT_VERIFIED'       => 'badge-success',
        'OTP_FAILED'             => 'badge-danger',
        'VOTE_CAST'              => 'badge-success',
        'ELECTION_CREATED'       => 'badge-info',
        'ELECTION_DELETED'       => 'badge-danger',
        'ELECTION_STATUS_CHANGED'=> 'badge-warning',
        'POSITION_ADDED'         => 'badge-info',
        'POSITION_DELETED'       => 'badge-danger',
        'CANDIDATE_ADDED'        => 'badge-info',
        'CANDIDATE_DELETED'      => 'badge-danger',
        'VOTER_STATUS_CHANGED'   => 'badge-warning',
        'ROLE_CHANGED'           => 'badge-warning',
        'VERIFICATION_RESET'     => 'badge-warning',
    ];
    $cls = $map[$action] ?? 'badge-secondary';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($action) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Audit Log – <?= APP_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  .log-ip   { font-family: monospace; font-size: .78rem; color: var(--slate); }
  .log-time { font-size: .78rem; color: var(--slate); white-space: nowrap; }
</style>
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand">
    <div class="brand-icon">🛡️</div>
    <div><?= APP_NAME ?><span class="brand-sub">Admin Panel</span></div>
  </div>
  <ul class="navbar-nav">
    <li><span class="navbar-user">
      <?= $_SESSION['role']==='admin' ? '🔑' : '📋' ?> <?= clean($_SESSION['full_name']) ?>
    </span></li>
    <li><a href="../logout.php" class="nav-link nav-danger">Sign Out</a></li>
  </ul>
</nav>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <h5>Navigation</h5>
    <nav class="admin-nav">
      <a href="index.php">📊 Dashboard</a>
      <?php if ($_SESSION['role']==='admin'): ?>
        <a href="elections.php">🗳️ Elections</a>
        <a href="voters.php">👥 Voters</a>
      <?php endif; ?>
      <a href="results.php">📈 Results</a>
      <a href="audit.php" class="active">📋 Audit Log</a>
    </nav>
  </aside>

  <main class="admin-content">
    <?php renderFlash(); ?>

    <div class="d-flex justify-between align-center mb-3" style="flex-wrap:wrap;gap:1rem;">
      <div>
        <h2>Audit Log</h2>
        <p><?= number_format($totalRows) ?> total entries — immutable record of all system activity.</p>
      </div>
    </div>

    <!-- Filters -->
    <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
      <input type="text" name="user" class="form-control" placeholder="Search by name or student ID…"
             value="<?= clean($filterUser) ?>" style="max-width:280px;">
      <select name="action" class="form-control" style="max-width:240px;">
        <option value="">All Actions</option>
        <?php foreach ($actions as $a): ?>
          <option value="<?= clean($a) ?>" <?= $filterAction===$a?'selected':'' ?>><?= clean($a) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($filterAction || $filterUser): ?>
        <a href="audit.php" class="btn btn-ghost">Clear</a>
      <?php endif; ?>
    </form>

    <!-- Log Table -->
    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Timestamp</th>
              <th>Action</th>
              <th>User</th>
              <th>Details</th>
              <th>IP Address</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $i => $log): ?>
              <tr>
                <td class="log-ip"><?= $offset + $i + 1 ?></td>
                <td class="log-time"><?= date('M d, Y', strtotime($log['created_at'])) ?><br><?= date('H:i:s', strtotime($log['created_at'])) ?></td>
                <td><?= actionBadge($log['action']) ?></td>
                <td>
                  <?php if ($log['full_name']): ?>
                    <div style="font-weight:600;font-size:.88rem;color:var(--navy);"><?= clean($log['full_name']) ?></div>
                    <div class="log-ip"><?= clean($log['student_id'] ?? '') ?></div>
                    <?php if ($log['user_role']): ?>
                      <div><span class="tag"><?= ucfirst($log['user_role']) ?></span></div>
                    <?php endif; ?>
                  <?php else: ?>
                    <span style="color:var(--slate);font-size:.85rem;">Guest / System</span>
                  <?php endif; ?>
                </td>
                <td style="font-size:.85rem;color:var(--slate);max-width:260px;word-break:break-word;">
                  <?= clean($log['details'] ?? '—') ?>
                </td>
                <td class="log-ip"><?= clean($log['ip_address'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?>
              <tr>
                <td colspan="6" class="text-center" style="padding:3rem;color:var(--slate);">
                  No log entries match your filter.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="d-flex gap-1" style="margin-top:1.25rem;justify-content:center;flex-wrap:wrap;">
      <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?>&action=<?= urlencode($filterAction) ?>&user=<?= urlencode($filterUser) ?>"
           class="btn btn-ghost btn-sm">← Prev</a>
      <?php endif; ?>
      <?php
        $start = max(1, $page - 3);
        $end   = min($totalPages, $page + 3);
        for ($p = $start; $p <= $end; $p++):
      ?>
        <a href="?page=<?= $p ?>&action=<?= urlencode($filterAction) ?>&user=<?= urlencode($filterUser) ?>"
           class="btn <?= $p===$page?'btn-primary':'btn-ghost' ?> btn-sm"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page+1 ?>&action=<?= urlencode($filterAction) ?>&user=<?= urlencode($filterUser) ?>"
           class="btn btn-ghost btn-sm">Next →</a>
      <?php endif; ?>
    </div>
    <div class="text-center" style="color:var(--slate);font-size:.82rem;margin-top:.75rem;">
      Page <?= $page ?> of <?= $totalPages ?> · <?= number_format($totalRows) ?> entries
    </div>
    <?php endif; ?>

  </main>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin — Audit log is append-only and tamper-evident.</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
