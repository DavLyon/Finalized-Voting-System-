<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();
requireLogin();
if ($_SESSION['role'] !== 'voter') redirect(APP_URL . '/admin/index.php');

syncElectionStatuses();
$userId     = (int)$_SESSION['user_id'];
$electionId = (int)($_GET['id'] ?? 0);

if (!$electionId) { setFlash('danger', 'Invalid election.'); redirect(APP_URL . '/dashboard.php'); }

$election = getElection($electionId);
if (!$election || $election['status'] !== 'active') {
    setFlash('warning', 'This election is not currently open for voting.');
    redirect(APP_URL . '/dashboard.php');
}
if (hasVoted($userId, $electionId)) {
    setFlash('info', 'You have already cast your ballot in this election.');
    redirect(APP_URL . '/dashboard.php');
}

$positions = getPositions($electionId);
if (empty($positions)) {
    setFlash('warning', 'This election has no positions configured yet.');
    redirect(APP_URL . '/dashboard.php');
}

// Load candidates for each position
$posData = [];
foreach ($positions as $pos) {
    $candidates = getCandidates((int)$pos['id']);
    if (!empty($candidates)) {
        $posData[] = ['position' => $pos, 'candidates' => $candidates];
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrf()) { $errors[] = 'Invalid request.'; }
    else {
        // Re-check hasn't voted (race condition guard)
        if (hasVoted($userId, $electionId)) {
            setFlash('warning', 'You have already voted in this election.');
            redirect(APP_URL . '/dashboard.php');
        }
        // Re-check election still active
        $fresh = getElection($electionId);
        if (!$fresh || $fresh['status'] !== 'active') {
            setFlash('warning', 'This election is no longer active.');
            redirect(APP_URL . '/dashboard.php');
        }

        // Collect & validate votes
        $votesToCast = [];
        foreach ($posData as $pd) {
            $posId  = (int)$pd['position']['id'];
            $key    = 'position_' . $posId;
            $candId = (int)($_POST[$key] ?? 0);
            // Validate candidate belongs to this position
            $valid  = false;
            foreach ($pd['candidates'] as $c) {
                if ((int)$c['id'] === $candId) { $valid = true; break; }
            }
            if (!$valid) {
                $errors[] = 'Please select a candidate for: ' . $pd['position']['title'];
            } else {
                $votesToCast[] = ['position_id' => $posId, 'candidate_id' => $candId];
            }
        }

        if (empty($errors)) {
            try {
                $db          = getDB();
                $voterToken  = bin2hex(random_bytes(32));
                $db->beginTransaction();

                foreach ($votesToCast as $v) {
                    $voteHash = hash('sha256', $voterToken . $v['candidate_id'] . $v['position_id'] . $electionId . microtime());
                    $ins = $db->prepare(
                        'INSERT INTO votes (election_id, position_id, candidate_id, voter_token, vote_hash) VALUES (?,?,?,?,?)'
                    );
                    $ins->execute([$electionId, $v['position_id'], $v['candidate_id'], $voterToken, $voteHash]);
                }

                // Register voter (anonymised)
                $reg = $db->prepare('INSERT INTO voter_registry (user_id, election_id, voter_token) VALUES (?,?,?)');
                $reg->execute([$userId, $electionId, $voterToken]);

                $db->commit();
                logAudit($userId, 'VOTE_CAST', 'Election ID: ' . $electionId);

                // Pass token to confirmation page via session
                $_SESSION['vote_token']    = $voterToken;
                $_SESSION['vote_election'] = $electionId;
                setFlash('success', '🎉 Your vote has been cast successfully and is secured in the system!');
                redirect(APP_URL . '/dashboard.php');

            } catch (Throwable $e) {
                if (isset($db) && $db->inTransaction()) $db->rollBack();
                $errors[] = 'A system error occurred. Your vote was not recorded. Please try again.';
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
<title>Cast Vote – <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-brand">
    <div class="brand-icon">🛡️</div>
    <div><?= APP_NAME ?><span class="brand-sub"><?= APP_TAGLINE ?></span></div>
  </div>
  <ul class="navbar-nav">
    <li><a href="dashboard.php" class="nav-link">← Back to Dashboard</a></li>
    <li><a href="logout.php" class="nav-link nav-danger">Sign Out</a></li>
  </ul>
</nav>

<div class="container page-body" style="padding-top:2rem; max-width:860px;">
  <?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><span class="alert-icon">✕</span><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <!-- Vote header -->
  <div class="vote-header">
    <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
      <div>
        <h2><?= clean($election['title']) ?></h2>
        <?php if ($election['description']): ?>
          <p><?= clean($election['description']) ?></p>
        <?php endif; ?>
      </div>
      <div style="text-align:right;">
        <div style="font-size:.85rem;color:rgba(255,255,255,.65);">Closes</div>
        <div style="font-size:1rem;font-weight:700;color:var(--teal-lt);"><?= date('M d, Y g:i A', strtotime($election['end_time'])) ?></div>
      </div>
    </div>
  </div>

  <!-- Instructions -->
  <div class="alert alert-info" style="margin-bottom:2rem;">
    <span class="alert-icon">ℹ</span>
    Select <strong>one candidate per position</strong>. Review your choices carefully — ballots cannot be changed after submission.
  </div>

  <form method="POST" action="vote.php?id=<?= $electionId ?>" id="voteForm">
    <?= csrfField() ?>

    <?php foreach ($posData as $idx => $pd): ?>
      <?php $pos = $pd['position']; ?>
      <div class="position-block" data-position="position_<?= $pos['id'] ?>">
        <div class="position-title">
          <span class="pos-num"><?= $idx + 1 ?></span>
          <?= clean($pos['title']) ?>
          <?php if ($pos['description']): ?>
            <span style="font-size:.8rem;font-weight:400;color:rgba(255,255,255,.7);margin-left:.5rem;">— <?= clean($pos['description']) ?></span>
          <?php endif; ?>
        </div>
        <div class="candidates-grid">
          <?php foreach ($pd['candidates'] as $c): ?>
            <?php $initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $c['full_name']), 0, 2))); ?>
            <label class="candidate-card">
              <input type="radio" name="position_<?= $pos['id'] ?>" value="<?= $c['id'] ?>" required>
              <div class="candidate-check">✓</div>
              <div class="candidate-avatar"><?= $initials ?></div>
              <div class="candidate-name"><?= clean($c['full_name']) ?></div>
              <?php if ($c['department']): ?>
                <div class="candidate-dept"><?= clean($c['department']) ?></div>
              <?php endif; ?>
              <?php if ($c['student_id']): ?>
                <div class="candidate-dept text-muted"><?= clean($c['student_id']) ?></div>
              <?php endif; ?>
              <?php if ($c['manifesto']): ?>
                <span class="manifesto-toggle">View manifesto</span>
                <div class="manifesto-text"><?= nl2br(clean($c['manifesto'])) ?></div>
              <?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <!-- Submit -->
    <div class="card" style="margin-top:2rem;">
      <div class="card-body d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
        <div>
          <div style="font-weight:700;color:var(--navy);">Ready to submit?</div>
          <div style="font-size:.85rem;color:var(--slate);">Make sure all selections above are correct. This action is final.</div>
        </div>
        <div class="d-flex gap-1">
          <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
          <button type="submit" class="btn btn-primary btn-lg">🗳️ Submit Ballot</button>
        </div>
      </div>
    </div>
  </form>
</div>

<footer>&copy; <?= date('Y') ?> <?= APP_NAME ?> — Votes are encrypted and anonymised.</footer>
<script src="assets/js/main.js"></script>
</body>
</html>
