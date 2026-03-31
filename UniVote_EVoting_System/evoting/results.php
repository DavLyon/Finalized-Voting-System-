<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();
requireLogin();
syncElectionStatuses();

$electionId = (int)($_GET['id'] ?? 0);
$elections  = array_merge(getElections('closed'), getElections('active'));

$election = null;
$results  = [];

if ($electionId) {
    $election = getElection($electionId);
    if ($election) {
        $results  = getElectionResults($electionId);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Results – <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand">
    <div class="brand-icon">🛡️</div>
    <div><?= APP_NAME ?><span class="brand-sub"><?= APP_TAGLINE ?></span></div>
  </div>
  <ul class="navbar-nav">
    <li><a href="dashboard.php" class="nav-link">← Dashboard</a></li>
    <li><a href="logout.php" class="nav-link nav-danger">Sign Out</a></li>
  </ul>
</nav>

<div class="container page-body" style="padding-top:2rem;">
  <div class="page-header">
    <h1>📊 Election Results</h1>
    <p>Transparent, cryptographically verifiable vote tallies.</p>
  </div>

  <div style="display:grid;grid-template-columns:280px 1fr;gap:2rem;align-items:flex-start;">
    <!-- Election list -->
    <div class="card">
      <div class="card-header"><h4>Elections</h4></div>
      <div style="padding:.5rem 0;">
        <?php if (empty($elections)): ?>
          <div class="empty-state" style="padding:1.5rem;"><p>No elections to display.</p></div>
        <?php else: ?>
          <?php foreach ($elections as $el): ?>
            <a href="results.php?id=<?= $el['id'] ?>"
               style="display:flex;align-items:center;justify-content:space-between;padding:.75rem 1.2rem;border-bottom:1px solid var(--light);font-size:.9rem;font-weight:<?= $el['id'] == $electionId ? '700' : '400' ?>;color:var(--navy);background:<?= $el['id'] == $electionId ? 'rgba(8,145,178,.07)' : 'transparent' ?>;">
              <span><?= clean($el['title']) ?></span>
              <?= statusBadge($el['status']) ?>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Results detail -->
    <div>
      <?php if (!$election): ?>
        <div class="card"><div class="card-body empty-state">
          <div class="empty-icon">📊</div>
          <h4>Select an Election</h4>
          <p>Choose an election from the list to view its results.</p>
        </div></div>
      <?php elseif ($election['status'] === 'pending'): ?>
        <div class="alert alert-info"><span class="alert-icon">ℹ</span>This election has not started yet.</div>
      <?php else: ?>
        <!-- Election summary -->
        <div style="background:var(--navy);color:#fff;border-radius:var(--radius);padding:1.5rem 2rem;margin-bottom:2rem;">
          <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
            <div>
              <h2 style="color:#fff;margin-bottom:.25rem;"><?= clean($election['title']) ?></h2>
              <div style="color:rgba(255,255,255,.7);font-size:.9rem;">
                <?= $election['status'] === 'active' ? '🟢 Voting in progress' : '🔒 Voting closed — ' . date('M d, Y', strtotime($election['end_time'])) ?>
              </div>
            </div>
            <div style="text-align:right;">
              <div style="font-size:2rem;font-weight:800;color:var(--teal-lt);"><?= getTotalVoters((int)$election['id']) ?></div>
              <div style="font-size:.85rem;color:rgba(255,255,255,.65);">Total Voters</div>
            </div>
          </div>
        </div>

        <?php if (empty($results)): ?>
          <div class="alert alert-info"><span class="alert-icon">ℹ</span>No votes recorded yet.</div>
        <?php else: ?>
          <?php foreach ($results as $res): ?>
            <div class="result-position">
              <div class="result-position-header">
                🏛 <?= clean($res['position']['title']) ?>
                <span style="font-size:.8rem;font-weight:400;color:rgba(255,255,255,.65);margin-left:.75rem;">
                  <?= $res['total_votes'] ?> vote<?= $res['total_votes'] !== 1 ? 's' : '' ?>
                </span>
              </div>
              <div class="result-list">
                <?php foreach ($res['candidates'] as $rank => $c): ?>
                  <?php $pct = $res['total_votes'] > 0 ? round(($c['vote_count'] / $res['total_votes']) * 100) : 0; ?>
                  <div class="result-row <?= $rank === 0 && $election['status'] === 'closed' ? 'winner' : '' ?>">
                    <div class="result-rank <?= $rank === 0 ? 'first' : '' ?>"><?= $rank + 1 ?></div>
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

        <?php
        // Voter verification
        $token = null;
        if (isset($_SESSION['user_id'])) {
            $token = getVoterToken((int)$_SESSION['user_id'], (int)$election['id']);
        }
        if ($token): ?>
          <div class="card" style="margin-top:2rem;">
            <div class="card-header"><h4>🔍 Verify Your Vote</h4></div>
            <div class="card-body">
              <p style="margin-bottom:.75rem;font-size:.9rem;">Your anonymous ballot token. You can use this to confirm your vote was included in the tally.</p>
              <code style="font-size:.78rem;word-break:break-all;background:var(--offwhite);padding:.6rem .8rem;border-radius:6px;display:block;color:var(--navy);"><?= $token ?></code>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?></footer>
<script src="assets/js/main.js"></script>
</body>
</html>
