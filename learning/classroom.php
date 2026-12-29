<?php
require_once __DIR__ . '/../includes/learning_ui.php';
require_login();
$u = current_user();
$isStaff = ql_staff($u);

try {
    $id = ql_int($_GET['id'] ?? null);
    $room = ql_live_room($conn, $u, $id);
} catch (DomainException $e) {
    http_response_code(404);
    exit(e($e->getMessage()));
}

$quizTitle = (string)(db_scalar($conn, 'SELECT title FROM quizzes WHERE id = ?', 'i', [(int)$room['quiz_id']]) ?? 'Live Classroom');
$roomExpired = strtotime((string)$room['expires_at']) <= time();
$effectiveState = $roomExpired ? 'closed' : (string)$room['state'];

$makeToken = static function (): string {
    $nonce = bin2hex(random_bytes(16));
    $_SESSION['learning_forms'][$nonce] = time();
    foreach ($_SESSION['learning_forms'] as $k => $v) {
        if ($v < time() - 7200) unset($_SESSION['learning_forms'][$k]);
    }
    if (count($_SESSION['learning_forms']) > 500) array_shift($_SESSION['learning_forms']);
    return $nonce;
};

ql_begin('Classroom · ' . $quizTitle, $u, 'live');
?>

<!-- Classroom Header Banner -->
<section class="qc-qstudio-hero mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="min-w-0">
      <div class="qc-qstudio-breadcrumb mb-1">
        <a href="<?= e(base_url('learning/index.php?tab=live')) ?>"><i class="bi bi-broadcast me-1"></i>Live Classroom Hub</a>
        <i class="bi bi-chevron-right opacity-50"></i>
        <span>Session #<?= (int)$id ?></span>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h2 class="fw-bold mb-0"><?= e($quizTitle) ?></h2>
        <span id="roomStateBadge" class="badge bg-<?= $effectiveState === 'active' ? 'success' : ($effectiveState === 'waiting' ? 'warning text-dark' : 'secondary') ?> text-uppercase px-2 py-1">
          <?= $effectiveState === 'active' ? 'Live Now' : e(ucfirst($effectiveState)) ?>
        </span>
      </div>
      <div class="small text-muted">
        <i class="bi bi-stopwatch me-1"></i><?= (int)$room['seconds_per_question'] ?>s per question
        &middot; <span id="headerMemberCount">0</span> student(s) joined
      </div>
    </div>

    <?php if ($isStaff): ?>
      <div class="p-2 px-3 rounded-3 bg-surface-2 border d-flex flex-wrap align-items-center gap-2">
        <div>
          <div class="text-muted" style="font-size:0.68rem;letter-spacing:0.08em;text-transform:uppercase;">Join Code</div>
          <code id="roomJoinCode" class="fs-4 fw-bold text-amber" style="letter-spacing:0.18em;"><?= e($room['join_code']) ?></code>
        </div>
        <button type="button" class="btn btn-sm qc-btn-ghost"
                onclick="navigator.clipboard?.writeText(document.getElementById('roomJoinCode').textContent);this.innerHTML='<i class=\'bi bi-check2 text-success me-1\'></i>Copied';">
          <i class="bi bi-copy me-1"></i> Copy
        </button>
      </div>
    <?php else: ?>
      <a href="<?= e(base_url('learning/index.php?tab=live')) ?>" class="btn qc-btn-ghost btn-sm">
        <i class="bi bi-arrow-left me-1"></i> All Classrooms
      </a>
    <?php endif; ?>
  </div>
</section>

<!-- Live Question & Progress Stage -->
<section class="qc-qstudio-card ql-practice mb-4"
         data-live="<?= (int)$id ?>"
         data-staff="<?= $isStaff ? '1' : '0' ?>"
         data-api="<?= e(base_url('learning/api.php')) ?>">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <p id="practice-progress" class="ql-eyebrow mb-0">Connecting to classroom…</p>
    <span id="live-timer-pill" class="badge bg-secondary d-none font-monospace fs-6 px-3 py-1"></span>
  </div>
  <div class="progress mb-3 d-none" id="live-timer-bar-wrap" style="height: 7px; border-radius: 999px;">
    <div class="progress-bar bg-success" id="live-timer-bar" style="width: 100%; transition: width 0.5s linear;"></div>
  </div>
  <div id="practice-content"></div>
  <p id="practice-message" class="mt-3 mb-0 small fw-semibold" role="status" aria-live="polite"></p>
