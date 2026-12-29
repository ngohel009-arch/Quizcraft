</main>
<?php
// Visitor counter (cached per request in track_visit)
$totalVisits = 0;
$uniqueVisits = 0;
$studentVisits = 0;
$teacherVisits = 0;
$adminVisits = 0;
try {
    if (isset($conn) && function_exists('track_visit')) {
        [$totalVisits, $uniqueVisits, $studentVisits, $teacherVisits, $adminVisits] = track_visit($conn);
    }
} catch (Throwable $e) {
    // ignore counter errors
}
?>
<!-- Glassmorphic Global Footer -->
<footer class="qc-footer mt-5 pt-5 pb-4 border-top">
  <div class="container">
    <div class="row g-4 mb-4">
      
      <!-- Brand & Project Description -->
      <div class="col-lg-4">
        <a class="navbar-brand d-inline-flex align-items-center gap-2 mb-3" href="<?= e(base_url('index.php')) ?>">
          <span class="qc-logo"><i class="bi bi-patch-question-fill"></i></span>
          <span class="fw-bold tracking-tight fs-5">Quiz<span class="text-amber">Craft</span></span>
        </a>
        <p class="text-muted small mb-3" style="line-height: 1.6;">
          Next-generation online academic quiz management ecosystem that automates test authoring, instant grading, competitive student battles, AI tutoring, and verifiable certificate records.
        </p>
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.72rem;">
            <i class="bi bi-shield-fill-check me-1"></i>System Active
          </span>
          <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25" style="font-size: 0.72rem;">
            <i class="bi bi-stars me-1"></i>AI Powered
          </span>
        </div>
      </div>

      <!-- Quick Platform Links -->
      <div class="col-6 col-lg-2">
        <h6 class="fw-bold small text-uppercase tracking-wider text-amber mb-3">Platform</h6>
        <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
          <li><a href="<?= e(base_url('quizzes.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Quizzes</a></li>
          <li><a href="<?= e(base_url('leaderboard.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Leaderboard</a></li>
          <li><a href="<?= e(base_url('my_battles.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> 1v1 Battles</a></li>
          <li><a href="<?= e(base_url('tournaments.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Tournaments</a></li>
          <li><a href="<?= e(base_url('verify.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Verify Certificate</a></li>
        </ul>
      </div>

      <!-- Account & Portals -->
      <div class="col-6 col-lg-2">
        <h6 class="fw-bold small text-uppercase tracking-wider text-amber mb-3">Portals</h6>
        <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
          <?php if (is_logged_in()): ?>
            <li><a href="<?= e(role_home_url()) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Dashboard</a></li>
            <li><a href="<?= e(base_url('profile.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> My Profile</a></li>
            <li><a href="<?= e(base_url('ai_tutor.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> AI Study Tutor</a></li>
            <li><a href="<?= e(base_url(is_admin() ? 'superadmin/feedback.php' : 'feedback.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> <?= is_admin() ? 'Feedback Inbox' : 'Send Feedback' ?></a></li>
            <li><a href="<?= e(base_url('logout.php')) ?>" class="text-danger text-decoration-none"><i class="bi bi-box-arrow-right me-1"></i> Sign Out</a></li>
          <?php else: ?>
            <li><a href="<?= e(base_url('login.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Student / Faculty Login</a></li>
            <li><a href="<?= e(base_url('register.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Register Account</a></li>
            <li><a href="<?= e(base_url('login.php')) ?>" class="text-muted text-decoration-none hover-white"><i class="bi bi-chevron-right me-1 text-amber"></i> Admin Login</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Academic Minor Project Information -->
      <div class="col-lg-4">
        <h6 class="fw-bold small text-uppercase tracking-wider text-amber mb-3">Academic Showcase</h6>
        <p class="text-muted small mb-3">
          <strong>Minor Project Submission</strong><br>
          Department of Computer Engineering<br>
          Government Polytechnic, Porbandar &middot; Gujarat, India
        </p>

        <!-- Live Traffic Counters -->
        <div class="d-flex flex-wrap gap-2">
          <div class="p-2 px-3 rounded-pill bg-surface-2 border d-inline-flex align-items-center gap-2 small">
            <i class="bi bi-eye-fill text-amber"></i>
            <span class="text-muted">Surfs:</span>
            <strong class="text-body"><?= number_format($totalVisits) ?></strong>
          </div>
          <div class="p-2 px-3 rounded-pill bg-surface-2 border d-inline-flex align-items-center gap-2 small">
            <i class="bi bi-people-fill text-info"></i>
            <span class="text-muted">Unique:</span>
            <strong class="text-body"><?= number_format($uniqueVisits) ?></strong>
          </div>
          <div class="p-2 px-3 rounded-pill bg-surface-2 border d-inline-flex align-items-center gap-2 small">
            <i class="bi bi-mortarboard-fill text-primary"></i>
            <span class="text-muted">Students:</span>
            <strong class="text-body"><?= number_format($studentVisits) ?></strong>
          </div>
          <div class="p-2 px-3 rounded-pill bg-surface-2 border d-inline-flex align-items-center gap-2 small">
            <i class="bi bi-person-video3 text-success"></i>
            <span class="text-muted">Teachers:</span>
            <strong class="text-body"><?= number_format($teacherVisits) ?></strong>
          </div>
          <div class="p-2 px-3 rounded-pill bg-surface-2 border d-inline-flex align-items-center gap-2 small">
            <i class="bi bi-shield-lock-fill text-warning"></i>
            <span class="text-muted">Admins:</span>
            <strong class="text-body"><?= number_format($adminVisits) ?></strong>
          </div>
        </div>
      </div>

    </div>

    <!-- Bottom Copyright Line -->
    <div class="pt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
      <div>&copy; <?= date('Y') ?> <strong>QuizCraft</strong>. Designed & Developed for Academic Excellence.</div>
      <div class="d-flex gap-3">
        <span>PHP 8.2</span> &middot;
        <span>MySQL</span> &middot;
        <span>Bootstrap 5.3</span> &middot;
        <span>AI Vision Engine</span>
      </div>
    </div>

  </div>
</footer>

<script src="<?= e(base_url('assets/vendor/bootstrap.bundle.min.js')) ?>"></script>

<?php if (is_logged_in()): ?>
<script>
(function () {
  var badge = document.getElementById('notifBadge');
  if (!badge) return;
  function poll() {
    fetch('<?= e(base_url('api/notifications_count.php')) ?>', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var c = parseInt(d.count, 10) || 0;
        if (c > 0) {
          badge.textContent = c > 9 ? '9+' : c;
          badge.classList.remove('d-none');
          badge.classList.add('qc-notif-badge', 'rounded-pill', 'bg-danger', 'text-white');
        } else {
          badge.textContent = '';
          badge.classList.add('d-none');
        }
      }).catch(function () {});
  }
  setInterval(poll, 30000);
})();
</script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/platform.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/platform.js') ?: '1' ?>"></script>
<script src="<?= e(base_url('assets/js/accessibility.js')) ?>" defer></script>
</body>
</html>