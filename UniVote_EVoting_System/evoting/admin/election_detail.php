<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();
if ($_SESSION['role'] !== 'admin') { setFlash('danger','Access denied.'); redirect(APP_URL.'/admin/index.php'); }

$electionId = (int)($_GET['id'] ?? 0);
$election   = getElection($electionId);
if (!$election) { setFlash('danger','Election not found.'); redirect(APP_URL.'/admin/elections.php'); }

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_position') {
        $title = trim($_POST['pos_title'] ?? '');
        $desc  = trim($_POST['pos_desc']  ?? '');
        $order = (int)($_POST['pos_order'] ?? 0);
        if (!$title) { $errors[] = 'Position title is required.'; }
        else {
            $db->prepare('INSERT INTO positions (election_id, title, description, display_order) VALUES (?,?,?,?)')
               ->execute([$electionId, $title, $desc, $order]);
            logAudit((int)$_SESSION['user_id'], 'POSITION_ADDED', "Election: $electionId  Title: $title");
            setFlash('success', 'Position "' . $title . '" added.');
            redirect(APP_URL . '/admin/election_detail.php?id=' . $electionId);
        }
    }

    if ($action === 'delete_position') {
        $posId = (int)($_POST['position_id'] ?? 0);
        $db->prepare('DELETE FROM positions WHERE id=? AND election_id=?')->execute([$posId, $electionId]);
        logAudit((int)$_SESSION['user_id'], 'POSITION_DELETED', "Position: $posId");
        setFlash('success', 'Position removed.');
        redirect(APP_URL . '/admin/election_detail.php?id=' . $electionId);
    }

    if ($action === 'add_candidate') {
        $posId   = (int)($_POST['position_id'] ?? 0);
        $name    = trim($_POST['cand_name']   ?? '');
        $studId  = trim($_POST['cand_sid']    ?? '');
        $dept    = trim($_POST['cand_dept']   ?? '');
        $manif   = trim($_POST['cand_manif']  ?? '');
        if (!$name) { $errors[] = 'Candidate name is required.'; }
        else {
            $db->prepare('INSERT INTO candidates (position_id, full_name, student_id, department, manifesto) VALUES (?,?,?,?,?)')
               ->execute([$posId, $name, $studId, $dept, $manif]);
            logAudit((int)$_SESSION['user_id'], 'CANDIDATE_ADDED', "Position: $posId  Name: $name");
            setFlash('success', 'Candidate "' . $name . '" added.');
            redirect(APP_URL . '/admin/election_detail.php?id=' . $electionId);
        }
    }

    if ($action === 'delete_candidate') {
        $candId = (int)($_POST['candidate_id'] ?? 0);
        $db->prepare('DELETE FROM candidates WHERE id=?')->execute([$candId]);
        logAudit((int)$_SESSION['user_id'], 'CANDIDATE_DELETED', "Candidate: $candId");
        setFlash('success', 'Candidate removed.');
        redirect(APP_URL . '/admin/election_detail.php?id=' . $electionId);
    }
}

