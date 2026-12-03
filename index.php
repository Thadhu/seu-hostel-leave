<?php
require __DIR__ . '/includes/layout.php';
if (current_user()) redirect_home();
page_header('Welcome', '', 'landing', false);
?>
<section class="hero">
  <div class="sun" aria-hidden="true"></div>
  <div class="hero-in">
    <div class="hero-copy">
      <h1>Going home? Get your leave approved before you pack.</h1>
      <p>Apply from your phone for leave or request approval for an early arrival or departure before 6 a.m. or a late one after 7 p.m.</p>
      <div class="hero-cta">
        <a class="btn btn-sun" href="<?= url('signup.php') ?>">Create student account</a>
        <a class="btn btn-line" href="<?= url('login.php') ?>">I already have an account</a>
      </div>
    </div>
    <div class="ticket-wrap" aria-hidden="true">
      <article class="pass pass-approved demo">
        <div class="pass-main">
          <div class="pass-top"><span class="pass-type">Home visit</span><span class="pass-no">GP-00128</span></div>
          <div class="pass-dates">
            <div><small>Leaves</small><strong>Fri, 11 Dec 2026</strong></div>
            <span class="pass-line"></span>
            <div><small>Returns</small><strong>Mon, 14 Dec 2026</strong></div>
            <span class="pass-days">4 days</span>
          </div>
          <p class="pass-dest">Going to <b>Kandy</b>. Sample pass.</p>
        </div>
        <div class="pass-stub"><span class="stamp">Approved</span><small>Show at the gate</small></div>
      </article>
    </div>
  </div>
  <svg class="waves" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true"><path fill="#E8F3F3" d="M0 70c120-40 240-40 360 0s240 40 360 0 240-40 360 0 240 40 360 0v50H0z"/></svg>
</section>

<section class="wrap steps">
  <h2>How it works</h2>
  <ol class="step-list">
    <li><b>1</b><div><h3>Sign up with your student ID</h3><p>Use your university ID number. The warden checks it once, then you are verified.</p></div></li>
    <li><b>2</b><div><h3>Send your request</h3><p>Apply for leave, or request warden approval for a special-hours arrival or departure. Include the time and reason.</p></div></li>
    <li><b>3</b><div><h3>Show your approved pass</h3><p>Track the status under My leaves. Print or show the pass at the hostel gate.</p></div></li>
  </ol>
  <div class="note-card">
    <h3>Good to know</h3>
    <ul>
      <li>One request can cover up to <?= MAX_LEAVE_DAYS ?> days.</li>
      <li>You cannot request dates that overlap a pending or approved leave.</li>
      <li>Special-hours movement requests must be made before 6:00 a.m. or after 7:00 p.m. and approved by the warden.</li>
      <li>You can cancel a request while it is still pending.</li>
    </ul>
  </div>
</section>
<?php page_footer();
