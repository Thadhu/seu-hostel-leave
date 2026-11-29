<?php
require __DIR__ . '/includes/layout.php';
if (current_user()) redirect_home();

$error = '';
$loginId = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $loginId  = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Too many wrong attempts. Wait a minute and try again.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE student_id = ? OR email = ? LIMIT 1');
        $st->execute([strtoupper($loginId), strtolower($loginId)]);
        $u = $st->fetch();
        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            redirect($u['role'] === 'warden' ? 'warden/index.php' : 'student/my_leaves.php');
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Student ID or password is incorrect.';
    }
}

page_header('Log in', '', 'auth');
?>
<div class="auth-card">
  <h1>Welcome back</h1>
  <p class="muted">Log in with your student ID number or email. Wardens use the same page.</p>
  <?php if ($error): ?><div class="alert alert-err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label class="field">Student ID or email
      <input name="login_id" value="<?= e($loginId) ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">Password
      <span class="pw"><input type="password" name="password" autocomplete="current-password" required><button type="button" data-toggle-pass>Show</button></span>
    </label>
    <button class="btn btn-primary btn-block">Log in</button>
  </form>
  <p class="muted center">New here? <a href="<?= url('signup.php') ?>">Create a student account</a></p>
</div>
<?php page_footer();