$positions = getPositions($electionId);
$posData   = [];
foreach ($positions as $pos) {
    $posData[] = ['position' => $pos, 'candidates' => getCandidates((int)$pos['id'])];
}
$locked = $election['status'] !== 'pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Election – <?= APP_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand"><div class="brand-icon">🛡️</div><div><?= APP_NAME ?><span class="brand-sub">Admin Panel</span></div></div>
  <ul class="navbar-nav">
    <li><a href="elections.php" class="nav-link">← Elections</a></li>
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

    <!-- Header -->
    <div style="background:var(--navy);border-radius:var(--radius);padding:1.5rem 2rem;margin-bottom:2rem;display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
      <div>
        <h2 style="color:#fff;margin-bottom:.25rem;"><?= clean($election['title']) ?></h2>
        <div style="color:rgba(255,255,255,.65);font-size:.88rem;">
          <?= date('M d, Y g:i A', strtotime($election['start_time'])) ?> →
          <?= date('M d, Y g:i A', strtotime($election['end_time'])) ?>
        </div>
      </div>
      <div class="d-flex gap-1 align-center">
        <?= statusBadge($election['status']) ?>
        <?php if ($locked): ?>
          <span class="badge badge-info">🔒 Locked – editing disabled</span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($locked): ?>
      <div class="alert alert-warning"><span class="alert-icon">⚠</span>This election is <strong><?= $election['status'] ?></strong>. Structure cannot be modified once voting has begun or closed.</div>
    <?php endif; ?>

    <!-- Positions -->
    <?php foreach ($posData as $idx => $pd): ?>
      <div class="card mb-3">
        <div class="card-header">
          <div>
            <h4 style="margin-bottom:.15rem;"><?= clean($pd['position']['title']) ?></h4>
            <?php if ($pd['position']['description']): ?>
              <p style="margin:0;font-size:.83rem;"><?= clean($pd['position']['description']) ?></p>
            <?php endif; ?>
          </div>
          <?php if (!$locked): ?>
            <div class="d-flex gap-1">
              <button class="btn btn-primary btn-sm" data-modal="addCandModal_<?= $pd['position']['id'] ?>">+ Add Candidate</button>
              <form method="POST" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_position">
                <input type="hidden" name="position_id" value="<?= $pd['position']['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"
                        data-confirm="Delete this position and all its candidates?">🗑</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Candidate</th><th>Student ID</th><th>Department</th><th>Manifesto</th><?php if (!$locked): ?><th>Action</th><?php endif; ?></tr></thead>
            <tbody>
              <?php foreach ($pd['candidates'] as $i => $c): ?>
                <tr>
                  <td style="color:var(--slate);"><?= $i + 1 ?></td>
                  <td style="font-weight:600;color:var(--navy);"><?= clean($c['full_name']) ?></td>
                  <td style="font-size:.85rem;"><?= clean($c['student_id']) ?: '—' ?></td>
                  <td style="font-size:.85rem;"><?= clean($c['department']) ?: '—' ?></td>
                  <td style="font-size:.82rem;max-width:220px;">
                    <?= $c['manifesto'] ? mb_substr(clean($c['manifesto']),0,80) . '…' : '<span style="color:var(--slate)">—</span>' ?>
                  </td>
                  <?php if (!$locked): ?>
                  <td>
                    <form method="POST" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete_candidate">
                      <input type="hidden" name="candidate_id" value="<?= $c['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm"
                              data-confirm="Remove <?= clean($c['full_name']) ?> from this position?">Remove</button>
                    </form>
                  </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($pd['candidates'])): ?>
                <tr><td colspan="<?= $locked ? 5 : 6 ?>" class="text-center" style="color:var(--slate);padding:1.5rem;">No candidates yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add Candidate Modal per position -->
      <?php if (!$locked): ?>
      <div class="modal-backdrop" id="addCandModal_<?= $pd['position']['id'] ?>">
        <div class="modal">
          <div class="modal-header">
            <h4>Add Candidate — <?= clean($pd['position']['title']) ?></h4>
            <button class="modal-close">×</button>
          </div>
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_candidate">
            <input type="hidden" name="position_id" value="<?= $pd['position']['id'] ?>">
            <div class="modal-body">
              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Full Name *</label>
                  <input type="text" name="cand_name" class="form-control" placeholder="Candidate Name" required>
                </div>
                <div class="form-group">
                  <label class="form-label">Student ID</label>
                  <input type="text" name="cand_sid" class="form-control" placeholder="CSC/2021/001">
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Department</label>
                <input type="text" name="cand_dept" class="form-control" placeholder="Computer Science">
              </div>
              <div class="form-group">
                <label class="form-label">Manifesto / Statement</label>
                <textarea name="cand_manif" class="form-control" rows="4" placeholder="Candidate's manifesto or brief statement…"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-ghost" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary">Add Candidate</button>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>

    <!-- Add Position -->
    <?php if (!$locked): ?>
      <div class="card" style="border: 2px dashed var(--light);">
        <div class="card-body text-center" style="padding:2rem;">
          <div style="font-size:2rem;margin-bottom:.75rem;">➕</div>
          <h4>Add a Position</h4>
          <p style="margin-bottom:1.25rem;">Positions define what voters will vote for (e.g., President, Secretary).</p>
          <button class="btn btn-primary" data-modal="addPosModal">Add Position</button>
        </div>
      </div>
    <?php elseif (empty($posData)): ?>
      <div class="alert alert-warning"><span class="alert-icon">⚠</span>No positions were added before the election was activated.</div>
    <?php endif; ?>
  </main>
</div>

<!-- Add Position Modal -->
<?php if (!$locked): ?>
<div class="modal-backdrop" id="addPosModal">
  <div class="modal">
    <div class="modal-header">
      <h4>Add Position</h4>
      <button class="modal-close">×</button>
    </div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add_position">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Position Title *</label>
          <input type="text" name="pos_title" class="form-control" placeholder="e.g. Student Union President" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="pos_desc" class="form-control" rows="2" placeholder="Brief description of this role…"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Display Order</label>
          <input type="number" name="pos_order" class="form-control" value="<?= count($posData) + 1 ?>" min="0">
          <div class="form-text">Lower numbers appear first on the ballot.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Position</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
