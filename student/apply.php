<?php
require __DIR__ . '/../includes/layout.php';
$user = require_role('student');

$errors = [];
$old = ['leave_type' => '', 'from_date' => '', 'to_date' => '', 'destination' => '', 'contact_during' => $user['phone'], 'reason' => ''];

if ($user['is_verified'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');

    $from = DateTime::createFromFormat('!Y-m-d', $old['from_date']);
    $to   = DateTime::createFromFormat('!Y-m-d', $old['to_date']);
    $today = new DateTime('today');

    if (!in_array($old['leave_type'], LEAVE_TYPES, true)) $errors['leave_type'] = 'Choose a leave type.';
    if (!$from)                       $errors['from_date'] = 'Pick the date you leave.';
    elseif ($from < $today)           $errors['from_date'] = 'The leave date cannot be in the past.';
    if (!$to)                         $errors['to_date'] = 'Pick the date you return.';
    elseif ($from && $to < $from)     $errors['to_date'] = 'The return date must be on or after the leave date.';
    elseif ($from && $to && days_between($old['from_date'], $old['to_date']) > MAX_LEAVE_DAYS)
                                      $errors['to_date'] = 'One request can cover at most ' . MAX_LEAVE_DAYS . ' days.';
    if (mb_strlen($old['destination']) < 3) $errors['destination'] = 'Say where you will stay.';
    if (!preg_match('/^\+?[0-9 \-]{9,15}$/', $old['contact_during'])) $errors['contact_during'] = 'Enter a valid phone number.';
    if (mb_strlen($old['reason']) < 10) $errors['reason'] = 'Give a short reason (at least 10 characters).';

    if (!$errors) {
        $st = db()->prepare('SELECT COUNT(*) FROM leaves WHERE user_id = ? AND status IN ("pending","approved") AND from_date <= ? AND to_date >= ?');
        $st->execute([$user['id'], $old['to_date'], $old['from_date']]);
        if ($st->fetchColumn() > 0) $errors['from_date'] = 'These dates overlap a leave you already requested.';
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO leaves (user_id, leave_type, from_date, to_date, destination, contact_during, reason) VALUES (?,?,?,?,?,?,?)');
        $st->execute([$user['id'], $old['leave_type'], $old['from_date'], $old['to_date'], $old['destination'], $old['contact_during'], $old['reason']]);
        flash('Leave request sent. The warden will review it soon.');
        redirect('student/my_leaves.php?status=pending');
    }
}

function fe(array $errors, string $k): string { return isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : ''; }

page_header('Apply for leave', 'apply');
?>
<div class="page-head"><h1>Apply for leave</h1><p class="muted">Staying in <?= e($user['hostel_block']) ?>, room <?= e($user['room_no']) ?>.</p></div>

<?php if (!$user['is_verified']): ?>
  <div class="note-card warn">
    <h3>Your student ID is waiting for verification</h3>
    <p>The warden needs to confirm ID <b><?= e($user['student_id']) ?></b> before you can apply. Check back soon, or visit the hostel office with your student card to speed it up.</p>
  </div>
<?php else: ?>
<form method="post" class="card form-card" novalidate>
  <?= csrf_field() ?>
  <div class="grid-2">
    <label class="field span-2">Leave type
      <select name="leave_type" required><option value="">Choose a type</option>
        <?php foreach (LEAVE_TYPES as $t): ?><option <?= $old['leave_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select><?= fe($errors, 'leave_type') ?></label>
    <label class="field">From date<input type="date" id="from_date" name="from_date" value="<?= e($old['from_date']) ?>" min="<?= date('Y-m-d') ?>" required><?= fe($errors, 'from_date') ?></label>
    <label class="field">To date (return)<input type="date" id="to_date" name="to_date" value="<?= e($old['to_date']) ?>" min="<?= date('Y-m-d') ?>" required><?= fe($errors, 'to_date') ?></label>
    <p class="day-count span-2" id="dayCount" aria-live="polite"></p>
    <label class="field">Where will you stay?<input name="destination" value="<?= e($old['destination']) ?>" placeholder="Home town or hospital name" required><?= fe($errors, 'destination') ?></label>
    <label class="field">Phone during leave<input type="tel" name="contact_during" value="<?= e($old['contact_during']) ?>" required><?= fe($errors, 'contact_during') ?></label>
    <label class="field span-2">Reason
      <textarea name="reason" rows="4" maxlength="500" id="reason" required><?= e($old['reason']) ?></textarea>
      <span class="hint"><span id="reasonCount">0</span> / 500</span><?= fe($errors, 'reason') ?></label>
  </div>
  <div class="form-actions">
    <a class="btn btn-ghost" href="<?= url('student/my_leaves.php') ?>">Back to my leaves</a>
    <button class="btn btn-primary">Send request</button>
  </div>
</form>
<?php endif; ?>
<?php page_footer();
