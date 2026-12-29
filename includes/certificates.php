<?php
/**
 * QuizCraft — unified certificates (quiz / battle / tournament)
 */
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/pdf_core.php';
require_once __DIR__ . '/qr_matrix.php';
require_once __DIR__ . '/certificate_pdf.php';

function ensure_certificate_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

function cert_code(string $prefix = 'QC'): string
{
  return strtoupper($prefix) . '-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function cert_verify_url(string $code): string
{
  return base_url('verify.php?code=' . urlencode($code));
}

/** QR image URL (no PHP extension needed) */
function cert_qr_url(string $code, int $size = 160): string
{
  $data = urlencode(cert_verify_url($code));
  return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&margin=8&data={$data}";
}

/**
 * Issue certificate (DB) — returns row or existing
 */
function issue_certificate(
  mysqli $conn,
  int $userId,
  string $type,          // quiz | battle | tournament_champion | tournament_participant
  int $refId,
  string $title,
  string $subtitle = '',
  string $scoreText = '',
  int $quizId = 0,
  int $resultId = 0
): array {
  ensure_certificate_schema($conn);

  $existing = db_one(
    $conn,
    'SELECT * FROM certificates WHERE user_id=? AND type=? AND ref_id=?',
    'isi',
    [$userId, $type, $refId]
  );
  if ($existing) {
    return $existing;
  }

  $prefix = match ($type) {
    'tournament_champion' => 'TCH',
    'tournament_participant' => 'TPR',
    'battle' => 'BTL',
    default => 'QZ',
  };
  $code = cert_code($prefix);

  $id = db_exec(
    $conn,
    'INSERT INTO certificates (user_id, quiz_id, result_id, type, ref_id, title, subtitle, score_text, certificate_code, issued_at)
         VALUES (?,?,?,?,?,?,?,?,?,NOW())',
    'iiisissss',
    [$userId, $quizId, $resultId, $type, $refId, $title, $subtitle, $scoreText, $code]
  );


  return db_one($conn, 'SELECT * FROM certificates WHERE id=?', 'i', [$id]) ?: [
    'id' => $id,
    'user_id' => $userId,
    'type' => $type,
    'ref_id' => $refId,
    'title' => $title,
    'subtitle' => $subtitle,
    'score_text' => $scoreText,
    'certificate_code' => $code,
    'issued_at' => date('Y-m-d H:i:s'),
  ];
}

/**
 * Resolves the dynamic student/recipient name for any certificate.
 */
function get_certificate_student_name(mysqli $conn, array $cert): string
{
  $userId = (int) ($cert['user_id'] ?? 0);
  $certCode = trim($cert['certificate_code'] ?? '');
  $resultId = (int) ($cert['result_id'] ?? 0);

  // 1. Direct from cert if already provided and not generic
  if (!empty($cert['student_name']) && !in_array(trim($cert['student_name']), ['Student', 'Certified Scholar', 'Scholar'], true)) {
    return trim($cert['student_name']);
  }

  // 2. Direct from users table by user_id
  if ($userId > 0) {
    $u = db_one($conn, 'SELECT name FROM users WHERE id = ?', 'i', [$userId]);
    if (!empty($u['name'])) {
      return trim($u['name']);
    }
  }

  // 3. From results table linked to cert
  if ($resultId > 0) {
    $ru = db_one($conn, 'SELECT u.name FROM results r JOIN users u ON u.id = r.user_id WHERE r.id = ?', 'i', [$resultId]);
    if (!empty($ru['name'])) {
      return trim($ru['name']);
    }
  }

  // 4. From pending_registrations by user_id
  if ($userId > 0) {
    $pr = db_one($conn, 'SELECT name FROM pending_registrations WHERE id = ?', 'i', [$userId]);
    if (!empty($pr['name'])) {
      return trim($pr['name']);
    }
  }

  // 5. From audit_logs by user_id -> email -> users/pending name
  if ($userId > 0) {
    $log = db_one($conn, 'SELECT gmail_id FROM audit_logs WHERE user_id = ? AND gmail_id != "" ORDER BY id DESC LIMIT 1', 'i', [$userId]);
    if (!empty($log['gmail_id'])) {
      $u2 = db_one($conn, 'SELECT name FROM users WHERE email = ?', 's', [$log['gmail_id']]);
      if (!empty($u2['name'])) {
        return trim($u2['name']);
      }
      $pr2 = db_one($conn, 'SELECT name FROM pending_registrations WHERE email = ?', 's', [$log['gmail_id']]);
      if (!empty($pr2['name'])) {
        return trim($pr2['name']);
      }
    }
  }

  // 6. From notifications linked to this certificate code
  if ($certCode !== '') {
    $notif = db_one($conn, 'SELECT user_id, message FROM notifications WHERE link_url LIKE ?', 's', ['%' . $certCode . '%']);
    if ($notif && !empty($notif['user_id'])) {
      $nid = (int) $notif['user_id'];
      $nu = db_one($conn, 'SELECT name FROM users WHERE id = ?', 'i', [$nid]);
      if (!empty($nu['name'])) return trim($nu['name']);
      $npr = db_one($conn, 'SELECT name FROM pending_registrations WHERE id = ?', 'i', [$nid]);
      if (!empty($npr['name'])) return trim($npr['name']);
    }
  }

  // 7. If currently logged in as student
  if (function_exists('is_logged_in') && is_logged_in()) {
    $me = current_user();
    if (!empty($me['name']) && ($userId === 0 || $userId === (int)($me['id'] ?? 0))) {
      return trim($me['name']);
    }
  }

  return !empty($cert['student_name']) ? trim($cert['student_name']) : 'Student';
}

/**
 * Modern light royal-blue, cyan-wave, crimson-ribbon & gold-seal certificate
 * (mobile-friendly HTML email + printable web view).
 */
function certificate_html(array $cert, array $user = [], bool $forEmail = false, array $signer = []): string
{
  global $conn;
  $name = trim($user['name'] ?? '');
  if (($name === '' || in_array($name, ['Student', 'Certified Scholar', 'Scholar'], true)) && isset($conn) && $conn instanceof mysqli) {
    $name = get_certificate_student_name($conn, $cert);
  }
  if ($name === '') {
    $name = 'Student';
  }
  if (empty($signer) && isset($conn) && $conn instanceof mysqli) {
    $signer = qc_resolve_signatory($conn, $cert);
  }
  $signerNameRaw = trim((string)($signer['name'] ?? $cert['signer_name'] ?? 'Administrator')) ?: 'Administrator';
  $signerRoleRaw = trim((string)($signer['role'] ?? $cert['signer_role'] ?? 'Administrator')) ?: 'Administrator';
  $signerName = htmlspecialchars($signerNameRaw, ENT_QUOTES, 'UTF-8');
  $signerRole = htmlspecialchars($signerRoleRaw, ENT_QUOTES, 'UTF-8');

  $enrollmentRaw = trim((string)($user['enrollment_number'] ?? $cert['enrollment_number'] ?? ''));
  $enrollmentHtml = $enrollmentRaw !== ''
    ? '<div style="margin-top:6px;color:#475569;font-size:12px;font-weight:600;">Enrollment No.: ' . htmlspecialchars($enrollmentRaw, ENT_QUOTES, 'UTF-8') . '</div>'
    : '';

  $rawName = $name;
  $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
  $title = htmlspecialchars($cert['title'] ?? '', ENT_QUOTES, 'UTF-8');
  $sub = htmlspecialchars($cert['subtitle'] ?? '', ENT_QUOTES, 'UTF-8');
  $score = htmlspecialchars($cert['score_text'] ?? '', ENT_QUOTES, 'UTF-8');
  $codeRaw = (string)($cert['certificate_code'] ?? '');
  $code = htmlspecialchars($codeRaw, ENT_QUOTES, 'UTF-8');
  $date = date('d M Y', strtotime($cert['issued_at'] ?? 'now'));
  $qr = cert_qr_url($codeRaw, 140);
  $verifyUrlRaw = cert_verify_url($codeRaw);
  $verify = htmlspecialchars($verifyUrlRaw, ENT_QUOTES, 'UTF-8');
  $downloadPdfUrl = htmlspecialchars(base_url('certificate.php?code=' . urlencode($codeRaw) . '&download=pdf'), ENT_QUOTES, 'UTF-8');

  $goldRibbonText = match ($cert['type'] ?? '') {
    'tournament_champion'    => 'OF CHAMPIONSHIP',
    'tournament_participant' => 'OF PARTICIPATION',
    'battle'                 => 'OF VICTORY',
    default                  => 'OF ACHIEVEMENT',
  };
  $actionPhrase = match ($cert['type'] ?? '') {
    'tournament_champion'    => 'won the Champion title in',
    'tournament_participant' => 'successfully participated in',
    'battle'                 => 'won the 1v1 Quiz Battle in',
    default                  => 'successfully completed the quiz',
  };

  $descParts = array_filter([
    $score !== '' ? '<strong>' . $score . '</strong>' : ($sub !== '' ? $sub : ''),
    $enrollmentRaw !== '' ? 'Enrollment: ' . htmlspecialchars($enrollmentRaw, ENT_QUOTES, 'UTF-8') : '',
  ]);
  $descHtml = implode(' &nbsp;|&nbsp; ', $descParts);

  $instParts = array_filter([
    trim((string)($cert['department_name'] ?? '')),
    trim((string)($cert['college_name'] ?? '')),
  ]);
  $instLine = $instParts ? '<div style="margin-top:6px;color:#475569;font-size:12px;font-weight:600;">' . htmlspecialchars(implode(' | ', $instParts), ENT_QUOTES, 'UTF-8') . '</div>' : '';

  $qrVisualHtml = '';
  if (!$forEmail && function_exists('qc_qr_svg')) {
    $svg = qc_qr_svg($verifyUrlRaw, 84, '#0A2241');
    if ($svg !== '') {
      $qrVisualHtml = $svg;
    }
  }
  if ($qrVisualHtml === '') {
    $qrVisualHtml = '<img src="' . $qr . '" alt="QR ' . $code . '" width="84" height="84" style="width:84px;height:84px;background:#fff;display:block;margin:0 auto;">';
  }

  $printBtn = $forEmail ? '' : '
      <div class="no-print" style="text-align:center;margin:10px 0 22px;display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
        <a href="' . $downloadPdfUrl . '" style="background:linear-gradient(135deg,#0A2241,#163C6B);color:#F4D474;border:1px solid #D9AD44;padding:11px 22px;border-radius:999px;font-weight:700;text-decoration:none;box-shadow:0 8px 20px rgba(10,34,65,.28);font-family:system-ui,sans-serif;font-size:14px;">
          &#11015; Download PDF Certificate
        </a>
        <button onclick="window.print()" style="background:#FCFBF7;color:#0A2241;border:1.5px solid #D9AD44;padding:10px 20px;border-radius:999px;font-weight:700;cursor:pointer;font-family:system-ui,sans-serif;font-size:14px;">
          Print
        </button>
        <a href="' . $verify . '" style="background:#fff;color:#0A2241;border:1px solid #cbd5e1;padding:10px 18px;border-radius:999px;font-weight:600;text-decoration:none;font-family:system-ui,sans-serif;font-size:14px;">
          Verify Online
        </a>
      </div>';

  $emailAttachBanner = $forEmail ? '
      <div style="background:#fffbeb;border:1px solid #f59e0b;border-radius:10px;padding:10px 14px;margin:0 auto 16px;max-width:720px;text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#0A2241;">
        <strong>&#128206; Printable PDF Certificate Attached!</strong> Download the attached PDF below to save, print, or share. Scan the QR code anytime to verify authenticity.
      </div>' : '';

  return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificate — {$name}</title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    padding: 20px 12px;
    background: #e7e5de;
    font-family: Arial, Helvetica, sans-serif;
    color: #0A2241;
  }
  .qc-cert-card {
    max-width: 820px;
    margin: 0 auto;
    background: #FCFBF7;
    border-radius: 12px;
    overflow: hidden;
    border: 2.5px solid #D9AD44;
    box-shadow: 0 22px 52px rgba(10, 34, 65, 0.22);
  }
  @media (max-width: 640px) {
    body { padding: 10px 6px !important; }
    .qc-cert-body { padding: 20px 14px 18px !important; }
    .qc-cert-banner-title { font-size: 28px !important; letter-spacing: 0.04em !important; }
    .qc-cert-banner-sub { font-size: 13px !important; }
    .qc-cert-name { font-size: 28px !important; }
    .qc-cert-col { display: block !important; width: 100% !important; text-align: center !important; padding: 10px 0 !important; }
    .qc-well-done { font-size: 22px !important; }
  }
  @media print {
    @page { size: landscape; margin: 6mm; }
    html, body { background: #fff !important; padding: 0 !important; margin: 0 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    .no-print { display: none !important; }
    .qc-cert-card { box-shadow: none !important; max-width: 100% !important; border: 2px solid #D9AD44 !important; page-break-inside: avoid !important; }
  }
</style>
</head>
<body style="margin:0;padding:20px 12px;background:#e7e5de;font-family:Arial,Helvetica,sans-serif;color:#0A2241;">
{$printBtn}
{$emailAttachBanner}
  <table role="presentation" cellpadding="0" cellspacing="0" width="100%" class="qc-cert-card" style="max-width:820px;margin:0 auto;background:#FCFBF7;border-radius:12px;overflow:hidden;border:2.5px solid #D9AD44;border-collapse:collapse;">
    <!-- Top Navy & Gold Ribbon Accent Bar -->
    <tr>
      <td style="background:linear-gradient(90deg,#0A2241 0%,#0A2241 34%,#D9AD44 34%,#F4D474 44%,#D9AD44 56%,#0A2241 56%,#0A2241 100%);height:12px;font-size:0;line-height:0;">&nbsp;</td>
    </tr>
    <tr>
      <td class="qc-cert-body" style="padding:26px 34px 22px;background:#FCFBF7;">
        <!-- Top Brand + Trophy Row -->
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin-bottom:6px;">
          <tr>
            <td width="30%" align="left" style="vertical-align:top;font-size:18px;color:#93B8D8;font-weight:800;">
              &#9733; <span style="color:#D9AD44;font-size:14px;">&#9733;</span>
            </td>
            <td width="40%" align="center" style="vertical-align:middle;">
              <div style="font-size:34px;line-height:1;">&#127942;</div>
            </td>
            <td width="30%" align="right" style="vertical-align:top;">
              <span style="display:inline-block;background:#0A2241;color:#FFFFFF;font-weight:800;font-size:12px;padding:5px 10px;border-radius:6px;border:1px solid #D9AD44;">Quiz<span style="color:#F4D474;">Craft</span></span>
            </td>
          </tr>
        </table>

        <!-- Navy & Gold Double Ribbon Banner -->
        <div style="text-align:center;margin:2px auto 14px;max-width:440px;">
          <div class="qc-cert-banner-title" style="background:#0A2241;color:#FFFFFF;font-family:Georgia,'Times New Roman',serif;font-size:38px;font-weight:700;letter-spacing:0.06em;padding:10px 24px;border-radius:8px;border-top:2px solid #D9AD44;border-bottom:2px solid #D9AD44;">
            CERTIFICATE
          </div>
          <div class="qc-cert-banner-sub" style="display:inline-block;background:linear-gradient(90deg,#C9982E,#F4D474,#C9982E);color:#0A2241;font-family:Georgia,'Times New Roman',serif;font-size:15px;font-weight:700;letter-spacing:0.12em;padding:6px 26px;margin-top:-6px;border-radius:4px;">
            {$goldRibbonText}
          </div>
        </div>

        <!-- Recipient -->
        <div style="text-align:center;margin-top:12px;">
          <div style="font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:16px;color:#0A2241;">This is to certify that</div>
          <div class="qc-cert-name" style="font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:36px;font-weight:700;color:#0A2241;margin:8px auto 6px;padding:0 24px 6px;display:inline-block;border-bottom:2px solid #0A2241;min-width:240px;">{$name}</div>
        </div>

        <!-- Achievement Copy -->
        <div style="text-align:center;max-width:560px;margin:12px auto 0;">
          <div style="font-family:Georgia,'Times New Roman',serif;font-size:15px;color:#0A2241;line-height:1.5;">
            <em>has {$actionPhrase}</em> <strong>{$title}</strong>
          </div>
          <div style="font-size:13px;line-height:1.5;color:#334155;margin-top:6px;">{$descHtml}</div>
          {$instLine}
          <div class="qc-well-done" style="font-family:Georgia,'Times New Roman',serif;font-style:italic;font-weight:700;font-size:26px;color:#0A2241;margin:14px auto 4px;border-bottom:1.5px solid #D9AD44;display:inline-block;padding:0 18px 2px;">Well Done!</div>
        </div>

        <!-- Bottom Footer: QR Verification Card | Plain-Name Signer | Gold Star Seal | Date -->
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-top:20px;border-collapse:collapse;">
          <tr>
            <td class="qc-cert-col" width="24%" align="center" style="vertical-align:bottom;padding:6px;">
              <div style="display:inline-block;background:#ffffff;border:1.5px solid #D9AD44;border-radius:8px;overflow:hidden;padding-bottom:5px;width:104px;">
                <div style="background:#0A2241;color:#fff;font-size:8px;font-weight:800;letter-spacing:0.08em;padding:3px 4px;">SCAN TO VERIFY</div>
                <div style="padding:5px 6px 2px;">{$qrVisualHtml}</div>
                <div style="font-family:monospace;font-size:8px;font-weight:700;color:#0A2241;">{$code}</div>
              </div>
            </td>
            <td class="qc-cert-col" width="28%" align="center" style="vertical-align:bottom;padding:8px;">
              <div style="font-family:Arial,Helvetica,sans-serif;font-style:normal;font-size:15px;font-weight:700;color:#0A2241;padding-bottom:6px;border-bottom:1.5px solid #0A2241;width:140px;margin:0 auto;">{$signerName}</div>
              <div style="font-size:11px;color:#334155;margin-top:6px;">{$signerRole}</div>
            </td>
            <td class="qc-cert-col" width="20%" align="center" style="vertical-align:bottom;padding:6px;">
              <div style="width:62px;height:62px;line-height:62px;margin:0 auto;border-radius:50%;background:radial-gradient(circle,#F4D474,#D9AD44,#B08022);border:3px double #0A2241;color:#78350F;font-size:26px;text-align:center;box-shadow:0 4px 10px rgba(10,34,65,.18);">&#9733;</div>
              <div style="font-size:9px;color:#0A2241;font-weight:700;letter-spacing:0.08em;margin-top:4px;">VERIFIED</div>
            </td>
            <td class="qc-cert-col" width="28%" align="center" style="vertical-align:bottom;padding:8px;">
              <div style="font-size:14px;font-weight:700;color:#0A2241;padding-bottom:6px;border-bottom:1.5px solid #0A2241;width:140px;margin:0 auto;">{$date}</div>
              <div style="font-size:11px;color:#334155;margin-top:6px;">Date</div>
            </td>
          </tr>
        </table>

        <!-- Verify Online Button -->
        <div style="text-align:center;margin-top:16px;">
          <a href="{$verify}" style="display:inline-block;background:#0A2241;color:#F4D474;border:1px solid #D9AD44;text-decoration:none;font-size:12px;font-weight:700;padding:8px 20px;border-radius:999px;">
            Verify Certificate Online
          </a>
        </div>
      </td>
    </tr>
    <!-- Bottom Navy & Gold Ribbon Accent Bar -->
    <tr>
      <td style="background:linear-gradient(90deg,#0A2241 0%,#163C6B 50%,#D9AD44 100%);padding:6px 18px;text-align:center;color:#F8FAFC;font-size:10px;letter-spacing:0.08em;">
        QUIZCRAFT OFFICIAL AUTHENTICATED CREDENTIAL &middot; {$code}
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}

/**
 * Emails an existing certificate row with its printable A4 landscape PDF attached.
 * Returns [bool $sent, string $message].
 */
function email_certificate_with_pdf(mysqli $conn, array $cert, array $user = []): array
{
  $userId = (int) ($user['id'] ?? $cert['user_id'] ?? 0);
  if (empty($user['email']) || empty($user['college_name']) || empty($user['department_name']) || empty($user['enrollment_number'])) {
    if ($userId > 0) {
      $dbUser = db_one(
        $conn,
        'SELECT u.id, u.name, u.email, col.name AS college_name, d.name AS department_name, p.enrollment_number
         FROM users u
         LEFT JOIN user_profiles p ON p.user_id = u.id
         LEFT JOIN colleges col ON col.id = u.college_id
         LEFT JOIN departments d ON d.id = u.department_id
         WHERE u.id = ?',
        'i',
        [$userId]
      );
      if ($dbUser) {
        $user = array_merge($dbUser, array_filter($user, static fn($v) => $v !== null && $v !== ''));
      }
    }
  }
  $email = (string) ($user['email'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return [false, 'Recipient does not have a valid email address.'];
  }

  if (empty($cert['college_name']) && !empty($user['college_name'])) {
    $cert['college_name'] = $user['college_name'];
  }
  if (empty($cert['department_name']) && !empty($user['department_name'])) {
    $cert['department_name'] = $user['department_name'];
  }
  if (empty($cert['enrollment_number']) && !empty($user['enrollment_number'])) {
    $cert['enrollment_number'] = $user['enrollment_number'];
  }

  $signer = qc_resolve_signatory($conn, $cert);
  $type = (string) ($cert['type'] ?? 'quiz');
  $title = (string) ($cert['title'] ?? 'Achievement');
  $subject = match ($type) {
    'tournament_champion'    => 'Champion Certificate — ' . $title,
    'tournament_participant' => 'Participation Certificate — ' . $title,
    'battle'                 => 'Battle Victory Certificate — ' . $title,
    default                  => 'Quiz Certificate — ' . $title,
  };

  $safeName = preg_replace('/[^A-Za-z0-9]+/', '_', trim((string)($user['name'] ?? 'Student')));
  $safeCode = preg_replace('/[^A-Za-z0-9-]+/', '_', (string)($cert['certificate_code'] ?? 'CERT'));
  $pdfBytes = qc_build_certificate_pdf($cert, $user, $signer);
  $filename = 'QuizCraft_Certificate_' . trim($safeName, '_') . '_' . trim($safeCode, '_') . '.pdf';

  $html = certificate_html($cert, $user, true, $signer);
  $html = str_replace(
    'Download the attached PDF below to save, print, or share with faculty.',
    'Attached PDF: <strong>' . htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') . '</strong> &mdash; download it below to save, print, or share.',
    $html
  );

  if (function_exists('send_mail_with_attachment') && $pdfBytes !== '') {
    return send_mail_with_attachment($email, $subject, $html, $pdfBytes, $filename, 'application/pdf');
  }
  return send_mail($email, $subject, $html);
}

/**
 * Issue + email certificate (with downloadable PDF attached)
 */
function issue_and_email_certificate(
  mysqli $conn,
  int $userId,
  string $type,
  int $refId,
  string $title,
  string $subtitle = '',
  string $scoreText = '',
  int $quizId = 0,
  int $resultId = 0
): ?array {
  $user = db_one(
      $conn,
      'SELECT u.id, u.name, u.email, col.name AS college_name, d.name AS department_name, p.enrollment_number
       FROM users u
       LEFT JOIN user_profiles p ON p.user_id = u.id
       LEFT JOIN colleges col ON col.id = u.college_id
       LEFT JOIN departments d ON d.id = u.department_id
       WHERE u.id = ?',
      'i',
      [$userId]
  );
  if (!$user) {
    return null;
  }

  $cert = issue_certificate($conn, $userId, $type, $refId, $title, $subtitle, $scoreText, $quizId, $resultId);
  email_certificate_with_pdf($conn, $cert, $user);
  notify_user(
    $conn,
    $userId,
    'New certificate',
    'Your certificate is ready: ' . $title,
    base_url('certificate.php?code=' . urlencode($cert['certificate_code'])),
    'certificate'
  );
  return $cert;
}