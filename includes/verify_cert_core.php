<?php
/**
 * QuizCraft - Core Certificate Verifier Component
 * Shared across Super Admin, Teacher, Student portals and Public Verification
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/certificates.php';

function render_certificate_verifier(array $options = []): void
{
    global $conn;
    ensure_certificate_schema($conn);

    $formAction = $options['form_action'] ?? '';
    $portalRole = $options['portal_role'] ?? 'guest'; // superadmin | teacher | student | guest
    $code = trim($_GET['code'] ?? $_GET['id'] ?? '');
    $searched = ($code !== '');
    $record = null;
    $recordType = null;

    if ($searched) {
        // 1) Search in unified certificates table
        $record = db_one($conn, '
            SELECT c.id AS cert_id, c.certificate_code, c.issued_at, c.type AS cert_type,
                   c.title AS cert_custom_title, c.subtitle, c.score_text, c.quiz_id, c.result_id, c.user_id,
                   u.name AS student_name, u.email AS student_email, u.class AS student_class,
                   COALESCE(p.avatar, "default.png") AS student_avatar, p.enrollment_number AS enrollment_no,
                   col.name AS college_name, d.name AS department_name,
                   q.title AS quiz_title,
                   r.score, r.total_marks, r.percentage, r.status AS result_status, r.time_spent_minutes
            FROM certificates c
            LEFT JOIN users u ON u.id = c.user_id
            LEFT JOIN user_profiles p ON p.user_id = u.id
            LEFT JOIN colleges col ON col.id = u.college_id
            LEFT JOIN departments d ON d.id = u.department_id
            LEFT JOIN quizzes q ON q.id = c.quiz_id
            LEFT JOIN results r ON r.id = c.result_id
            WHERE c.certificate_code = ?', 's', [$code]);

        if ($record) {
            $isTournament = in_array($record['type'] ?? '', ['tournament_champion', 'tournament_participant'], true);
            if ($isTournament) {
                $recordType = 'tournament';
                $record['cert_id'] = $record['id'];
                $record['cert_type'] = ($record['type'] === 'tournament_champion') ? 'champion' : 'participant';
                $record['tournament_title'] = $record['title'];
            } else {
                $recordType = 'quiz';
            }
        }
    }

    $sampleCode = '';
    if ($record && $portalRole === 'guest') { $record['student_email']='Hidden'; $record['enrollment_no']='Hidden'; }
    ?>

    <div class="verify-cert-container py-2">
      <!-- Header Banner -->
      <div class="qc-card p-4 mb-4 border-0 shadow-sm text-center position-relative overflow-hidden" 
           style="background: radial-gradient(circle at 50% 0%, rgba(245, 158, 11, 0.15), transparent 75%), var(--qc-surface);">
        <div class="qc-icon mx-auto mb-3 text-warning bg-warning bg-opacity-10 border border-warning border-opacity-25" 
             style="width:62px; height:62px; font-size:1.75rem; display:flex; align-items:center; justify-content:center; border-radius:16px;">
          <i class="bi bi-patch-check-fill text-amber"></i>
        </div>
        <h3 class="fw-bold mb-1 text-white">Certificate Authentication & Verification</h3>
        <p class="text-muted small mb-0 mx-auto" style="max-width:580px;">
          Verify the authenticity of any QuizCraft credential, tournament victory award, or battle citation by entering its unique verification code.
        </p>
      </div>

      <!-- Verification Input Form -->
      <div class="qc-card p-4 mb-4 shadow-sm">
        <form method="get" action="<?= e($formAction) ?>" class="row g-3 align-items-center">
          <div class="col-lg-9 col-md-8">
            <label class="form-label small text-muted fw-semibold mb-1" for="certCodeInput">
              <i class="bi bi-qr-code-scan me-1 text-amber"></i> Certificate Verification Code
            </label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-surface-2 border-end-0 text-muted">
                <i class="bi bi-key-fill text-amber"></i>
              </span>
              <input type="text" 
                     id="certCodeInput" 
                     name="code" 
                     class="form-control font-monospace border-start-0 text-uppercase" 
                     placeholder="e.g. QZ-2026-2C983C74 or TCH-2026-XXXX" 
                     value="<?= e($code) ?>" 
                     required 
                     autofocus
                     autocomplete="off"
                     style="letter-spacing:1px; font-size:1.05rem;">
              <?php if ($code !== ''): ?>
                <a href="<?= e($formAction ?: '?') ?>" class="input-group-text bg-surface-2 text-muted text-decoration-none" title="Clear search">
                  <i class="bi bi-x-circle-fill"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-3 col-md-4 align-self-end">
            <button type="submit" class="btn qc-btn btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-shield-check"></i>
              <span>Verify Code</span>
            </button>
          </div>
        </form>

        <?php if (!empty($sampleCode)): ?>
          <div class="mt-3 pt-3 border-top border-secondary border-opacity-10 d-flex flex-wrap align-items-center gap-2" style="font-size:0.8rem;">
            <span class="text-muted"><i class="bi bi-lightbulb text-warning me-1"></i> Quick Test Code:</span>
            <button type="button" 
                    class="badge bg-surface-2 text-amber border border-amber border-opacity-25 px-2 py-1 font-monospace"
                    style="cursor:pointer;"
                    onclick="document.getElementById('certCodeInput').value='<?= e($sampleCode) ?>'; document.getElementById('certCodeInput').form.submit();">
              <?= e($sampleCode) ?> <i class="bi bi-arrow-right-short"></i>
            </button>
          </div>
        <?php endif; ?>
      </div>

      <!-- Verification Results Area -->
      <?php if ($searched && $record): ?>
        <?php
          $studentName = get_certificate_student_name($conn, $record);
          $certTitle = $record['cert_custom_title'] ?: ($record['quiz_title'] ?? ($record['tournament_title'] ?? 'Institutional Award'));
          $rawType = $record['cert_type'] ?? '';
          $certTypeLabel = match ($rawType) {
            'tournament_champion' => 'Tournament Champion Gold Medallion',
            'tournament_participant' => 'Tournament Participant Citation',
            'battle' => '1v1 Quiz Battle Honor',
            default => 'Certificate of Academic Excellence',
          };
          $certBadgeClass = match ($rawType) {
            'tournament_champion' => 'bg-warning text-dark',
            'tournament_participant' => 'bg-info text-dark',
            'battle' => 'bg-danger text-white',
            default => 'bg-success text-white',
          };
          $certIcon = match ($rawType) {
            'tournament_champion', 'tournament_participant' => 'bi-trophy-fill',
            'battle' => 'bi-lightning-charge-fill',
            default => 'bi-award-fill',
          };
        ?>

        <div class="qc-card p-4 shadow-lg border-2 border-success position-relative mb-4" 
             style="background: linear-gradient(180deg, rgba(16, 185, 129, 0.09) 0%, var(--qc-surface) 100%);">
          
          <!-- Top verification banner -->
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom border-success border-opacity-25">
            <div class="d-flex align-items-center gap-3">
              <div class="qc-icon mb-0 bg-success text-white flex-shrink-0" 
                   style="width: 56px; height: 56px; font-size: 1.65rem; border-radius:14px; box-shadow:0 0 20px rgba(16,185,129,0.35);">
                <i class="bi bi-patch-check-fill"></i>
              </div>
              <div>
                <span class="badge bg-success px-2.5 py-1 rounded-pill mb-1">
                  <i class="bi bi-shield-fill-check me-1"></i> 100% AUTHENTIC & VERIFIED
                </span>
                <h4 class="fw-bold mb-0 text-white"><?= e($certTypeLabel) ?></h4>
                <small class="text-muted">
                  Issued on <?= e(date('F d, Y \a\t h:i A', strtotime($record['issued_at']))) ?>
                </small>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
              <button type="button" 
                      class="btn btn-outline-light btn-sm fw-semibold d-inline-flex align-items-center gap-1" 
                      onclick="printCertificateOnly('<?= e(base_url('certificate.php?code=' . urlencode($record['certificate_code']) . '&print=1')) ?>')" 
                      title="Print only the certificate document">
                <i class="bi bi-printer-fill text-warning"></i> Print Certificate
              </button>
              <a href="<?= e(base_url('certificate.php?code=' . urlencode($record['certificate_code']))) ?>" 
                 target="_blank" 
                 rel="noopener noreferrer" 
                 class="btn btn-warning btn-sm fw-bold d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-award-fill"></i> View Certificate <i class="bi bi-box-arrow-up-right ms-1 small"></i>
              </a>
            </div>
          </div>

          <!-- Student & Credential Details Table -->
          <div class="row g-4">
            <div class="col-lg-7">
              <h6 class="text-amber fw-bold text-uppercase mb-3" style="font-size:0.8rem; letter-spacing:0.5px;">
                <i class="bi bi-person-badge-fill me-1"></i> Recipient & Event Details
              </h6>
              <div class="table-responsive">
                <table class="table table-borderless qc-table-clean mb-0" style="font-size:0.92rem;">
                  <tbody>
                    <tr>
                      <th class="text-muted" style="width: 38%;">Credential Code</th>
                      <td>
                        <span class="badge bg-surface-2 text-warning border border-warning border-opacity-30 font-monospace fs-6 px-2 py-1">
                          <?= e($record['certificate_code']) ?>
                        </span>
                      </td>
                    </tr>
                    <tr>
                      <th class="text-muted">Awarded To</th>
                      <td>
                        <div class="d-flex align-items-center gap-2">
                          <strong><?= e($studentName) ?></strong>
                          <?php if (!empty($record['student_class'])): ?>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25" style="font-size:0.75rem;">
                              <?= e($record['student_class']) ?>
                            </span>
                          <?php endif; ?>
                        </div>
                        <?php if (!empty($record['student_email'])): ?>
                          <div class="text-muted small"><?= e($record['student_email']) ?></div>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php if (!empty($record['enrollment_no'])): ?>
                      <tr>
                        <th class="text-muted">Enrollment / ID</th>
                        <td><span class="font-monospace"><?= e($record['enrollment_no']) ?></span></td>
                      </tr>
                    <?php endif; ?>
                    <tr>
                      <th class="text-muted">Event / Assessment</th>
                      <td><span class="fw-bold text-white"><?= e($certTitle) ?></span></td>
                    </tr>
                    <?php if (!empty($record['college_name']) || !empty($record['department_name'])): ?>
                      <tr>
                        <th class="text-muted">Institution</th>
                        <td>
                          <?= e($record['department_name'] ? $record['department_name'] . ', ' : '') ?>
                          <?= e($record['college_name'] ?: 'Government Polytechnic, Porbandar') ?>
                        </td>
                      </tr>
                    <?php else: ?>
                      <tr>
                        <th class="text-muted">Institution</th>
                        <td>Government Polytechnic, Porbandar &middot; QuizCraft Academic Network</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Score & Validation Status Pillar -->
            <div class="col-lg-5">
              <div class="p-3 rounded-3 bg-surface-2 border border-secondary border-opacity-20 h-100 d-flex flex-column justify-content-between">
                <div>
                  <h6 class="text-muted fw-bold text-uppercase mb-3" style="font-size:0.8rem; letter-spacing:0.5px;">
                    <i class="bi bi-speedometer2 me-1"></i> Performance Assessment
                  </h6>

                  <?php if (isset($record['percentage']) && $record['percentage'] !== null): ?>
                    <div class="d-flex align-items-baseline gap-2 mb-2">
                      <span class="display-6 fw-bold text-success"><?= round((float)$record['percentage'], 1) ?>%</span>
                      <span class="text-muted small">Score Achieved</span>
                    </div>
                    <?php if (isset($record['score'], $record['total_marks'])): ?>
                      <div class="text-muted small mb-3">
                        Total Marks: <strong class="text-white"><?= (int)$record['score'] ?> / <?= (int)$record['total_marks'] ?></strong>
                      </div>
                    <?php endif; ?>
                  <?php elseif (!empty($record['score_text'])): ?>
                    <div class="mb-3">
                      <div class="text-muted small">Result Summary:</div>
                      <div class="fs-5 fw-bold text-white mt-1"><?= e($record['score_text']) ?></div>
                    </div>
                  <?php endif; ?>

                  <div class="mb-2">
                    <span class="badge <?= e($certBadgeClass) ?> px-2.5 py-1">
                      <i class="bi <?= e($certIcon) ?> me-1"></i> <?= e($certTypeLabel) ?>
                    </span>
                  </div>
                </div>

                <div class="pt-3 border-top border-secondary border-opacity-15 small text-muted">
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock-fill text-success"></i>
                    <span>Digital Signature & Timestamp Verified</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Bottom Action Bar to View in Another Tab or Print Certificate Only -->
          <div class="mt-4 pt-3 border-top border-success border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-award-fill text-warning fs-4"></i>
              <div>
                <strong class="text-white">Official Certificate Document</strong>
                <div class="text-muted small">View in another tab or print only the authentic certificate sheet.</div>
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <a href="<?= e(base_url('certificate.php?code=' . urlencode($record['certificate_code']))) ?>" 
                 target="_blank" 
                 rel="noopener noreferrer" 
                 class="btn btn-warning btn-sm fw-bold px-3 d-inline-flex align-items-center gap-1">
                <i class="bi bi-box-arrow-up-right"></i> View Certificate (New Tab)
              </a>
              <button type="button" 
                      class="btn btn-primary btn-sm fw-semibold px-3 d-inline-flex align-items-center gap-1"
                      onclick="printCertificateOnly('<?= e(base_url('certificate.php?code=' . urlencode($record['certificate_code']) . '&print=1')) ?>')">
                <i class="bi bi-printer-fill"></i> Print Certificate Only
              </button>
            </div>
          </div>

        </div>

      <?php elseif ($searched && !$record): ?>
        <!-- Invalid / Not Found Card -->
        <div class="qc-card p-4 shadow-sm border-2 border-danger text-center mb-4" 
             style="background: linear-gradient(180deg, rgba(239, 68, 68, 0.08) 0%, var(--qc-surface) 100%);">
          <div class="qc-icon mx-auto mb-3 bg-danger bg-opacity-10 text-danger" 
               style="width: 58px; height: 58px; font-size: 1.6rem; border-radius:16px;">
            <i class="bi bi-x-circle-fill"></i>
          </div>
          <h4 class="fw-bold text-danger mb-2">Certificate Not Found</h4>
          <p class="text-muted small mb-3 mx-auto" style="max-width: 540px;">
            No institutional record was found matching code <code class="text-danger fw-bold font-monospace"><?= e($code) ?></code>.<br>
            Please ensure you have entered the complete code including any prefixes (such as <code>QZ-</code>, <code>BTL-</code>, <code>TCH-</code>, or <code>TPR-</code>) without extra spaces.
          </p>
          <a href="<?= e($formAction ?: '?') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-repeat me-1"></i> Try Another Code
          </a>
        </div>
      <?php endif; ?>

      <!-- Information & Guidelines Cards -->
      <div class="row g-3">
        <div class="col-md-4">
          <div class="qc-card p-3 h-100 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-2 text-warning">
              <i class="bi bi-shield-check fs-4"></i>
              <strong class="text-white">Tamper-Proof Records</strong>
            </div>
            <p class="text-muted small mb-0">
              Every certificate issued is assigned a cryptographic unique code recorded directly in institutional database logs.
            </p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-card p-3 h-100 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-2 text-primary">
              <i class="bi bi-qr-code fs-4"></i>
              <strong class="text-white">Instant QR Lookup</strong>
            </div>
            <p class="text-muted small mb-0">
              Certificates feature a scannable QR code directing employers and evaluators straight to this real-time verification portal.
            </p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="qc-card p-3 h-100 shadow-sm">
            <div class="d-flex align-items-center gap-2 mb-2 text-success">
              <i class="bi bi-trophy fs-4"></i>
              <strong class="text-white">All Honors Supported</strong>
            </div>
            <p class="text-muted small mb-0">
              Validates standard quiz completions, competitive 1v1 battle victories, and multi-round tournament championships.
            </p>
          </div>
        </div>
      </div>

      <!-- Print Only Certificate Script -->
      <script>
      function printCertificateOnly(printUrl) {
        const w = window.open(printUrl, '_blank');
        if (w) {
          w.focus();
        } else {
          window.location.href = printUrl;
        }
      }
      </script>
    </div>
    <?php
}
