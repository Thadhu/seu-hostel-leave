<?php
require __DIR__ . '/../includes/layout.php';
$warden = require_role('warden');

$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) $filter = 'pending';
$q = trim($_GET['q'] ?? '');

$stats = db()->query('SELECT
    (SELECT COUNT(*) FROM leaves WHERE status = "pending") AS pending,
    (SELECT COUNT(*) FROM leaves WHERE status = "approved" AND CURDATE() BETWEEN from_date AND to_date) AS away,
    (SELECT COUNT(*) FROM users WHERE role = "student" AND is_verified = 0) AS unverified')->fetch();

$where = []; $args = [];
if ($filter !== 'all') { $where[] = 'l.status = ?'; $args[] = $filter; }
if ($q !== '') { $where[] = '(u.student_id LIKE ? OR u.full_name LIKE ? OR u.room_no LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sql = 'SELECT l.*, u.student_id, u.full_name, u.phone, u.guardian_phone, u.hostel_block, u.room_no, u.faculty, u.batch
        FROM leaves l JOIN users u ON u.id = l.user_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY (l.status = "pending") DESC, l.from_date ASC, l.id DESC LIMIT 200';
$st = db()->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

page_header('Leave requests', 'requests');
?>
<div class="page-head"><div><h1>Leave requests</h1><p class="muted">Review each request, then approve or reject it with a note.</p></div></div>

<div class="stats">
  <div class="stat s-wait"><strong><?= (int)$stats['pending'] ?></strong><span>waiting for your decision</span></div>
  <div class="stat s-away"><strong><?= (int)$stats['away'] ?></strong><span>students away today</span></div>
  <a class="stat s-id" href="<?= url('warden/students.php') ?>"><strong><?= (int)$stats['unverified'] ?></strong><span>student IDs to verify</span></a>
</div>

<div class="toolbar">
  <nav class="tabs" aria-label="Filter requests">
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $label): ?>
      <a href="?status=<?= $k ?>&q=<?= urlencode($q) ?>" class="tab tab-<?= $k ?> <?= $filter === $k ? 'on' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" class="search">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by ID, name or room" aria-label="Search requests">
    <button class="btn btn-ghost btn-sm">Search</button>
  </form>
</div>

<?php if (!$rows): ?>
  <div class="empty"><h3>No requests here</h3><p><?= $filter === 'pending' ? 'You are all caught up.' : 'Nothing matches this view.' ?></p></div>
<?php endif; ?>

<?php foreach ($rows as $r): $days = days_between($r['from_date'], $r['to_date']); ?>
<article class="req req-<?= e($r['status']) ?>">
  <div class="req-who">
    <span class="avatar"><?= e(initials($r['full_name'])) ?></span>
    <div><strong><?= e($r['full_name']) ?></strong><span><?= e($r['student_id']) ?> | <?= e($r['hostel_block']) ?>, room <?= e($r['room_no']) ?></span></div>
    <span class="badge badge-<?= e($r['status']) ?>"><?= status_label($r['status']) ?></span>
  </div>
  <div class="req-body">
    <div class="req-dates"><b><?= fmt_date($r['from_date']) ?></b> to <b><?= fmt_date($r['to_date']) ?></b> <em><?= $days ?> <?= $days === 1 ? 'day' : 'days' ?></em></div>
    <p class="req-meta"><?= e($r['leave_type']) ?>. Going to <?= e($r['destination']) ?>.</p>
    <p class="req-reason"><?= nl2br(e($r['reason'])) ?></p>
    <p class="req-meta">Student <a href="tel:<?= e($r['contact_during']) ?>"><?= e($r['contact_during']) ?></a> | Guardian <a href="tel:<?= e($r['guardian_phone']) ?>"><?= e($r['guardian_phone']) ?></a> | <?= e($r['faculty']) ?>, <?= e($r['batch']) ?></p>
    <?php if ($r['warden_remark']): ?><p class="pass-remark"><b>Your note:</b> <?= e($r['warden_remark']) ?></p><?php endif; ?>
  </div>
  <div class="req-actions">
    <?php if ($r['status'] === 'pending'): ?>
      <button class="btn btn-ok" data-decide="approve" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['full_name']) ?>">Approve</button>
      <button class="btn btn-bad" data-decide="reject" data-id="<?= (int)$r['id'] ?>" data-name="<?= e($r['full_name']) ?>">Reject</button>
    <?php else: ?>
      <small class="muted"><?= pass_no((int)$r['id']) ?><?= $r['decided_at'] ? '<br>Decided ' . date('j M Y', strtotime($r['decided_at'])) : '' ?></small>
    <?php endif; ?>
  </div>
</article>
<?php endforeach; ?>

<dialog id="decideDialog">
  <form method="post" action="<?= url('warden/action.php') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="leave_id" id="dId">
    <input type="hidden" name="decision" id="dDecision">
    <input type="hidden" name="back" value="<?= e($filter) ?>">
    <h3 id="dTitle"></h3>
    <p class="muted" id="dSub"></p>
    <label class="field"><span id="dLabel">Note to student</span>
      <textarea name="remark" id="dRemark" rows="3" maxlength="255"></textarea></label>
    <div class="form-actions">
      <button type="button" class="btn btn-ghost" data-close>Go back</button>
      <button class="btn" id="dSubmit"></button>
    </div>
  </form>
</dialog>
<?php page_footer();
