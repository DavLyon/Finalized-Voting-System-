<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
startSecureSession();
requireAdmin();
syncElectionStatuses();

$db         = getDB();
$elections  = getElections();
$electionId = (int)($_GET['id'] ?? 0);
$election   = $electionId ? getElection($electionId) : null;
$results    = $election ? getElectionResults($electionId) : [];
$totalVotersInElection = $election ? getTotalVoters($electionId) : 0;
// Total registered voters
$registeredVoters = (int)$db->query('SELECT COUNT(*) FROM users WHERE role="voter" AND is_active=1')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Results – <?= APP_NAME ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand"><div class="brand-icon">🛡️</div><div><?= APP_NAME ?><span class="brand-sub">Admin Panel</span></div></div>
  <ul class="navbar-nav">
    <li><span class="navbar-user">📋 <?= clean($_SESSION['full_name']) ?></span></li>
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
      <a href="results.php" class="active">📈 Results</a>
      <a href="audit.php">📋 Audit Log</a>
    </nav>
    <hr class="divider">
    <h5>Elections</h5>
    <?php foreach ($elections as $el): ?>
      <a href="results.php?id=<?= $el['id'] ?>"
         style="display:block;padding:.5rem .75rem;border-radius:6px;font-size:.85rem;color:<?= $el['id']==$electionId?'var(--teal-dk)':'var(--slate)' ?>;background:<?= $el['id']==$electionId?'rgba(8,145,178,.1)':'transparent' ?>;margin-bottom:.15rem;">
        <?= clean($el['title']) ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="admin-content">
    <?php if (!$election): ?>
      <div class="page-header"><h2>Election Results</h2><p>Select an election from the sidebar to view results.</p></div>
      <div class="card"><div class="card-body empty-state">
        <div class="empty-icon">📊</div>
        <h4>No Election Selected</h4>
        <p>Choose an election from the left panel.</p>
      </div></div>
    <?php else: ?>
      <!-- Summary header -->
      <div style="background:var(--navy);color:#fff;border-radius:var(--radius);padding:1.5rem 2rem;margin-bottom:2rem;">
        <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
          <div>
            <h2 style="color:#fff;margin-bottom:.25rem;"><?= clean($election['title']) ?></h2>
            <div style="color:rgba(255,255,255,.65);font-size:.88rem;">
              <?= date('M d, Y g:i A', strtotime($election['start_time'])) ?> →
              <?= date('M d, Y g:i A', strtotime($election['end_time'])) ?>
            </div>
          </div>
          <div style="text-align:right;"><?= statusBadge($election['status']) ?></div>
        </div>
      </div>

      <!-- Turnout stats -->
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="stat-card">
          <div class="stat-icon teal">🗳️</div>
          <div><div class="stat-val"><?= $totalVotersInElection ?></div><div class="stat-label">Ballots Cast</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon navy">👥</div>
          <div><div class="stat-val"><?= $registeredVoters ?></div><div class="stat-label">Registered Voters</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">📈</div>
          <div>
            <div class="stat-val">
              <?= $registeredVoters > 0 ? round(($totalVotersInElection/$registeredVoters)*100) : 0 ?>%
            </div>
            <div class="stat-label">Voter Turnout</div>
          </div>
        </div>
      </div>

      <!-- Turnout bar -->
      <?php if ($registeredVoters > 0): ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex justify-between mb-1" style="font-size:.85rem;">
            <span>Overall Voter Turnout</span>
            <span style="font-weight:700;"><?= $totalVotersInElection ?> / <?= $registeredVoters ?></span>
          </div>
          <div class="progress">
            <div class="progress-bar result-bar-fill"
                 data-pct="<?= round(($totalVotersInElection/$registeredVoters)*100) ?>"
                 style="width:0;"></div>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- Results by position -->
      <?php if (empty($results)): ?>
        <div class="alert alert-info"><span class="alert-icon">ℹ</span>No votes have been cast yet.</div>
      <?php else: ?>
        <?php foreach ($results as $res): ?>
          <div class="result-position">
            <div class="result-position-header">
              🏛 <?= clean($res['position']['title']) ?>
              <span style="font-size:.82rem;font-weight:400;color:rgba(255,255,255,.65);margin-left:.75rem;">
                <?= $res['total_votes'] ?> vote<?= $res['total_votes']!==1?'s':'' ?> cast
              </span>
            </div>
            <div class="result-list">
              <?php foreach ($res['candidates'] as $rank => $c): ?>
                <?php $pct = $res['total_votes'] > 0 ? round(($c['vote_count']/$res['total_votes'])*100) : 0; ?>
                <div class="result-row <?= ($rank===0 && $election['status']==='closed') ? 'winner' : '' ?>">
                  <div class="result-rank <?= $rank===0 ? 'first' : '' ?>"><?= $rank+1 ?></div>
                  <div class="result-name-info">
                    <div class="result-name"><?= clean($c['full_name']) ?></div>
                    <?php if ($c['department']): ?>
                      <div class="result-dept"><?= clean($c['department']) ?></div>
                    <?php endif; ?>
                  </div>
                  <div class="result-bar-wrap">
                    <div class="result-bar">
                      <div class="result-bar-fill" data-pct="<?= $pct ?>" style="width:0;"></div>
                    </div>
                    <div class="result-stats"><span><?= $pct ?>%</span></div>
                  </div>
                  <div class="result-votes"><?= $c['vote_count'] ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> Admin</footer>
<script src="../assets/js/main.js"></script>
</body>
</html>
