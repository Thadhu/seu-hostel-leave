<?php
require __DIR__ . '/../includes/layout.php';
$user = require_role('student');

$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'pending', 'approved', 'rejected'], true)) $filter = 'all';

$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$st = db()->prepare('SELECT status, COUNT(*) c FROM leaves WHERE user_id = ? GROUP BY status');
$st->execute([$user['id']]);
foreach ($st->fetchAll() as $r) { if (isset($counts[$r['status']])) $counts[$r['status']] = (int)$r['c']; $counts['all'] += (int)$r['c']; }

$sql = 'SELECT * FROM leaves WHERE user_id = ?' . ($filter !== 'all' ? ' AND status = ?' : '') . ' ORDER BY from_date DESC, id DESC';
$st = db()->prepare($sql);
$st->execute($filter !== 'all' ? [$user['id'], $filter] : [$user['id']]);
$leaves = $st->fetchAll();

page_header('My leaves', 'leaves');
?>
<div class="page-head">
  <div><h1>My leaves</h1><p class="muted"><?= e($user['full_name']) ?>, <?= e($user['hostel_block']) ?>, room <?= e($user['room_no']) ?></p></div>
  <?php if ($user['is_verified']): ?><a class="btn btn-primary" href="<?= url('student/apply.php') ?>">Apply for leave</a><?php endif; ?>
</div>

<?php if (!$user['is_verified']): ?>
  <div class="note-card warn">
    <h3>Waiting for ID verification</h3>
    <p>The warden has not yet confirmed student ID <b><?= e($user['student_id']) ?></b>. You can apply for leave as soon as it is verified.</p>
  </div>
<?php endif; ?>

<nav class="tabs" aria-label="Filter leaves">
  <?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $label): ?>
    <a href="?status=<?= $k ?>" class="tab tab-<?= $k ?> <?= $filter === $k ? 'on' : '' ?>"><?= $label ?> <span><?= $counts[$k] ?></span></a>
  <?php endforeach; ?>
</nav>

<?php if (!$leaves): ?>
  <div class="empty">
    <h3><?= $filter === 'all' ? 'No leave requests yet' : 'Nothing under ' . e(ucfirst($filter)) ?></h3>
    <p><?= $filter === 'all' ? 'When you apply, your requests and gate passes will appear here.' : 'Try another tab to see your other requests.' ?></p>
  </div>
<?php else: foreach ($leaves as $l) render_pass($l); endif; ?>
<?php page_footer();
