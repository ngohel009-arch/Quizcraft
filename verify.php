<?php
/**
 * QuizCraft - Public Certificate Verification Portal
 * Real-time validation for quiz credentials, battle honors, and tournament championships
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/certificates.php';

$code     = trim($_GET['code'] ?? '');
$record   = null;
$type     = null;
$searched = ($code !== '');

if ($searched) {
    ensure_certificate_schema($conn);

    // 1) Unified certificates
    $record = db_one($conn, '
        SELECT c.certificate_code, c.issued_at, c.type AS cert_type, c.title AS certificate_title,
               c.subtitle, c.score_text,
               u.name AS student, u.email, u.class,
               r.quiz_title, r.score, r.total_marks, r.percentage, r.status, r.time_spent_minutes
        FROM certificates c
        INNER JOIN users u ON u.id = c.user_id
        LEFT JOIN results r ON r.id = c.result_id
        WHERE c.certificate_code = ?', 's', [$code]);
    
    if ($record) {
        $type = 'certificate';
    }
}

$page_title = 'Official Certificate Verification';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
      
      <!-- Verification Header -->
      <div class="text-center mb-4">
        <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width: 58px; height: 58px; font-size: 1.6rem;">
          <i class="bi bi-patch-check-fill text-amber"></i>
        </div>
        <h2 class="fw-bold mb-1">Verify Institutional Credential</h2>
        <p class="text-muted small mb-0">Enter the unique 16-character alphanumeric certificate code to authenticate records.</p>
      </div>

      <!-- Search Verification Form Card -->
      <div class="qc-card p-4 shadow-sm mb-4">
        <form method="get" class="row g-2">
          <div class="col-12 col-sm-8">
            <div class="input-group">
              <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-qr-code"></i></span>
              <input type="text" name="code" class="form-control border-start-0"
                     placeholder="e.g. QZ-2026-A1B2 / TCH-2026-X9Y8"
                     value="<?= e($code) ?>" required autofocus>
            </div>
          </div>
          <div class="col-12 col-sm-4">
            <button type="submit" class="btn qc-btn w-100 py-2 shadow-sm">
              <i class="bi bi-shield-check me-1"></i> Verify Code
            </button>
          </div>
        </form>
      </div>

      <?php if ($searched && $record): ?>
        <?php
          $certTitle = $record['certificate_title'] ?: ($record['quiz_title'] ?? ($record['tournament_title'] ?? 'Academic Award'));
          $certTypeLabel = match ($record['cert_type'] ?? '') {
            'tournament_champion' => 'Tournament Champion Gold Medallion',
            'tournament_participant' => 'Tournament Participant Citation',
            'battle' => '1v1 Duel Winner Honor',
            default => 'Certificate of Academic Excellence',
          };
        ?>
        <!-- Verified Success Card -->
        <div class="qc-card p-4 shadow-lg border-2 border-success position-relative" style="background: linear-gradient(180deg, rgba(16, 185, 129, 0.08) 0%, var(--qc-surface) 100%);">
          
          <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom border-success border-opacity-25">
            <div class="qc-icon mb-0 bg-success text-white flex-shrink-0" style="width: 52px; height: 52px; font-size: 1.5rem;">
              <i class="bi bi-check-lg"></i>
            </div>
            <div>
              <span class="badge bg-success px-2 py-1 rounded-pill mb-1">
                <i class="bi bi-shield-fill-check me-1"></i> OFFICIAL & AUTHENTIC RECORD
              </span>
              <h5 class="fw-bold mb-0 text-white"><?= e($certTypeLabel) ?></h5>
              <small class="text-muted">Issued on <?= e(date('F d, Y \a\t h:i A', strtotime($record['issued_at']))) ?></small>
            </div>
          </div>

          <div class="table-responsive mb-4">
          <table class="qc-table mb-0">
            <tbody>
              <tr>
                <th style="width: 35%;">Credential Code</th>
                <td><code class="fw-bold text-amber fs-6"><?= e($record['certificate_code']) ?></code></td>
              </tr>
              <tr>
                <th>Awarded To</th>
                <td><strong class="text-white"><?= e($record['student']) ?></strong> (<?= e($record['class'] ?? 'Student') ?>)</td>
              </tr>
              <tr>
                <th>Subject / Event</th>
                <td><strong class="text-amber"><?= e($certTitle) ?></strong></td>
              </tr>
              <?php if (!empty($record['percentage'])): ?>
                <tr>
                  <th>Score Achieved</th>
                  <td>
                    <span class="fw-bold text-success"><?= round((float)$record['percentage'], 1) ?>%</span>
                    <span class="text-muted small ms-1">(<?= (int)$record['score'] ?> / <?= (int)$record['total_marks'] ?> marks)</span>
                  </td>
                </tr>
              <?php elseif (!empty($record['score_text'])): ?>
                <tr>
                  <th>Result Summary</th>
                  <td><strong class="text-white"><?= e($record['score_text']) ?></strong></td>
                </tr>
              <?php endif; ?>
              <tr>
                <th>Issuing Institution</th>
                <td>Government Polytechnic, Porbandar &middot; QuizCraft</td>
              </tr>
            </tbody>
          </table>
          </div>

          <div class="d-flex gap-2 justify-content-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
              <i class="bi bi-printer me-1"></i> Print Verification
            </button>
          </div>

        </div>

      <?php elseif ($searched && !$record): ?>
        <!-- Invalid Code Alert -->
        <div class="qc-card p-4 shadow-sm border-2 border-danger text-center" style="background: linear-gradient(180deg, rgba(239, 68, 68, 0.08) 0%, var(--qc-surface) 100%);">
          <div class="qc-icon mx-auto mb-3 bg-danger bg-opacity-10 text-danger" style="width: 54px; height: 54px; font-size: 1.5rem;">
            <i class="bi bi-x-circle-fill"></i>
          </div>
          <h5 class="fw-bold text-danger mb-1">Certificate Not Found</h5>
          <p class="text-muted small mb-0">
            No institutional record matched code <code><?= e($code) ?></code>.<br>
            Please check for typos and verify that the full code prefix is included.
          </p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
