<?php
if (!isset($u)) { http_response_code(403); exit; }

$isStaff = ql_staff($u);

// Fetch user's classrooms with rich counts
$rows = $isStaff
    ? db_all(
        $conn,
        'SELECT r.*, q.title AS quiz_title,
                (SELECT COUNT(*) FROM live_members m WHERE m.room_id = r.id AND m.status = "approved") AS member_count,
                (SELECT COUNT(*) FROM live_members m WHERE m.room_id = r.id AND m.status = "pending") AS pending_count
         FROM live_rooms r
         LEFT JOIN quizzes q ON q.id = r.quiz_id
         WHERE r.teacher_id = ?
         ORDER BY r.id DESC
         LIMIT 30',
        'i',
        [(int)$u['id']]
    )
    : db_all(
        $conn,
        'SELECT r.*, q.title AS quiz_title, m.status AS my_member_status, u.name AS teacher_name,
                (SELECT COUNT(*) FROM live_members lm WHERE lm.room_id = r.id AND lm.status = "approved") AS member_count
         FROM live_rooms r
         JOIN live_members m ON m.room_id = r.id
         LEFT JOIN quizzes q ON q.id = r.quiz_id
         LEFT JOIN users u ON u.id = r.teacher_id
         WHERE m.user_id = ?
         ORDER BY r.id DESC
         LIMIT 30',
        'i',
        [(int)$u['id']]
    );

$liveCount = 0;
$waitingCount = 0;
$closedCount = 0;
foreach ($rows as $rr) {
    $isExp = strtotime((string)$rr['expires_at']) <= time();
    $st = $isExp ? 'closed' : (string)$rr['state'];
    if ($st === 'active') $liveCount++;
    elseif ($st === 'waiting') $waitingCount++;
    else $closedCount++;
}

$makeToken = static function (): string {
    $nonce = bin2hex(random_bytes(16));
    $_SESSION['learning_forms'][$nonce] = time();
    foreach ($_SESSION['learning_forms'] as $k => $v) {
        if ($v < time() - 7200) unset($_SESSION['learning_forms'][$k]);
    }
    if (count($_SESSION['learning_forms']) > 500) array_shift($_SESSION['learning_forms']);
    return $nonce;
};
?>

<!-- Live Classroom Quick Stats Strip -->
<div class="qc-qstudio-kpi-grid mt-0 pt-0 border-0 mb-4">
  <div class="qc-qstudio-kpi">
    <div class="qc-qstudio-kpi-icon is-emerald"><i class="bi bi-broadcast"></i></div>
    <div>
      <div class="qc-qstudio-kpi-val"><?= $liveCount ?></div>
      <div class="qc-qstudio-kpi-label">Live Now</div>
    </div>
  </div>
  <div class="qc-qstudio-kpi">
    <div class="qc-qstudio-kpi-icon is-amber"><i class="bi bi-hourglass-split"></i></div>
    <div>
      <div class="qc-qstudio-kpi-val"><?= $waitingCount ?></div>
      <div class="qc-qstudio-kpi-label">Waiting Room</div>
    </div>
  </div>
  <div class="qc-qstudio-kpi">
    <div class="qc-qstudio-kpi-icon is-indigo"><i class="bi bi-check2-circle"></i></div>
    <div>
      <div class="qc-qstudio-kpi-val"><?= $closedCount ?></div>
      <div class="qc-qstudio-kpi-label">Finished / Closed</div>
    </div>
  </div>
  <div class="qc-qstudio-kpi">
    <div class="qc-qstudio-kpi-icon is-teal"><i class="bi bi-collection-play"></i></div>
    <div>
      <div class="qc-qstudio-kpi-val"><?= count($rows) ?></div>
      <div class="qc-qstudio-kpi-label">Total Sessions</div>
    </div>
  </div>
</div>