</section>

<?php if ($isStaff && $effectiveState !== 'closed'): ?>
  <!-- Live Teacher Controls -->
  <section class="qc-qstudio-card mb-4" id="teacherControlsCard">
    <div class="qc-qstudio-card-head">
      <h5 class="qc-qstudio-card-title">
        <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-controller"></i></span>
        Teacher Controls
      </h5>
      <span class="small text-muted" id="teacherControlHint">
        <?= $effectiveState === 'waiting' ? 'Start when students are ready.' : 'Advance when the timer finishes or all students answer.' ?>
      </span>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="live_control">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <input type="hidden" name="index" id="ctrlExpectedIndex" value="<?= (int)$room['question_index'] ?>">
        <input type="hidden" name="tab" value="live">
        <input type="hidden" name="control" id="ctrlActionInput" value="<?= $effectiveState === 'waiting' ? 'start' : 'next' ?>">
        <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
        <button type="submit" class="btn qc-btn" id="ctrlPrimaryBtn">
          <i class="bi bi-<?= $effectiveState === 'waiting' ? 'play-fill' : 'skip-forward-fill' ?> me-1"></i>
          <?= $effectiveState === 'waiting' ? 'Start First Question' : 'Next Question / Finish' ?>
        </button>
      </form>

      <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0" onsubmit="return confirm('Close this classroom session for all students?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="live_control">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <input type="hidden" name="index" value="<?= (int)$room['question_index'] ?>">
        <input type="hidden" name="control" value="close">
        <input type="hidden" name="tab" value="live">
        <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
        <button type="submit" class="btn btn-outline-danger">
          <i class="bi bi-stop-circle me-1"></i> Close Classroom
        </button>
      </form>

      <button type="button" class="btn qc-btn-ghost ms-sm-auto" onclick="location.reload()">
        <i class="bi bi-arrow-clockwise me-1"></i> Sync
      </button>
    </div>
  </section>
<?php endif; ?>

<?php if ($isStaff):
  $pendingJoin = db_all($conn, 'SELECT m.user_id, u.name, u.email, u.class, m.joined_at FROM live_members m JOIN users u ON u.id = m.user_id WHERE m.room_id = ? AND m.status = "pending" ORDER BY m.joined_at ASC', 'i', [$id]);
  if ($pendingJoin):
?>
    <section class="qc-qstudio-card mb-4 border-warning border-opacity-50">
      <div class="qc-qstudio-card-head">
        <h5 class="qc-qstudio-card-title">
          <span class="qc-qstudio-card-icon is-amber"><i class="bi bi-person-plus"></i></span>
          Pending Join Requests
        </h5>
        <span class="badge bg-warning text-dark"><?= count($pendingJoin) ?> Waiting</span>
      </div>
      <p class="text-muted small mb-3">Students from another semester/class requested to join this classroom.</p>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($pendingJoin as $pj): ?>
          <div class="p-3 rounded-3 bg-surface-2 border d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
              <strong style="color:var(--qc-text-heading);"><?= e($pj['name']) ?></strong>
              <div class="small text-muted text-break"><?= e($pj['email']) ?> &middot; <?= e($pj['class'] ?: '—') ?></div>
            </div>
            <div class="d-flex gap-2">
              <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="live_member_decide">
                <input type="hidden" name="id" value="<?= (int)$id ?>">
                <input type="hidden" name="student_id" value="<?= (int)$pj['user_id'] ?>">
                <input type="hidden" name="decision" value="approved">
                <input type="hidden" name="tab" value="live">
                <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
                <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg me-1"></i>Approve</button>
              </form>
              <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="live_member_decide">
                <input type="hidden" name="id" value="<?= (int)$id ?>">
                <input type="hidden" name="student_id" value="<?= (int)$pj['user_id'] ?>">
                <input type="hidden" name="decision" value="rejected">
                <input type="hidden" name="tab" value="live">
                <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x-lg me-1"></i>Reject</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="qc-qstudio-card" id="live-teacher-insights">
    <p class="text-muted small mb-0"><i class="bi bi-arrow-repeat me-1"></i>Loading live student activity…</p>
  </section>
<?php endif; ?>

<?php ql_end(); ?>
