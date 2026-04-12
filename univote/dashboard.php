<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession(); requireLogin();
if ($_SESSION['role']!=='voter') redirect(APP_URL.'/admin/index.php');
syncElectionStatuses();
$db=getDB(); $userId=(int)$_SESSION['user_id'];
$active=getElections('active'); $pending=getElections('pending'); $closed=getElections('closed');
$votedStmt=$db->prepare('SELECT election_id FROM voter_registry WHERE user_id=?'); $votedStmt->execute([$userId]);
$votedIds=array_column($votedStmt->fetchAll(),'election_id');
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard – <?=APP_NAME?></title><link rel="stylesheet" href="assets/css/style.css"></head>
<body>
<nav class="navbar"><div class="navbar-brand"><div class="brand-icon">🛡️</div><div><?=APP_NAME?><span class="brand-sub"><?=APP_TAGLINE?></span></div></div>
<ul class="navbar-nav"><li><span class="navbar-user">👤 <?=clean($_SESSION['full_name'])?></span></li><li><a href="results.php" class="nav-link">📊 Results</a></li><li><a href="logout.php" class="nav-link nav-danger">Sign Out</a></li></ul></nav>
<div class="container page-body">
<?php renderFlash();?>
<div style="margin-bottom:2rem;"><h1>Welcome, <?=clean(explode(' ',$_SESSION['full_name'])[0])?> 👋</h1><p>Participate in your university elections securely and transparently.</p></div>
<div class="stats-grid">
  <div class="stat-card"><div class="stat-icon teal">🗳️</div><div><div class="stat-val"><?=count($active)?></div><div class="stat-label">Active Elections</div></div></div>
  <div class="stat-card"><div class="stat-icon amber">⏳</div><div><div class="stat-val"><?=count($pending)?></div><div class="stat-label">Upcoming</div></div></div>
  <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-val"><?=count($votedIds)?></div><div class="stat-label">Elections Voted</div></div></div>
  <div class="stat-card"><div class="stat-icon navy">📋</div><div><div class="stat-val"><?=count($active)+count($pending)+count($closed)?></div><div class="stat-label">Total Elections</div></div></div>
</div>
<h3 style="margin-bottom:1rem;">🟢 Active Elections</h3>
<?php if(empty($active)):?><div class="card mb-3"><div class="card-body empty-state"><div class="empty-icon">🗳️</div><h4>No Active Elections</h4><p>There are no elections open right now. Check back soon.</p></div></div>
<?php else:?><div class="elections-grid mb-3"><?php foreach($active as $el):$voted=in_array($el['id'],$votedIds);?>
  <div class="election-card"><div class="election-card-top"><h3><?=clean($el['title'])?></h3><?=statusBadge($el['status'])?></div>
  <div class="election-card-body"><div class="election-meta">
    <div class="election-meta-item">📅 Closes: <?=date('M d, Y g:i A',strtotime($el['end_time']))?></div>
    <div class="election-meta-item">👥 <?=getTotalVoters((int)$el['id'])?> votes cast</div>
    <?php if(!$voted):?><div class="election-meta-item" style="color:var(--danger);">⏱ <span class="countdown" data-end="<?=$el['end_time']?>">...</span></div><?php endif;?>
  </div></div>
  <div class="election-card-footer"><?php if($voted):?><div class="alert alert-success" style="margin:0;padding:.5rem .8rem;font-size:.85rem;"><span class="alert-icon">✓</span>You have voted.</div>
  <?php else:?><a href="vote.php?id=<?=$el['id']?>" class="btn btn-primary btn-block">Cast Your Vote →</a><?php endif;?></div></div>
<?php endforeach;?></div><?php endif;?>
<?php if(!empty($pending)):?><h3 style="margin-bottom:1rem;">⏳ Upcoming Elections</h3><div class="elections-grid mb-3"><?php foreach($pending as $el):?>
  <div class="election-card"><div class="election-card-top"><h3><?=clean($el['title'])?></h3><?=statusBadge($el['status'])?></div>
  <div class="election-card-body"><div class="election-meta"><div class="election-meta-item">📅 Opens: <?=date('M d, Y g:i A',strtotime($el['start_time']))?></div></div></div>
  <div class="election-card-footer"><span class="text-muted">Voting not yet open</span></div></div>
<?php endforeach;?></div><?php endif;?>
<?php if(!empty($closed)):?><h3 style="margin-bottom:1rem;">🔒 Past Elections</h3><div class="elections-grid"><?php foreach($closed as $el):$voted=in_array($el['id'],$votedIds);?>
  <div class="election-card"><div class="election-card-top"><h3><?=clean($el['title'])?></h3><?=statusBadge($el['status'])?></div>
  <div class="election-card-body"><div class="election-meta"><div class="election-meta-item">📅 Ended: <?=date('M d, Y',strtotime($el['end_time']))?></div><div class="election-meta-item">👥 <?=getTotalVoters((int)$el['id'])?> total votes</div></div></div>
  <div class="election-card-footer d-flex gap-1"><a href="results.php?id=<?=$el['id']?>" class="btn btn-outline btn-sm">📊 Results</a><?php if($voted):?><span class="badge badge-success" style="align-self:center;">Voted ✓</span><?php endif;?></div></div>
<?php endforeach;?></div><?php endif;?>
</div>
<footer>&copy; <?=date('Y')?> <?=APP_NAME?> — Secure University Elections</footer>
<script src="assets/js/main.js"></script></body></html>