<div class="row g-4 align-items-start">
  <!-- LEFT COLUMN: HOST (Staff) or JOIN (Student) -->
  <div class="col-12 col-lg-5">
    <?php if ($isStaff):
      $qs = (int)$u['role_id'] === 1
          ? db_all($conn, 'SELECT q.id, q.title, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count FROM quizzes q WHERE q.learning_enabled = 1 AND q.is_scheduled = 0 AND q.status = "active" ORDER BY q.title')
          : db_all($conn, 'SELECT q.id, q.title, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count FROM quizzes q WHERE q.created_by = ? AND q.learning_enabled = 1 AND q.is_scheduled = 0 AND q.status = "active" ORDER BY q.title', 'i', [(int)$u['id']]);
      $unreleased = (int)$u['role_id'] === 1
          ? db_all($conn, 'SELECT q.id, q.title, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count FROM quizzes q WHERE q.learning_enabled = 0 AND q.is_scheduled = 0 AND q.status = "active" ORDER BY q.title')
          : db_all($conn, 'SELECT q.id, q.title, (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS q_count FROM quizzes q WHERE q.created_by = ? AND q.learning_enabled = 0 AND q.is_scheduled = 0 AND q.status = "active" ORDER BY q.title', 'i', [(int)$u['id']]);
      $topics = array_column(ql_topics($conn, $u), 'name', 'id');
      $classOptions = class_list();
    ?>
      <section class="qc-qstudio-card mb-4">
        <div class="qc-qstudio-card-head">
          <h5 class="qc-qstudio-card-title">
            <span class="qc-qstudio-card-icon"><i class="bi bi-broadcast-pin"></i></span>
            Host a Live Classroom
          </h5>
          <span class="qc-qstudio-chip is-teal">Step 1</span>
        </div>
        <p class="text-muted small mb-3">
          Run a real-time timed practice quiz (up to 30 questions). Share the generated 6-character code with students before clicking <strong>Start</strong>.
        </p>

        <?php if ($qs): ?>
          <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="ql-live-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="live_create">
            <input type="hidden" name="tab" value="live">
            <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">

            <div class="mb-3">
              <label class="form-label small fw-semibold" for="liveQuizId">Choose Practice Quiz *</label>
              <select id="liveQuizId" name="quiz_id" class="form-select" required>
                <?php foreach ($qs as $qz): ?>
                  <option value="<?= (int)$qz['id'] ?>">
                    <?= e($qz['title']) ?> (<?= (int)$qz['q_count'] ?> Q<?= (int)$qz['q_count'] === 1 ? '' : 's' ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-semibold" for="liveSeconds">Seconds Per Question *</label>
              <input id="liveSeconds" name="seconds" type="number" class="form-control mb-2" value="45" min="20" max="180" required>
              <div class="d-flex flex-wrap gap-1">
                <?php foreach ([30, 45, 60, 90] as $sec): ?>
                  <button type="button" class="btn btn-sm qc-btn-ghost py-1 px-2" onclick="document.getElementById('liveSeconds').value='<?= $sec ?>'"><?= $sec ?>s</button>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn qc-btn">
                <i class="bi bi-play-circle-fill me-1"></i> Launch Live Classroom
              </button>
            </div>
          </form>
        <?php else: ?>
          <div class="alert alert-warning small mb-0">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            No released practice quizzes available yet. Release an active quiz below or create a quick practice quiz!
          </div>
        <?php endif; ?>

        <?php if ($unreleased): ?>
          <hr class="my-4">
          <form method="post" action="<?= e(base_url('learning/index.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="live_quiz_release">
            <input type="hidden" name="tab" value="live">
            <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
            <label class="form-label small fw-semibold" for="releaseQuizId"><i class="bi bi-unlock text-amber me-1"></i>Release an Existing Active Quiz</label>
            <div class="input-group">
              <select id="releaseQuizId" name="quiz_id" class="form-select">
                <?php foreach ($unreleased as $uq): ?>
                  <option value="<?= (int)$uq['id'] ?>"><?= e($uq['title']) ?> (<?= (int)$uq['q_count'] ?> Qs)</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-outline-warning">Release</button>
            </div>
          </form>
        <?php endif; ?>

        <hr class="my-4">
        <details>
          <summary class="btn qc-btn-ghost w-100 d-flex align-items-center justify-content-between" style="list-style:none;">
            <span><i class="bi bi-plus-circle text-amber me-1"></i> Quick Create Practice Quiz</span>
            <i class="bi bi-chevron-down small"></i>
          </summary>
          <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="mt-3 pt-3 border-top">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="live_quiz_create">
            <input type="hidden" name="tab" value="live">
            <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">

            <div class="mb-2">
              <label class="form-label small fw-semibold">Quiz Title *</label>
              <input name="title" type="text" class="form-control" required maxlength="180" placeholder="e.g. Python Unit 1 Live Quiz">
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-semibold">Topic *</label>
                <select name="category_id" class="form-select" required>
                  <?php foreach ($topics as $tid => $tname): ?>
                    <option value="<?= (int)$tid ?>"><?= e($tname) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Target Class *</label>
                <select name="class" class="form-select" required>
                  <?php foreach ($classOptions as $cl): ?>
                    <option value="<?= e($cl) ?>"><?= e($cl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label small fw-semibold">Difficulty</label>
                <select name="difficulty" class="form-select">
                  <option value="Easy">Easy</option>
                  <option value="Medium" selected>Medium</option>
                  <option value="Hard">Hard</option>
                </select>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">Marks</label>
                <input name="marks" type="number" class="form-control" value="1" min="1" max="100">
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">First Question *</label>
              <textarea name="question_text" class="form-control" rows="2" required placeholder="Type your question here..."></textarea>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><input name="option_a" class="form-control form-control-sm" placeholder="Option A *" required></div>
              <div class="col-6"><input name="option_b" class="form-control form-control-sm" placeholder="Option B *" required></div>
              <div class="col-6"><input name="option_c" class="form-control form-control-sm" placeholder="Option C *" required></div>
              <div class="col-6"><input name="option_d" class="form-control form-control-sm" placeholder="Option D *" required></div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Correct Option</label>
              <select name="correct_option" class="form-select form-select-sm">
                <option value="A">Option A</option>
                <option value="B">Option B</option>
                <option value="C">Option C</option>
                <option value="D">Option D</option>
              </select>
            </div>
            <div class="d-grid">
              <button type="submit" class="btn qc-btn btn-sm"><i class="bi bi-check2-circle me-1"></i> Save Practice Quiz</button>
            </div>
          </form>
        </details>
      </section>

    <?php else:
      $openRooms = db_all($conn, 'SELECT r.*, q.title AS quiz_title, q.college_id, q.department_id, q.class, q.semester_id, q.is_scheduled, q.target_semester, q.status, q.created_by, u.name AS teacher_name FROM live_rooms r JOIN quizzes q ON q.id = r.quiz_id JOIN users u ON u.id = r.teacher_id WHERE r.state IN ("waiting","active") AND r.expires_at > NOW() ORDER BY r.id DESC LIMIT 20');
      $eligibleRooms = array_values(array_filter($openRooms, fn($rm) => is_student_eligible_for_quiz($u, $rm)));
    ?>
      <?php if ($eligibleRooms): ?>
        <section class="qc-qstudio-card mb-4 border-success border-opacity-50">
          <div class="qc-qstudio-card-head">
            <h5 class="qc-qstudio-card-title">
              <span class="qc-qstudio-card-icon is-emerald"><i class="bi bi-broadcast"></i></span>
              Available Live Classrooms
            </h5>
            <span class="badge bg-success"><?= count($eligibleRooms) ?> Open</span>
          </div>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($eligibleRooms as $rm): ?>
              <div class="p-3 rounded-3 bg-surface-2 border d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="min-w-0 flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <strong style="color:var(--qc-text-heading);"><?= e($rm['quiz_title']) ?></strong>
                    <span class="badge bg-<?= $rm['state'] === 'active' ? 'success' : 'warning text-dark' ?>">
                      <?= $rm['state'] === 'active' ? 'LIVE NOW' : 'Waiting' ?>
                    </span>
                  </div>
                  <div class="small text-muted">
                    Host: <?= e($rm['teacher_name']) ?> &middot; Code: <span class="font-monospace fw-bold text-amber"><?= e($rm['join_code']) ?></span>
                  </div>
                </div>
                <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="live_join">
                  <input type="hidden" name="tab" value="live">
                  <input type="hidden" name="code" value="<?= e($rm['join_code']) ?>">
                  <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
                  <button type="submit" class="btn btn-sm qc-btn"><i class="bi bi-box-arrow-in-right me-1"></i> Join Now</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <section class="qc-qstudio-card">
        <div class="qc-qstudio-card-head">
          <h5 class="qc-qstudio-card-title">
            <span class="qc-qstudio-card-icon"><i class="bi bi-key"></i></span>
            Join with Room Code
          </h5>
        </div>
        <p class="text-muted small mb-3">Enter the 6-character classroom code shared by your teacher to join immediately.</p>
        <form method="post" action="<?= e(base_url('learning/index.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="live_join">
          <input type="hidden" name="tab" value="live">
          <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="joinCodeInput">Classroom Code *</label>
            <input id="joinCodeInput" name="code" type="text" class="form-control form-control-lg text-center font-monospace text-uppercase"
                   required pattern="[A-Fa-f0-9]{6}" maxlength="6" autocomplete="off"
                   placeholder="1C696A" style="letter-spacing: 0.25em;">
          </div>
          <div class="d-grid">
            <button type="submit" class="btn qc-btn">
              <i class="bi bi-box-arrow-in-right me-1"></i> Join Classroom
            </button>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </div>

  <!-- RIGHT COLUMN: YOUR CLASSROOMS -->
  <div class="col-12 col-lg-7">
    <section class="qc-qstudio-card">
      <div class="qc-qstudio-card-head">
        <h5 class="qc-qstudio-card-title">
          <span class="qc-qstudio-card-icon is-indigo"><i class="bi bi-easel2"></i></span>
          Your Classrooms
        </h5>
        <span class="qc-qstudio-chip is-teal"><?= count($rows) ?> Session<?= count($rows) === 1 ? '' : 's' ?></span>
      </div>

      <?php if (!$rows): ?>
        <div class="text-center py-5 text-muted">
          <div class="qc-qstudio-kpi-icon is-amber mx-auto mb-3" style="width:58px;height:58px;font-size:1.6rem;">
            <i class="bi bi-easel"></i>
          </div>
          <h6 class="fw-bold mb-1">No classrooms yet</h6>
          <p class="small mb-0">
            <?= $isStaff
                ? 'Choose a practice quiz on the left and click "Launch Live Classroom" to start your first live session.'
                : 'Enter a 6-character code or click "Join Now" on an open classroom to participate.' ?>
          </p>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($rows as $r):
            $isExp = strtotime((string)$r['expires_at']) <= time();
            $st = $isExp ? 'expired' : (string)$r['state'];
            $badgeCls = match ($st) {
                'active'  => 'bg-success',
                'waiting' => 'bg-warning text-dark',
                default   => 'bg-secondary',
            };
            $qList = json_decode((string)($r['questions_json'] ?? '[]'), true);
            $qTotal = is_array($qList) ? count($qList) : 0;
            $myStatus = (string)($r['my_member_status'] ?? 'approved');
          ?>
            <article class="p-3 rounded-4 border bg-surface-2">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div class="min-w-0 flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <a href="<?= e(base_url('learning/classroom.php?id=' . (int)$r['id'])) ?>" class="fw-bold text-decoration-none" style="color:var(--qc-text-heading);">
                      <?= e($r['quiz_title'] ?: 'Live Classroom') ?>
                    </a>
                    <span class="badge <?= $badgeCls ?> text-uppercase" style="font-size:0.68rem;">
                      <?= $st === 'active' ? 'Live' : e(ucfirst($st)) ?>
                    </span>
                    <?php if ($isStaff && !empty($r['pending_count'])): ?>
                      <span class="badge bg-danger"><?= (int)$r['pending_count'] ?> Request<?= (int)$r['pending_count'] === 1 ? '' : 's' ?></span>
                    <?php elseif (!$isStaff && $myStatus === 'pending'): ?>
                      <span class="badge bg-warning text-dark">Approval Pending</span>
                    <?php endif; ?>
                  </div>
                  <div class="d-flex flex-wrap align-items-center gap-3 small text-muted">
                    <span><i class="bi bi-people me-1"></i><?= (int)($r['member_count'] ?? 0) ?> students</span>
                    <span><i class="bi bi-question-circle me-1"></i><?= $qTotal ?> Qs</span>
                    <span><i class="bi bi-stopwatch me-1"></i><?= (int)$r['seconds_per_question'] ?>s/Q</span>
                    <?php if (!$isStaff && !empty($r['teacher_name'])): ?>
                      <span><i class="bi bi-person-video3 me-1"></i><?= e($r['teacher_name']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Copyable Room Code Pill -->
                <button type="button"
                        class="btn btn-sm qc-btn-ghost font-monospace fw-bold text-amber"
                        onclick="navigator.clipboard?.writeText('<?= e($r['join_code']) ?>');this.innerHTML='<i class=\'bi bi-check2 me-1 text-success\'></i>Copied';"
                        title="Click to copy code">
                  <i class="bi bi-copy me-1"></i><?= e($r['join_code']) ?>
                </button>
              </div>

              <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                <a href="<?= e(base_url('learning/classroom.php?id=' . (int)$r['id'])) ?>" class="btn btn-sm <?= in_array($st, ['active', 'waiting'], true) ? 'qc-btn' : 'qc-btn-ghost' ?> flex-grow-1 flex-sm-grow-0">
                  <i class="bi bi-<?= in_array($st, ['active', 'waiting'], true) ? 'box-arrow-in-right' : 'bar-chart' ?> me-1"></i>
                  <?= in_array($st, ['active', 'waiting'], true) ? 'Open Classroom' : 'View Results' ?>
                </a>
                <?php if ($isStaff && in_array($st, ['active', 'waiting'], true)): ?>
                  <form method="post" action="<?= e(base_url('learning/index.php')) ?>" class="m-0" onsubmit="return confirm('Close this classroom session now?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="live_control">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="index" value="<?= (int)$r['question_index'] ?>">
                    <input type="hidden" name="control" value="close">
                    <input type="hidden" name="tab" value="live">
                    <input type="hidden" name="request_token" value="<?= e($makeToken()) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-stop-circle me-1"></i> End
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
