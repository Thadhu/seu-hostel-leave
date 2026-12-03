<?php
require __DIR__ . '/../includes/layout.php';
$user = require_role('student');

$types = SPECIAL_MOVEMENT_TYPES;
$old = ['movement_type' => '', 'movement_date' => '', 'movement_time' => '', 'destination' => '', 'reason' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    csrf_verify();
    $st = db()->prepare('UPDATE movement_requests SET status = "cancelled" WHERE id = ? AND user_id = ? AND status = "pending"');
    $st->execute([(int)$_POST['cancel_id'], $user['id']]);
    flash($st->rowCount() ? 'Special-hours request cancelled.' : 'Only pending requests can be cancelled.', $st->rowCount() ? 'ok' : 'warn');
    redirect('student/special_hours.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['is_verified']) {
    csrf_verify();
    foreach ($old as $key => $_) $old[$key] = trim($_POST[$key] ?? '');

    if (!isset($types[$old['movement_type']])) {
        $errors['movement_type'] = 'Choose a movement type.';
    }

    $movementAt = DateTime::createFromFormat('!Y-m-d H:i', $old['movement_date'] . ' ' . $old['movement_time']);
    $dateErrors = DateTime::getLastErrors();
    $validDateInput = preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['movement_date']);
    $validTimeInput = preg_match('/^\d{2}:\d{2}$/', $old['movement_time']);
    if (!$validDateInput || !$validTimeInput || !$movementAt || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
        $errors['movement_date'] = 'Enter a valid date and time.';
    } elseif ($movementAt <= new DateTime()) {
        $errors['movement_date'] = 'The requested movement must be in the future.';
    }

    if (!isset($errors['movement_type']) && $movementAt) {
        $hour = (int)$movementAt->format('G');
        $minute = (int)$movementAt->format('i');
        $isEarly = in_array($old['movement_type'], ['early_departure', 'early_arrival'], true);
        $validTime = $isEarly ? $hour < 6 : ($hour > 19 || ($hour === 19 && $minute > 0));
        if (!$validTime) {
            $errors['movement_time'] = $isEarly
                ? 'Early movement must be before 6:00 a.m.'
                : 'Late movement must be after 7:00 p.m.';
        }
    }

    if (mb_strlen($old['destination']) < 2) $errors['destination'] = 'Enter your destination or where you will be coming from.';
    if (mb_strlen($old['reason']) < 10) $errors['reason'] = 'Give a short reason (at least 10 characters).';

    if (!$errors) {
        $st = db()->prepare('INSERT INTO movement_requests (user_id, movement_type, movement_at, destination, reason) VALUES (?,?,?,?,?)');
        $st->execute([$user['id'], $old['movement_type'], $movementAt->format('Y-m-d H:i:s'), $old['destination'], $old['reason']]);
        flash('Special-hours request sent. The warden will review it soon.');
        redirect('student/special_hours.php?status=pending');
    }
}

$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'pending', 'approved', 'rejected'], true)) $filter = 'all';
$sql = 'SELECT * FROM movement_requests WHERE user_id = ?' . ($filter !== 'all' ? ' AND status = ?' : '') . ' ORDER BY movement_at DESC, id DESC';
$st = db()->prepare($sql);
$st->execute($filter !== 'all' ? [$user['id'], $filter] : [$user['id']]);
$requests = $st->fetchAll();

function movement_status_label(string $status): string {
    return ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'][$status] ?? $status;
}

page_header('Special-hours requests', 'special-hours');
?>
<div class="page-head"><div><h1>Special-hours approval</h1><p class="muted">Request permission for hostel arrival or departure before 6:00 a.m. or after 7:00 p.m.</p></div></div>

<?php if (!$user['is_verified']): ?>
  <div class="note-card warn"><h3>Your student ID is waiting for verification</h3><p>The warden must verify ID <b><?= e($user['student_id']) ?></b> before you can request special-hours approval.</p></div>
<?php else: ?>
  <form method="post" class="card form-card movement-form" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
      <label class="field span-2">Movement type
        <select name="movement_type" required>
          <option value="">Choose a request</option>
          <?php foreach ($types as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $old['movement_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['movement_type'])): ?><span class="err"><?= e($errors['movement_type']) ?></span><?php endif; ?>
      </label>
      <label class="field">Date<input type="date" name="movement_date" value="<?= e($old['movement_date']) ?>" min="<?= date('Y-m-d') ?>" required>
        <?php if (isset($errors['movement_date'])): ?><span class="err"><?= e($errors['movement_date']) ?></span><?php endif; ?>
      </label>
      <label class="field">Time<input type="time" name="movement_time" value="<?= e($old['movement_time']) ?>" required>
        <?php if (isset($errors['movement_time'])): ?><span class="err"><?= e($errors['movement_time']) ?></span><?php endif; ?>
      </label>
      <label class="field span-2">Destination / where are you coming from?
        <input name="destination" value="<?= e($old['destination']) ?>" maxlength="150" required>
        <?php if (isset($errors['destination'])): ?><span class="err"><?= e($errors['destination']) ?></span><?php endif; ?>
      </label>
      <label class="field span-2">Reason
        <textarea name="reason" rows="4" maxlength="500" required><?= e($old['reason']) ?></textarea>
        <?php if (isset($errors['reason'])): ?><span class="err"><?= e($errors['reason']) ?></span><?php endif; ?>
      </label>
    </div>
    <div class="form-actions"><button class="btn btn-primary">Send approval request</button></div>
  </form>
<?php endif; ?>

<div class="section-head"><h2>My special-hours requests</h2></div>
<nav class="tabs" aria-label="Filter special-hours requests">
  <?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label): ?>
    <a href="?status=<?= $key ?>" class="tab tab-<?= $key ?> <?= $filter === $key ? 'on' : '' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$requests): ?>
  <div class="empty"><h3>No special-hours requests</h3><p>Your submitted requests and decisions will appear here.</p></div>
<?php else: foreach ($requests as $request): ?>
  <article class="movement-card movement-<?= e($request['status']) ?>">
    <div class="movement-content">
      <div class="movement-title"><h3><?= e(SPECIAL_MOVEMENT_TYPES[$request['movement_type']]) ?></h3><span class="badge badge-<?= e($request['status']) ?>"><?= e(movement_status_label($request['status'])) ?></span></div>
      <p class="movement-date"><?= e(date('D, j M Y \a\t g:i a', strtotime($request['movement_at']))) ?></p>
      <p class="req-meta"><?= e($request['destination']) ?></p>
      <p class="req-reason"><?= nl2br(e($request['reason'])) ?></p>
      <?php if ($request['warden_remark']): ?><p class="pass-remark"><b>Warden's note:</b> <?= e($request['warden_remark']) ?></p><?php endif; ?>
    </div>
    <div class="movement-actions">
      <?php if ($request['status'] === 'pending'): ?>
        <form method="post" data-confirm="Cancel this special-hours request?">
          <?= csrf_field() ?><input type="hidden" name="cancel_id" value="<?= (int)$request['id'] ?>">
          <button class="btn btn-ghost btn-sm">Cancel request</button>
        </form>
      <?php endif; ?>
      <small class="muted">Request #<?= (int)$request['id'] ?></small>
    </div>
  </article>
<?php endforeach; endif; ?>
<?php page_footer();
