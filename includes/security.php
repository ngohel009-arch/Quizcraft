<?php
/** Rate limits are persisted; new cookies do not reset the budget. */
function qc_rate_limit(mysqli $conn, string $action, int $limit, int $seconds): void {
    $keys = [hash('sha256', $action . '|ip|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'))];
    $identity = strtolower(trim((string)($_POST['email'] ?? $_SESSION['password_reset_email'] ?? $_SESSION['otp_pending']['email'] ?? '')));
    if ($identity !== '') $keys[] = hash('sha256', $action . '|identity|' . $identity);
    foreach ($keys as $key) {
        db_exec($conn, 'INSERT INTO auth_throttle (bucket_key, hits, expires_at) VALUES (?,1,DATE_ADD(NOW(), INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE hits=IF(expires_at <= NOW(),1,hits+1), expires_at=IF(expires_at <= NOW(),VALUES(expires_at),expires_at)', 'si', [$key,$seconds]);
        $count = (int)db_scalar($conn,'SELECT hits FROM auth_throttle WHERE bucket_key=?','s',[$key]);
        if ($count > $limit) { http_response_code(429); header('Retry-After: '.$seconds); exit('Too many requests. Please wait 15 minutes and try again.'); }
    }
}
/** Validate both bytes and MIME and use a server-selected extension. */
function qc_store_upload(array $file, string $folder, bool $allowPdf = false): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) throw new InvalidArgumentException('Please select a valid upload.');
    if (filesize($file['tmp_name']) > 2 * 1024 * 1024) throw new InvalidArgumentException('The file must be 2 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if ($allowPdf) $types['application/pdf']='pdf';
    if (!isset($types[$mime])) throw new InvalidArgumentException('Unsupported file type.');
    if (str_starts_with($mime,'image/')) {
        $size = @getimagesize($file['tmp_name']);
        if (!$size || $size[0] > 6000 || $size[1] > 6000 || $size[0]*$size[1]>24000000) throw new InvalidArgumentException('Invalid image dimensions.');
    }
    if (!in_array($folder,['avatars','receipts','profiles'],true)) throw new InvalidArgumentException('Invalid upload destination.');
    $dir=QC_ROOT.'/uploads/'.$folder;
    if (!is_dir($dir)) mkdir($dir,0755,true);
    $relative='uploads/'.$folder.'/'.bin2hex(random_bytes(20)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'],QC_ROOT.'/'.$relative)) throw new RuntimeException('Upload could not be saved.');
    return $relative;
}

function qc_assert_quiz_editable(mysqli $conn,int $quizId): void {
    $exists=(int)db_scalar($conn,'SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id=?','i',[$quizId]);
    $graded=(int)db_scalar($conn,'SELECT COUNT(*) FROM results WHERE quiz_id=?','i',[$quizId]);
    if ($exists || $graded) {
        http_response_code(409);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || PHP_SAPI === 'cli') {
            header('Content-Type: application/json');
            echo json_encode(['success'=>false,'message'=>'This quiz has attempts. Duplicate it to change questions or scoring; existing results must remain intact.']);
            exit;
        }
        $backUrl = function_exists('base_url')
            ? base_url((function_exists('is_admin') && is_admin()) ? 'superadmin/admin_quizzes.php' : 'teacher/quizzes.php')
            : 'quizzes.php';
        $editUrl = function_exists('base_url')
            ? base_url(((function_exists('is_admin') && is_admin()) ? 'superadmin/admin_quiz_edit.php?id=' : 'teacher/quiz_edit.php?id=') . $quizId)
            : '#';
        if (function_exists('set_flash')) {
            set_flash('warning', 'This quiz already has student attempts. Questions and scoring are locked to protect existing results — duplicate the quiz to edit a copy.');
        }
        if (!headers_sent()) {
            $theme = $_COOKIE['qc-theme'] ?? 'dark';
            if (!in_array($theme, ['light', 'dark'], true)) {
                $theme = 'dark';
            }
            $homeUrl = function_exists('base_url') ? base_url('index.php') : '#';
            echo '<!doctype html><html lang="en" data-bs-theme="' . htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') . '" class="' . ($theme === 'dark' ? 'dark-mode' : '') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Quiz Locked &middot; QuizCraft</title>';
            echo '<script>(function(){try{var s=localStorage.getItem("qc-theme");if(s==="light"||s==="dark"){document.documentElement.setAttribute("data-bs-theme",s);document.documentElement.classList.toggle("dark-mode",s==="dark");}}catch(e){}})();</script>';
            if (function_exists('base_url')) {
                echo '<link href="' . htmlspecialchars(base_url('assets/vendor/bootstrap.min.css'), ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">';
                echo '<link href="' . htmlspecialchars(base_url('assets/vendor/bootstrap-icons.min.css'), ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">';
                echo '<link href="' . htmlspecialchars(base_url('assets/css/style.css'), ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">';
                echo '<link href="' . htmlspecialchars(base_url('assets/css/platform.css'), ENT_QUOTES, 'UTF-8') . '" rel="stylesheet">';
            }
            echo '</head><body><main class="qc-lock-screen"><div class="qc-lock-card">';
            echo '<a href="' . htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') . '" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-4">';
            echo '<span class="qc-logo"><i class="bi bi-patch-question-fill"></i></span>';
            echo '<span class="fw-bold fs-5">Quiz<span class="text-amber">Craft</span></span></a>';
            echo '<div class="qc-lock-emblem"><i class="bi bi-shield-lock-fill"></i></div>';
            echo '<span class="qc-qstudio-chip is-warning mb-3"><i class="bi bi-lock-fill"></i> Protected Assessment</span>';
            echo '<h3 class="fw-bold mb-2">Questions &amp; Scoring Locked</h3>';
            echo '<p class="text-muted mb-4">This quiz already has student attempts or recorded results, so its questions and scoring rules cannot be modified directly. You can still update <strong>Exam Security Settings</strong> or <strong>Duplicate</strong> the quiz to create an editable copy.</p>';
            echo '<div class="d-flex flex-wrap justify-content-center gap-2">';
            echo '<a href="' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '" class="btn qc-btn px-4"><i class="bi bi-copy me-2"></i>Open Settings &amp; Duplicate</a>';
            echo '<a href="' . htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') . '" class="btn qc-btn-ghost px-4"><i class="bi bi-arrow-left me-2"></i>Back to Quizzes</a>';
            echo '</div></div></main></body></html>';
        } else {
            echo 'This quiz has attempts. Duplicate it to change questions or scoring; existing results must remain intact.';
        }
        exit;
    }
}
