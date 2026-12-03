<?php
require_once __DIR__ . '/../config.php';

function pass_no(int $id): string { return 'GP-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT); }
function fmt_date(string $d): string { return date('D, j M Y', strtotime($d)); }
function days_between(string $a, string $b): int { return (int)((strtotime($b) - strtotime($a)) / 86400) + 1; }
function status_label(string $s): string { return ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'][$s] ?? $s; }
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(count($p) > 1 ? end($p) : '', 0, 1));
}

function page_header(string $title, string $active = '', string $bodyClass = '', bool $wrap = true): void {
    $user  = current_user();
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | SEU Hostel Leave</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<header class="topbar">
  <a class="brand" href="<?= url('index.php') ?>">
    <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><circle cx="17" cy="17" r="17" fill="#FFB020"/><path d="M5 22c4-4 7-4 12 0s8 4 12 0v7H5z" fill="#0B1F33"/><path d="M11 14a6 6 0 0 1 12 0z" fill="#0B1F33"/></svg>
    <span>SEU Hostel Leave</span>
  </a>
  <nav class="nav" aria-label="Main">
    <?php if ($user && $user['role'] === 'student'): ?>
      <a href="<?= url('student/my_leaves.php') ?>" class="<?= $active === 'leaves' ? 'on' : '' ?>">My leaves</a>
      <a href="<?= url('student/apply.php') ?>" class="<?= $active === 'apply' ? 'on' : '' ?>">Apply for leave</a>
      <a href="<?= url('student/special_hours.php') ?>" class="<?= $active === 'special-hours' ? 'on' : '' ?>">Special hours</a>
    <?php elseif ($user): ?>
      <a href="<?= url('warden/index.php') ?>" class="<?= $active === 'requests' ? 'on' : '' ?>">Leave requests</a>
      <a href="<?= url('warden/special_hours.php') ?>" class="<?= $active === 'special-hours' ? 'on' : '' ?>">Special hours</a>
      <a href="<?= url('warden/students.php') ?>" class="<?= $active === 'students' ? 'on' : '' ?>">Students</a>
    <?php endif; ?>
  </nav>
  <div class="who">
    <?php if ($user): ?>
      <span class="chip"><b><?= e($user['full_name']) ?></b><small><?= e($user['student_id']) ?></small></span>
      <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Log out</button></form>
    <?php else: ?>
      <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Log in</a>
      <a class="btn btn-sun btn-sm" href="<?= url('signup.php') ?>">Sign up</a>
    <?php endif; ?>
  </div>
</header>
<main<?= $wrap ? ' class="wrap"' : '' ?>>
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif;
}

function page_footer(): void { ?>
</main>
<footer class="foot">
  <span>South Eastern University hostel office</span>
  <span>Leave requests are reviewed by the hostel warden.</span>
</footer>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
<?php }

function render_pass(array $l): void {
    $days = days_between($l['from_date'], $l['to_date']);
    ?>
<article class="pass pass-<?= e($l['status']) ?>">
  <div class="pass-main">
    <div class="pass-top"><span class="pass-type"><?= e($l['leave_type']) ?></span><span class="pass-no"><?= pass_no((int)$l['id']) ?></span></div>
    <div class="pass-dates">
      <div><small>Leaves</small><strong><?= fmt_date($l['from_date']) ?></strong></div>
      <span class="pass-line" aria-hidden="true"></span>
      <div><small>Returns</small><strong><?= fmt_date($l['to_date']) ?></strong></div>
      <span class="pass-days"><?= $days ?> <?= $days === 1 ? 'day' : 'days' ?></span>
    </div>
    <p class="pass-dest">Going to <b><?= e($l['destination']) ?></b>. Reachable on <b><?= e($l['contact_during']) ?></b>.</p>
    <p class="pass-reason"><?= nl2br(e($l['reason'])) ?></p>
    <?php if (!empty($l['warden_remark'])): ?>
      <p class="pass-remark"><b>Warden's note:</b> <?= e($l['warden_remark']) ?></p>
    <?php endif; ?>
    <div class="pass-actions">
      <?php if ($l['status'] === 'pending'): ?>
        <form method="post" action="<?= url('student/cancel.php') ?>" data-confirm="Cancel this leave request?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="btn btn-ghost btn-sm">Cancel request</button>
        </form>
      <?php elseif ($l['status'] === 'approved'): ?>
        <button type="button" class="btn btn-ghost btn-sm" data-print>Print gate pass</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="pass-stub">
    <span class="stamp"><?= status_label($l['status']) ?></span>
    <small>Applied <?= date('j M Y', strtotime($l['created_at'])) ?></small>
    <?php if ($l['decided_at']): ?><small>Decided <?= date('j M Y', strtotime($l['decided_at'])) ?></small><?php endif; ?>
  </div>
</article>
<?php }
