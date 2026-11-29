<?php
require __DIR__ . '/includes/layout.php';
if (current_user()) redirect_home();

$errors = [];
$old = array_fill_keys(['full_name','student_id','faculty','batch','hostel_block','room_no','phone','guardian_phone','email'], '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
    $old['student_id'] = strtoupper($old['student_id']);
    $old['email']      = strtolower($old['email']);
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (mb_strlen($old['full_name']) < 3)                          $errors['full_name'] = 'Enter your full name.';
    if (!preg_match(STUDENT_ID_PATTERN, $old['student_id']))      $errors['student_id'] = 'Enter your university ID number exactly as on your student card.';
    if (!in_array($old['faculty'], FACULTIES, true))              $errors['faculty'] = 'Choose your faculty.';
    if ($old['batch'] === '')                                     $errors['batch'] = 'Enter your batch or year.';
    if (!in_array($old['hostel_block'], HOSTEL_BLOCKS, true))     $errors['hostel_block'] = 'Choose your hostel block.';
    if ($old['room_no'] === '')                                   $errors['room_no'] = 'Enter your room number.';
    if (!preg_match('/^\+?[0-9 \-]{9,15}$/', $old['phone']))      $errors['phone'] = 'Enter a valid phone number.';
    if (!preg_match('/^\+?[0-9 \-]{9,15}$/', $old['guardian_phone'])) $errors['guardian_phone'] = 'Enter your parent or guardian phone number.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))        $errors['email'] = 'Enter a valid email address.';
    if (strlen($password) < 8)                                    $errors['password'] = 'Use at least 8 characters.';
    elseif ($password !== $confirm)                               $errors['confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $st = db()->prepare('SELECT student_id, email FROM users WHERE student_id = ? OR email = ?');
        $st->execute([$old['student_id'], $old['email']]);
        foreach ($st->fetchAll() as $row) {
            if ($row['student_id'] === $old['student_id']) $errors['student_id'] = 'This student ID already has an account. Log in instead.';
            if ($row['email'] === $old['email'])           $errors['email'] = 'This email is already registered.';
        }
    }

    if (!$errors) {
        $st = db()->prepare('INSERT INTO users (role, student_id, full_name, email, phone, guardian_phone, faculty, batch, hostel_block, room_no, password_hash)
                             VALUES ("student", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$old['student_id'], $old['full_name'], $old['email'], $old['phone'], $old['guardian_phone'],
                      $old['faculty'], $old['batch'], $old['hostel_block'], $old['room_no'], password_hash($password, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('Account created. The warden will verify your student ID, then you can apply for leave.');
        redirect('student/my_leaves.php');
    }
}

function fe(array $errors, string $k): string { return isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : ''; }

page_header('Create account', '', 'auth');
?>
<div class="auth-card wide">
  <h1>Create your student account</h1>
  <p class="muted">Your student ID is how the warden confirms you live in the hostel. Enter it exactly as printed on your student card.</p>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <fieldset>
      <legend>Verify who you are</legend>
      <div class="grid-2">
        <label class="field">Full name<input name="full_name" value="<?= e($old['full_name']) ?>" autocomplete="name" required><?= fe($errors, 'full_name') ?></label>
        <label class="field">Student ID number<input name="student_id" value="<?= e($old['student_id']) ?>" data-upper placeholder="SEU/IS/21/ICT/045" required><?= fe($errors, 'student_id') ?></label>
        <label class="field">Faculty
          <select name="faculty" required><option value="">Choose faculty</option>
            <?php foreach (FACULTIES as $f): ?><option <?= $old['faculty'] === $f ? 'selected' : '' ?>><?= e($f) ?></option><?php endforeach; ?>
          </select><?= fe($errors, 'faculty') ?></label>
        <label class="field">Batch or year<input name="batch" value="<?= e($old['batch']) ?>" placeholder="2021/2022 or Year 3" required><?= fe($errors, 'batch') ?></label>
      </div>
    </fieldset>
    <fieldset>
      <legend>Where you stay</legend>
      <div class="grid-2">
        <label class="field">Hostel block
          <select name="hostel_block" required><option value="">Choose block</option>
            <?php foreach (HOSTEL_BLOCKS as $b): ?><option <?= $old['hostel_block'] === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
          </select><?= fe($errors, 'hostel_block') ?></label>
        <label class="field">Room number<input name="room_no" value="<?= e($old['room_no']) ?>" required><?= fe($errors, 'room_no') ?></label>
      </div>
    </fieldset>
    <fieldset>
      <legend>How to reach you</legend>
      <div class="grid-2">
        <label class="field">Your phone<input type="tel" name="phone" value="<?= e($old['phone']) ?>" required><?= fe($errors, 'phone') ?></label>
        <label class="field">Parent or guardian phone<input type="tel" name="guardian_phone" value="<?= e($old['guardian_phone']) ?>" required><?= fe($errors, 'guardian_phone') ?></label>
        <label class="field span-2">Email<input type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required><?= fe($errors, 'email') ?></label>
      </div>
    </fieldset>
    <fieldset>
      <legend>Set a password</legend>
      <div class="grid-2">
        <label class="field">Password<span class="pw"><input type="password" name="password" autocomplete="new-password" required><button type="button" data-toggle-pass>Show</button></span><?= fe($errors, 'password') ?></label>
        <label class="field">Confirm password<input type="password" name="confirm" autocomplete="new-password" required><?= fe($errors, 'confirm') ?></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block">Create account</button>
  </form>
  <p class="muted center">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
</div>
<?php page_footer();
