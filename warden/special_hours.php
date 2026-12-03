<?php
require __DIR__ . '/../includes/layout.php';
require_role('warden');

$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) $filter = 'pending';
$where = $filter === 'all' ? '' : ' WHERE m.status = ?';
$sql = 'SELECT m.*, u.student_id, u.full_name, u.phone, u.guardian_phone, u.hostel_block, u.room_no, u.faculty, u.batch
        FROM movement_requests m JOIN users u ON u.id = m.user_id'
     . $where . ' ORDER BY (m.status = "pending") DESC, m.movement_at ASC, m.id DESC LIMIT 200';
$st = db()->prepare($sql);
$st->execute($filter === 'all' ? [] : [$filter]);
$requests = $st->fetchAll();

page_header('Special-hours requests', 'special-hours');
?>
<div class="page-head"><div><h1>Special-hours requests</h1><p class="muted">Review hostel arrivals and departures before 6:00 a.m. or after 7:00 p.m.</p></div></div>
<nav class="tabs" aria-label="Filter special-hours requests">
  <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
    <a href="?status=<?= $key ?>" class="tab tab-<?= $key ?> <?= $filter === $key ? 'on' : '' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$requests): ?>
  <div class="empty"><h3>No requests here</h3><p><?= $filter === 'pending' ? 'You are all caught up.' : 'Nothing matches this view.' ?></p></div>
<?php else: foreach ($requests as $request): ?>
  <article class="req req-<?= e($request['status']) ?> movement-req">
    <div class="req-who">
      <span class="avatar"><?= e(initials($request['full_name'])) ?></span>
      <div><strong><?= e($request['full_name']) ?></strong><span><?= e($request['student_id']) ?> | <?= e($request['hostel_block']) ?>, room <?= e($request['room_no']) ?></span></div>
      <span class="badge badge-<?= e($request['status']) ?>"><?= e(ucfirst($request['status'])) ?></span>
    </div>
    <div class="req-body">
      <div class="req-dates"><?= e(SPECIAL_MOVEMENT_TYPES[$request['movement_type']]) ?>: <b><?= e(date('D, j M Y \a\t g:i a', strtotime($request['movement_at']))) ?></b></div>
      <p class="req-meta"><?= e($request['destination']) ?></p>
      <p class="req-reason"><?= nl2br(e($request['reason'])) ?></p>
      <p class="req-meta">Student <a href="tel:<?= e($request['phone']) ?>"><?= e($request['phone']) ?></a> | Guardian <a href="tel:<?= e($request['guardian_phone']) ?>"><?= e($request['guardian_phone']) ?></a> | <?= e($request['faculty']) ?>, <?= e($request['batch']) ?></p>
      <?php if ($request['warden_remark']): ?><p class="pass-remark"><b>Your note:</b> <?= e($request['warden_remark']) ?></p><?php endif; ?>
    </div>
    <div class="req-actions">
      <?php if ($request['status'] === 'pending'): ?>
        <button class="btn btn-ok" data-decide="approve" data-id="<?= (int)$request['id'] ?>" data-name="<?= e($request['full_name']) ?>">Approve</button>
        <button class="btn btn-bad" data-decide="reject" data-id="<?= (int)$request['id'] ?>" data-name="<?= e($request['full_name']) ?>">Reject</button>
      <?php else: ?>
        <small class="muted">Request #<?= (int)$request['id'] ?><?= $request['decided_at'] ? '<br>Decided ' . date('j M Y', strtotime($request['decided_at'])) : '' ?></small>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; endif; ?>
<dialog id="decideDialog">
  <form method="post" action="<?= url('warden/movement_action.php') ?>" data-request-label="special-hours request">
    <?= csrf_field() ?>
    <input type="hidden" name="request_id" id="dId">
    <input type="hidden" name="decision" id="dDecision">
    <input type="hidden" name="back" value="<?= e($filter) ?>">
    <h3 id="dTitle"></h3>
    <p class="muted" id="dSub"></p>
    <label class="field"><span id="dLabel">Note to student</span><textarea name="remark" id="dRemark" rows="3" maxlength="255"></textarea></label>
    <div class="form-actions"><button type="button" class="btn btn-ghost" data-close>Go back</button><button class="btn" id="dSubmit"></button></div>
  </form>
</dialog>
<?php page_footer();
