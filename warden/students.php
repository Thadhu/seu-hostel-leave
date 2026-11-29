<?php
require __DIR__ . '/../includes/layout.php';
$warden = require_role('warden');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $verify = ($_POST['do'] ?? '') === 'verify';
    $st = db()->prepare('UPDATE users SET is_verified = ?, verified_by = ?, verified_at = ' . ($verify ? 'NOW()' : 'NULL') . ' WHERE id = ? AND role = "student"');
    $st->execute([$verify ? 1 : 0, $verify ? $warden['id'] : null, (int)($_POST['id'] ?? 0)]);
    flash($verify ? 'Student ID verified.' : 'Verification removed.');
    redirect('warden/students.php?status=' . urlencode($_POST['back'] ?? 'unverified'));
}

$filter = $_GET['status'] ?? 'unverified';
if (!in_array($filter, ['unverified', 'verified', 'all'], true)) $filter = 'unverified';
$q = trim($_GET['q'] ?? '');

$where = ['role = "student"']; $args = [];
if ($filter === 'unverified') $where[] = 'is_verified = 0';
if ($filter === 'verified')   $where[] = 'is_verified = 1';
if ($q !== '') { $where[] = '(student_id LIKE ? OR full_name LIKE ? OR room_no LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$st = db()->prepare('SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY is_verified ASC, created_at DESC LIMIT 300');
$st->execute($args);
$rows = $st->fetchAll();

page_header('Students', 'students');
?>
<div class="page-head"><div><h1>Students</h1><p class="muted">Check each student ID against the hostel register, then verify the account.</p></div></div>

<div class="toolbar">
  <nav class="tabs" aria-label="Filter students">
    <?php foreach (['unverified' => 'To verify', 'verified' => 'Verified', 'all' => 'All'] as $k => $label): ?>
      <a href="?status=<?= $k ?>&q=<?= urlencode($q) ?>" class="tab <?= $filter === $k ? 'on' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" class="search">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by ID, name or room" aria-label="Search students">
    <button class="btn btn-ghost btn-sm">Search</button>
  </form>
</div>

<?php if (!$rows): ?>
  <div class="empty"><h3>No students here</h3><p><?= $filter === 'unverified' ? 'Every registered student is verified.' : 'Nothing matches this view.' ?></p></div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Student ID</th><th>Name</th><th>Faculty and batch</th><th>Room</th><th>Phones</th><th>Registered</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td data-label="Student ID"><b><?= e($r['student_id']) ?></b><br><span class="badge badge-<?= $r['is_verified'] ? 'approved' : 'pending' ?>"><?= $r['is_verified'] ? 'Verified' : 'Not verified' ?></span></td>
      <td data-label="Name"><?= e($r['full_name']) ?><br><small class="muted"><?= e($r['email']) ?></small></td>
      <td data-label="Faculty"><?= e($r['faculty']) ?><br><small class="muted"><?= e($r['batch']) ?></small></td>
      <td data-label="Room"><?= e($r['hostel_block']) ?><br><small class="muted">Room <?= e($r['room_no']) ?></small></td>
      <td data-label="Phones"><?= e($r['phone']) ?><br><small class="muted">Guardian <?= e($r['guardian_phone']) ?></small></td>
      <td data-label="Registered"><?= date('j M Y', strtotime($r['created_at'])) ?></td>
      <td>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($filter) ?>">
          <?php if ($r['is_verified']): ?>
            <button class="btn btn-ghost btn-sm" name="do" value="unverify" data-confirm-btn="Remove verification for <?= e($r['student_id']) ?>?">Remove</button>
          <?php else: ?>
            <button class="btn btn-ok btn-sm" name="do" value="verify">Verify ID</button>
          <?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php page_footer();
