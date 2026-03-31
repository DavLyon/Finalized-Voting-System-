<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();
if ($_SESSION['role'] !== 'admin') { setFlash('danger','Access denied.'); redirect(APP_URL.'/admin/index.php'); }
syncElectionStatuses();

$db     = getDB();
$errors = [];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $start = $_POST['start_time'] ?? '';
        $end   = $_POST['end_time']   ?? '';
        if (!$title) $errors[] = 'Title is required.';
        if (!$start || !$end) $errors[] = 'Start and end times are required.';
        if ($start && $end && $start >= $end) $errors[] = 'End time must be after start time.';
        if (empty($errors)) {
            $stmt = $db->prepare('INSERT INTO elections (title, description, start_time, end_time, created_by) VALUES (?,?,?,?,?)');
            $stmt->execute([$title, $desc, $start, $end, $_SESSION['user_id']]);
            $newId = $db->lastInsertId();
            logAudit((int)$_SESSION['user_id'], 'ELECTION_CREATED', 'ID: ' . $newId . ' Title: ' . $title);
            setFlash('success', 'Election "' . $title . '" created successfully.');
            redirect(APP_URL . '/admin/election_detail.php?id=' . $newId);
        }
    }

    if ($action === 'update_status') {
        $id     = (int)($_POST['election_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['pending','active','closed'])) {
            $db->prepare('UPDATE elections SET status=? WHERE id=?')->execute([$status, $id]);
            logAudit((int)$_SESSION['user_id'], 'ELECTION_STATUS_CHANGED', "ID: $id → $status");
            setFlash('success', 'Election status updated.');
        }
        redirect(APP_URL . '/admin/elections.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['election_id'] ?? 0);
        $el = getElection($id);
        if ($el) {
            $db->prepare('DELETE FROM elections WHERE id=?')->execute([$id]);
            logAudit((int)$_SESSION['user_id'], 'ELECTION_DELETED', 'Title: ' . $el['title']);
            setFlash('success', 'Election deleted.');
        }
        redirect(APP_URL . '/admin/elections.php');
    }
}

$elections = getElections();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Elections – <?= APP_NAME ?></title>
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
      <a href="elections.php" class="active">🗳️ Elections</a>
      <a href="voters.php">👥 Voters</a>
      <a href="results.php">📈 Results</a>
      <a href="audit.php">📋 Audit Log</a>
    </nav>
  </aside>
  <main class="admin-content">
    <?php renderFlash(); ?>
    <?php foreach ($errors as $e): ?>
      <div class="alert alert-danger"><span class="alert-icon">✕</span><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <div class="d-flex justify-between align-center mb-3">
      <div><h2>Elections</h2><p>Create and manage university elections.</p></div>
      <button class="btn btn-primary" data-modal="createModal">+ New Election</button>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Title</th><th>Period</th><th>Status</th><th>Votes</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($elections as $el): ?>
              <tr>
                <td>
                  <div style="font-weight:700;color:var(--navy);"><?= clean($el['title']) ?></div>
                  <?php if ($el['description']): ?>
                    <div style="font-size:.78rem;color:var(--slate);"><?= mb_substr(clean($el['description']),0,60) ?>…</div>
                  <?php endif; ?>
                </td>
                <td style="font-size:.83rem;color:var(--slate);">
                  <?= date('M d, Y', strtotime($el['start_time'])) ?><br>→ <?= date('M d, Y', strtotime($el['end_time'])) ?>
                </td>
                <td><?= statusBadge($el['status']) ?></td>
                <td style="font-weight:700;color:var(--teal);"><?= getTotalVoters((int)$el['id']) ?></td>
                <td>
                  <div class="btn-group">
                    <a href="election_detail.php?id=<?= $el['id'] ?>" class="btn btn-outline btn-sm">✏️ Manage</a>
                    <!-- Status change -->
                    <form method="POST" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="election_id" value="<?= $el['id'] ?>">
                      <?php if ($el['status'] === 'pending'): ?>
                        <button type="submit" name="status" value="active" class="btn btn-success btn-sm"
                                data-confirm="Activate this election now?">▶ Activate</button>
                      <?php elseif ($el['status'] === 'active'): ?>
                        <button type="submit" name="status" value="closed" class="btn btn-warning btn-sm"
                                data-confirm="Close this election? Voters will no longer be able to cast ballots.">⏹ Close</button>
                      <?php endif; ?>
                    </form>
                    <?php if ($el['status'] === 'pending'): ?>
                    <form method="POST" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="election_id" value="<?= $el['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Delete this election permanently? This cannot be undone.">🗑</button>
                    </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($elections)): ?>
              <tr><td colspan="5" class="text-center" style="color:var(--slate);padding:3rem;">No elections yet. Click "+ New Election" to get started.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<!-- Create Modal -->
<div class="modal-backdrop" id="createModal">
  <div class="modal">
    <div class="modal-header">
      <h4>Create New Election</h4>
      <button class="modal-close">×</button>
    </div>
    <form method="POST" action="elections.php">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Election Title <span style="color:var(--danger)">*</span></label>
          <input type="text" name="title" class="form-control" placeholder="e.g. 2024/2025 Student Union Elections" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" placeholder="Brief description of this election…"></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Start Date & Time <span style="color:var(--danger)">*</span></label>
            <input type="datetime-local" name="start_time" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">End Date & Time <span style="color:var(--danger)">*</span></label>
            <input type="datetime-local" name="end_time" class="form-control" required>
          </div>
        </div>
        <div class="alert alert-info"><span class="alert-icon">ℹ</span>After creating the election, you will be taken to the detail page to add positions and candidates.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Election</button>
      </div>
    </form>
  </div>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
