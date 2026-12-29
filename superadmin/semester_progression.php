<?php
/**
 * QuizCraft - Super Admin: Semester Promotion, Detention & Progression Controls
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$adminId = (int)(current_user()['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_rules') {
            $autoEnabled = !empty($_POST['auto_promotion_enabled']) ? 1 : 0;
            $reqApproval = !empty($_POST['require_admin_approval']) ? 1 : 0;
            $minPct = max(0, min(100, (float)($_POST['min_pass_percentage'] ?? 0)));
            $tManual = !empty($_POST['allow_teacher_manual_promotion']) ? 1 : 0;
            $tDetain = !empty($_POST['allow_teacher_detention_recommend']) ? 1 : 0;
            $tReprom = !empty($_POST['allow_teacher_repromotion']) ? 1 : 0;
            $autoGrad = !empty($_POST['auto_graduate_final_semester']) ? 1 : 0;

            db_exec(
                $conn,
                'UPDATE promotion_rules SET auto_promotion_enabled = ?, require_admin_approval = ?, min_pass_percentage = ?,
                 allow_teacher_manual_promotion = ?, allow_teacher_detention_recommend = ?, allow_teacher_repromotion = ?,
                 auto_graduate_final_semester = ?, updated_by = ? WHERE id = 1',
                'iidiiiii',
                [$autoEnabled, $reqApproval, $minPct, $tManual, $tDetain, $tReprom, $autoGrad, $adminId]
            );
            audit_log($conn, 'PROMOTION_RULES_UPDATED', $adminId, 'promotion_rules', 1, 'Updated semester promotion and detention rules');
            set_flash('success', 'Promotion rules updated.');
        } elseif ($action === 'bulk_action') {
            $op = $_POST['bulk_op'] ?? '';
            $studentIds = (array)($_POST['student_ids'] ?? []);
            $reason = trim($_POST['reason'] ?? '');

            if ($op === 'promote') {
                $toSessId = (int)($_POST['to_session_id'] ?? 0);
                $toSemId = (int)($_POST['to_semester_id'] ?? 0);
                $cnt = qc_manual_promote_students($conn, $studentIds, $toSessId, $toSemId, $adminId, $reason, true);
                set_flash('success', "Promoted $cnt student(s) successfully.");
            } elseif (in_array($op, ['detained', 'repeating'], true)) {
                $cnt = 0;
                foreach ($studentIds as $sid) {
                    if ((int)$sid > 0) {
                        qc_detain_student($conn, (int)$sid, $adminId, $op, $reason ?: 'Academic detention', $adminId);
                        $cnt++;
                    }
                }
                set_flash('warning', "Marked $cnt student(s) as " . ucfirst($op) . '.');
            } elseif ($op === 'graduate') {
                $cnt = qc_graduate_students($conn, $studentIds, $adminId, $reason);
                set_flash('success', "Marked $cnt student(s) as Graduation Completed. View them in the Pass-Out / Alumni List.");
            } else {
                set_flash('danger', 'Choose a valid action.');
            }
        } elseif ($action === 'review_detention') {
            $reqId = (int)($_POST['request_id'] ?? 0);
            $decision = $_POST['decision'] ?? '';
            $note = clean_input($_POST['review_note'] ?? '');
            $req = db_one($conn, 'SELECT * FROM student_detention_requests WHERE id = ? AND status = "pending"', 'i', [$reqId]);
            if (!$req) throw new InvalidArgumentException('Detention request not found or already processed.');
            if ($decision === 'approve') {
                qc_detain_student($conn, (int)$req['student_id'], (int)$req['recommended_by'], $req['action_type'], $req['reason'], $adminId);
                db_exec($conn, 'UPDATE student_detention_requests SET status = "approved", reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?', 'isi', [$adminId, ($note ?: null), $reqId]);
                set_flash('success', 'Detention recommendation approved.');
            } elseif ($decision === 'reject') {
                db_exec($conn, 'UPDATE student_detention_requests SET status = "rejected", reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?', 'isi', [$adminId, ($note ?: null), $reqId]);
                set_flash('info', 'Detention recommendation rejected.');
            }
        } elseif ($action === 'reverse_history') {
            $histId = (int)($_POST['history_id'] ?? 0);
            $reason = trim($_POST['reverse_reason'] ?? '');
            qc_reverse_progression($conn, $histId, $adminId, $reason);
            set_flash('success', 'Progression entry reversed and student restored to previous semester/status.');
        }
    } catch (InvalidArgumentException $e) {
        set_flash('danger', $e->getMessage());
    }
    redirect(base_url('superadmin/semester_progression.php'));
}

$rules = qc_get_promotion_rules($conn);
$sessions = qc_get_all_sessions($conn);
$semesters = qc_get_all_semesters($conn);

$filterSem = (int)($_GET['semester_id'] ?? 0);
$filterStatus = trim($_GET['prog_status'] ?? '');
$search = trim($_GET['q'] ?? '');

$where = ['u.role_id = 3', 'u.account_status = "approved"'];
$params = [];
$types = '';
if ($filterSem > 0) { $where[] = 'u.semester_id = ?'; $params[] = $filterSem; $types .= 'i'; }
if ($filterStatus !== '') { $where[] = 'u.progression_status = ?'; $params[] = $filterStatus; $types .= 's'; }
if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR COALESCE(p.enrollment_number, "") LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; $types .= 'sss';
}
$whereSql = implode(' AND ', $where);

$students = db_all(
    $conn,
    "SELECT u.id, u.name, u.email, u.class, u.semester_id, u.session_id, u.progression_status,
            s.name AS semester_name, s.number AS semester_number, a.name AS session_name,
            p.enrollment_number,
            (SELECT ROUND(AVG(r.percentage), 1) FROM results r WHERE r.user_id = u.id) AS avg_pct
     FROM users u
     LEFT JOIN semesters s ON s.id = u.semester_id
     LEFT JOIN academic_sessions a ON a.id = u.session_id
     LEFT JOIN user_profiles p ON p.user_id = u.id
     WHERE $whereSql
     ORDER BY s.number ASC, u.name ASC",
    $types,
    $params
);

$detentionRequests = db_all(
    $conn,
    'SELECT dr.*, stu.name AS student_name, stu.email AS student_email,
            t.name AS teacher_name, s.name AS semester_name
     FROM student_detention_requests dr
     JOIN users stu ON stu.id = dr.student_id
     JOIN users t ON t.id = dr.recommended_by
     JOIN semesters s ON s.id = dr.semester_id
     WHERE dr.status = "pending"
     ORDER BY dr.created_at DESC'
);

$history = db_all(
    $conn,
    'SELECT h.*, stu.name AS student_name, stu.email AS student_email,
            fs.name AS from_sem_name, ts.name AS to_sem_name,
            cb.name AS changed_by_name, ab.name AS approved_by_name
     FROM semester_progression_history h
     JOIN users stu ON stu.id = h.student_id
     LEFT JOIN semesters fs ON fs.id = h.from_semester_id
     LEFT JOIN semesters ts ON ts.id = h.to_semester_id
     LEFT JOIN users cb ON cb.id = h.changed_by
     LEFT JOIN users ab ON ab.id = h.approved_by
     ORDER BY h.created_at DESC, h.id DESC
     LIMIT 100'
);

$page_title = 'Promotion & Detention';
include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-4">
  <div class="qc-admin-wrap">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <main class="qc-admin-main">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h3 class="mb-0">Semester Promotion, Detention &amp; Progression</h3>
          <p class="text-muted small mb-0">Configure automatic promotion rules, review detention requests, promote or re-promote students, and audit history.</p>
        </div>
        <a href="<?= e(base_url('superadmin/graduated_students.php')) ?>" class="btn qc-btn">
          <i class="bi bi-mortarboard-fill me-1"></i> Pass-Out / Alumni List
        </a>
      </div>

      <div class="alert alert-info small mb-4">
        <strong>How Student Progression Works:</strong>
        1) When a semester finishes and the next semester's start date arrives, eligible students advance automatically if <strong>Enable Automatic Promotion</strong> is on.
        2) Set <strong>Minimum Avg %</strong> (e.g. <code>40</code>) so only passing students promote automatically.
        3) Detained students stay in their current semester until manually re-promoted.
      </div>

      <!-- Promotion Rules & Controls -->
      <div class="qc-card mb-4">
        <h5 class="mb-3"><i class="bi bi-sliders text-amber me-2"></i>Promotion Rules &amp; Controls</h5>
        <form method="post" class="row g-3 align-items-end">
          <?= csrf_field() ?><input type="hidden" name="action" value="save_rules">
          <div class="col-md-4">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="auto_promotion_enabled" value="1" id="rAuto" <?= (int)$rules['auto_promotion_enabled'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rAuto">Enable Automatic Promotion</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="require_admin_approval" value="1" id="rReqApp" <?= (int)$rules['require_admin_approval'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rReqApp">Require Admin Approval (Mark Eligible Only)</label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="allow_teacher_manual_promotion" value="1" id="rTMan" <?= (int)$rules['allow_teacher_manual_promotion'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rTMan">Allow Teacher Manual Promotion</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="allow_teacher_detention_recommend" value="1" id="rTDet" <?= (int)$rules['allow_teacher_detention_recommend'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rTDet">Allow Teacher Detention Recommendations</label>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="allow_teacher_repromotion" value="1" id="rTRep" <?= (int)$rules['allow_teacher_repromotion'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rTRep">Allow Teacher Re-Promotion After Detention</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="auto_graduate_final_semester" value="1" id="rGrad" <?= (int)$rules['auto_graduate_final_semester'] === 1 ? 'checked' : '' ?>>
              <label class="form-check-label" for="rGrad">Auto Graduate Semester 6 Students</label>
            </div>
          </div>
          <div class="col-md-3">
            <label class="form-label small mb-1">Minimum Avg % Eligibility (0 = No Min)</label>
            <input type="number" step="0.5" min="0" max="100" name="min_pass_percentage" class="form-control form-control-sm" value="<?= e((string)$rules['min_pass_percentage']) ?>">
          </div>
          <div class="col-md-3">
            <button class="btn btn-sm qc-btn"><i class="bi bi-save me-1"></i> Save Rules</button>
          </div>
        </form>
      </div>

      <!-- Pending Detention Recommendations -->
      <?php if ($detentionRequests): ?>
      <div class="qc-card mb-4 border border-danger border-opacity-25">
        <h5 class="mb-3 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Pending Detention Recommendations (<?= count($detentionRequests) ?>)</h5>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Student</th><th>Semester</th><th>Recommended By</th><th>Type</th><th>Reason</th><th class="text-end">Decision</th></tr></thead>
            <tbody>
              <?php foreach ($detentionRequests as $dr): ?>
                <tr>
                  <td><div class="fw-bold"><?= e($dr['student_name']) ?></div><small class="text-muted"><?= e($dr['student_email']) ?></small></td>
                  <td><?= e($dr['semester_name']) ?></td>
                  <td class="small"><?= e($dr['teacher_name']) ?></td>
                  <td><?= qc_progression_badge($dr['action_type']) ?></td>
                  <td class="small"><?= e($dr['reason']) ?></td>
                  <td class="text-end">
                    <form method="post" class="d-inline">
                      <?= csrf_field() ?><input type="hidden" name="action" value="review_detention"><input type="hidden" name="request_id" value="<?= (int)$dr['id'] ?>"><input type="hidden" name="decision" value="approve">
                      <button class="btn btn-sm btn-danger">Approve</button>
                    </form>
                    <form method="post" class="d-inline">
                      <?= csrf_field() ?><input type="hidden" name="action" value="review_detention"><input type="hidden" name="request_id" value="<?= (int)$dr['id'] ?>"><input type="hidden" name="decision" value="reject">
                      <button class="btn btn-sm btn-outline-secondary">Reject</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none d-flex flex-column gap-3">
          <?php foreach ($detentionRequests as $dr): ?>
            <article class="qc-mobile-quiz-card border border-danger border-opacity-25 rounded-4 p-3 bg-surface-2">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div class="min-w-0">
                  <div class="fw-bold" style="color:var(--qc-text-heading);"><?= e($dr['student_name']) ?></div>
                  <small class="text-muted text-break"><?= e($dr['student_email']) ?></small>
                </div>
                <?= qc_progression_badge($dr['action_type']) ?>
              </div>
              <div class="small text-muted mb-2"><?= e($dr['semester_name']) ?> · By <?= e($dr['teacher_name']) ?></div>
              <div class="small mb-3"><?= e($dr['reason']) ?></div>
              <div class="d-flex gap-2">
                <form method="post" class="flex-grow-1 m-0">
                  <?= csrf_field() ?><input type="hidden" name="action" value="review_detention"><input type="hidden" name="request_id" value="<?= (int)$dr['id'] ?>"><input type="hidden" name="decision" value="approve">
                  <button class="btn btn-sm btn-danger w-100">Approve</button>
                </form>
                <form method="post" class="flex-grow-1 m-0">
                  <?= csrf_field() ?><input type="hidden" name="action" value="review_detention"><input type="hidden" name="request_id" value="<?= (int)$dr['id'] ?>"><input type="hidden" name="decision" value="reject">
                  <button class="btn btn-sm btn-outline-secondary w-100">Reject</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- Filter Students -->
      <div class="qc-card mb-4">
        <form method="get" class="row g-2 align-items-end">
          <div class="col-12 col-md-4"><label class="form-label small mb-1">Search</label><input name="q" class="form-control" value="<?= e($search) ?>" placeholder="Name, email, or enrollment..."></div>
          <div class="col-6 col-md-3"><label class="form-label small mb-1">Semester</label>
            <select name="semester_id" class="form-select">
              <option value="0">All Semesters</option>
              <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $filterSem === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 col-md-3"><label class="form-label small mb-1">Progression Status</label>
            <select name="prog_status" class="form-select">
              <option value="">All Statuses</option>
              <?php foreach (qc_progression_statuses() as $k => $meta): ?>
                <option value="<?= e($k) ?>" <?= $filterStatus === $k ? 'selected' : '' ?>><?= e($meta['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-2"><button class="btn qc-btn w-100"><i class="bi bi-funnel me-1"></i> Filter</button></div>
        </form>
      </div>

      <!-- Bulk Promotion / Detention / Re-Promotion / Graduation -->
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="bulk_action">
        <div class="qc-card mb-4">
          <h5 class="mb-3"><i class="bi bi-arrow-up-circle text-success me-2"></i>Promote, Detain, Re-Promote or Graduate Students</h5>
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-2">
              <label class="form-label small mb-1">Action *</label>
              <select name="bulk_op" class="form-select" id="bulkOpSelect" required>
                <option value="promote">Promote / Re-Promote</option>
                <option value="detained">Detain (Keep Sem)</option>
                <option value="repeating">Mark Repeating</option>
                <option value="graduate">Graduation Completed</option>
              </select>
            </div>
            <div class="col-12 col-md-3" id="destSessionWrap">
              <label class="form-label small mb-1">Destination Session</label>
              <select name="to_session_id" class="form-select">
                <?php foreach ($sessions as $sess): ?><option value="<?= (int)$sess['id'] ?>" <?= (int)$sess['is_current'] === 1 ? 'selected' : '' ?>><?= e($sess['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-3" id="destSemWrap">
              <label class="form-label small mb-1">Destination Semester</label>
              <select name="to_semester_id" class="form-select">
                <option value="0">-- Select Semester --</option>
                <?php foreach ($semesters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-2">
              <label class="form-label small mb-1">Reason</label>
              <input name="reason" class="form-control" placeholder="Optional reason">
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="btn qc-btn w-100">Apply to Selected</button>
            </div>
          </div>
        </div>

        <div class="qc-card mb-4 p-0">
          <!-- Desktop / Tablet Table -->
          <div class="table-responsive d-none d-md-block">
            <table class="qc-table">
              <thead>
                <tr>
                  <th><input type="checkbox" id="progSelectAll"></th>
                  <th>Student</th>
                  <th>Current Semester</th>
                  <th>Avg Score</th>
                  <th>Progression Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$students): ?>
                  <tr><td colspan="5" class="text-center py-4 text-muted">No students match this filter.</td></tr>
                <?php else: ?>
                  <?php foreach ($students as $st): ?>
                    <tr>
                      <td><input type="checkbox" name="student_ids[]" value="<?= (int)$st['id'] ?>" class="prog-cb"></td>
                      <td><div class="fw-bold"><?= e($st['name']) ?></div><small class="text-muted"><?= e($st['email']) ?></small></td>
                      <td><span class="badge bg-info-subtle text-info"><?= e($st['semester_name'] ?: ($st['class'] ?: 'Unassigned')) ?></span></td>
                      <td class="small"><?= $st['avg_pct'] !== null ? e((string)$st['avg_pct']) . '%' : '—' ?></td>
                      <td><?= qc_progression_badge($st['progression_status']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <!-- Mobile Student Cards (below md) -->
          <div class="d-md-none p-3">
            <?php if (!$students): ?>
              <div class="text-center py-4 text-muted small">No students match this filter.</div>
            <?php else: ?>
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="progSelectAllMobile">
                <label class="form-check-label small fw-semibold" for="progSelectAllMobile">Select all students</label>
              </div>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($students as $st): ?>
                  <label class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2 d-flex align-items-start gap-2 mb-0" style="cursor:pointer;">
                    <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 prog-cb-mobile" data-stu-id="<?= (int)$st['id'] ?>">
                    <div class="min-w-0 flex-grow-1">
                      <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="fw-bold small" style="color:var(--qc-text-heading);line-height:1.3;"><?= e($st['name']) ?></div>
                        <span class="badge bg-info-subtle text-info flex-shrink-0"><?= e($st['semester_name'] ?: ($st['class'] ?: 'Unassigned')) ?></span>
                      </div>
                      <small class="text-muted d-block text-break mt-1"><?= e($st['email']) ?></small>
                      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                        <span class="small text-muted">Avg: <strong><?= $st['avg_pct'] !== null ? e((string)$st['avg_pct']) . '%' : '—' ?></strong></span>
                        <?= qc_progression_badge($st['progression_status']) ?>
                      </div>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </form>

      <!-- Progression History & Controlled Reversal -->
      <div class="qc-card p-0">
        <div class="p-3 border-bottom"><h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Progression History &amp; Controlled Reversal</h5></div>
        <div class="table-responsive d-none d-md-block">
          <table class="qc-table">
            <thead><tr><th>Student</th><th>Type</th><th>Semester</th><th>Status Change</th><th>Reason</th><th>By</th><th>Date</th><th class="text-end">Undo</th></tr></thead>
            <tbody>
              <?php if (!$history): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">No progression history recorded yet.</td></tr>
              <?php else: ?>
                <?php foreach ($history as $h): ?>
                  <tr>
                    <td><div class="fw-bold small"><?= e($h['student_name']) ?></div></td>
                    <td><span class="badge bg-secondary-subtle text-secondary"><?= e(ucfirst(str_replace('_', ' ', $h['promotion_type']))) ?></span></td>
                    <td class="small"><?= e($h['from_sem_name'] ?? '—') ?> &rarr; <?= e($h['to_sem_name'] ?? 'Graduated') ?></td>
                    <td class="small"><?= qc_progression_badge($h['from_status']) ?> &rarr; <?= qc_progression_badge($h['to_status']) ?></td>
                    <td class="small"><?= e($h['reason'] ?: '—') ?></td>
                    <td class="small"><?= e($h['changed_by_name'] ?: 'Automatic') ?></td>
                    <td class="small text-muted"><?= e(nice_date($h['created_at'])) ?></td>
                    <td class="text-end">
                      <?php if ((int)$h['is_reversed'] === 0 && $h['promotion_type'] !== 'reversal'): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Reverse this progression entry and restore previous semester/status?')">
                          <?= csrf_field() ?><input type="hidden" name="action" value="reverse_history"><input type="hidden" name="history_id" value="<?= (int)$h['id'] ?>">
                          <button class="btn btn-sm btn-outline-warning" title="Undo / Reverse"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </form>
                      <?php elseif ((int)$h['is_reversed'] === 1): ?>
                        <span class="badge bg-secondary">Reversed</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="d-md-none p-3">
          <?php if (!$history): ?>
            <div class="text-center py-4 text-muted small">No progression history recorded yet.</div>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($history as $h): ?>
                <article class="qc-mobile-quiz-card border rounded-3 p-3 bg-surface-2">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div class="fw-bold small" style="color:var(--qc-text-heading);"><?= e($h['student_name']) ?></div>
                    <span class="badge bg-secondary-subtle text-secondary flex-shrink-0"><?= e(ucfirst(str_replace('_', ' ', $h['promotion_type']))) ?></span>
                  </div>
                  <div class="small mb-2"><?= e($h['from_sem_name'] ?? '—') ?> &rarr; <strong><?= e($h['to_sem_name'] ?? 'Graduated') ?></strong></div>
                  <div class="d-flex flex-wrap align-items-center gap-1 mb-2"><?= qc_progression_badge($h['from_status']) ?> &rarr; <?= qc_progression_badge($h['to_status']) ?></div>
                  <?php if (!empty($h['reason'])): ?><div class="small text-muted mb-2"><?= e($h['reason']) ?></div><?php endif; ?>
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
                    <span>By <?= e($h['changed_by_name'] ?: 'Automatic') ?> · <?= e(nice_date($h['created_at'])) ?></span>
                    <?php if ((int)$h['is_reversed'] === 0 && $h['promotion_type'] !== 'reversal'): ?>
                      <form method="post" class="m-0" onsubmit="return confirm('Reverse this progression entry and restore previous semester/status?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="reverse_history"><input type="hidden" name="history_id" value="<?= (int)$h['id'] ?>">
                        <button class="btn btn-sm btn-outline-warning py-1 px-2"><i class="bi bi-arrow-counterclockwise me-1"></i>Undo</button>
                      </form>
                    <?php elseif ((int)$h['is_reversed'] === 1): ?>
                      <span class="badge bg-secondary">Reversed</span>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>
<script>
const pAll = document.getElementById('progSelectAll');
const pAllMob = document.getElementById('progSelectAllMobile');
function setAllProg(checked) {
  document.querySelectorAll('.prog-cb').forEach(c => c.checked = checked);
  document.querySelectorAll('.prog-cb-mobile').forEach(c => c.checked = checked);
  if (pAll) pAll.checked = checked;
  if (pAllMob) pAllMob.checked = checked;
}
if (pAll) pAll.addEventListener('change', () => setAllProg(pAll.checked));
if (pAllMob) pAllMob.addEventListener('change', () => setAllProg(pAllMob.checked));
document.addEventListener('change', e => {
  if (e.target && e.target.classList.contains('prog-cb')) {
    const mob = document.querySelector(`.prog-cb-mobile[data-stu-id="${e.target.value}"]`);
    if (mob) mob.checked = e.target.checked;
  }
  if (e.target && e.target.classList.contains('prog-cb-mobile')) {
    const desk = document.querySelector(`.prog-cb[value="${e.target.dataset.stuId}"]`);
    if (desk) desk.checked = e.target.checked;
  }
});
const opSel = document.getElementById('bulkOpSelect');
function syncOpFields() {
  const isProm = opSel.value === 'promote';
  document.getElementById('destSessionWrap').style.display = isProm ? '' : 'none';
  document.getElementById('destSemWrap').style.display = isProm ? '' : 'none';
}
if (opSel) { opSel.addEventListener('change', syncOpFields); syncOpFields(); }
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
