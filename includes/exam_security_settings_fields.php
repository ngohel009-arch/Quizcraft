<?php
$qcSecurityFormValues = is_array($qcSecurityFormValues ?? null)
    ? qc_exam_security_settings($qcSecurityFormValues, qc_exam_security_defaults())
    : qc_exam_security_defaults();
$qcSecurityPrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($qcSecurityPrefix ?? 'qcExam'));
?>
<div class="col-12">
  <div class="p-3 rounded-3 border bg-surface-2">
    <h6 class="fw-bold mb-1"><i class="bi bi-shield-lock text-warning me-1"></i> Examination Security Settings</h6>
    <small class="text-muted d-block mb-3">These settings are copied into each new attempt. Existing attempts keep their original settings.</small>
    <div class="row g-2">
      <?php
      $qcSecurityToggles = [
        'one_question_per_page' => ['One question per page', 'Show one question at a time with Previous / Next navigation.'],
        'randomize_questions' => ['Randomize question order', 'Create a fixed, unique question sequence for each attempt.'],
        'shuffle_options' => ['Shuffle answer options', 'Shuffle MCQ choices while grading against their original option IDs.'],
        'tab_monitor_enabled' => ['Tab-switch monitoring', 'Record page-hidden and supplementary window-blur signals.'],
        'enable_watermark' => ['Screenshot deterrence / watermark', 'Display a subtle student-and-attempt watermark; log Print Screen key events when exposed by the browser.'],
        'enable_policy_notice' => ['Screen-recording policy notice', 'Show the examination content and recording policy to students.'],
        'enable_webcam' => ['Webcam proctoring', 'Request student webcam access during the attempt and save periodic snapshots for staff review.'],
        'require_screen_share' => ['Require screen-sharing permission', 'Students must grant browser screen-sharing permission before viewing or answering questions.'],
      ];
      foreach ($qcSecurityToggles as $qcSecurityKey => [$qcSecurityLabel, $qcSecurityHelp]):
        $qcSecurityId = $qcSecurityPrefix . '_' . $qcSecurityKey;
      ?>
        <div class="col-12 col-md-6">
          <div class="form-check form-switch mb-1">
            <input type="hidden" name="<?= e($qcSecurityKey) ?>" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="<?= e($qcSecurityId) ?>" name="<?= e($qcSecurityKey) ?>" value="1" <?= !empty($qcSecurityFormValues[$qcSecurityKey]) ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold small" for="<?= e($qcSecurityId) ?>"><?= e($qcSecurityLabel) ?></label>
          </div>
          <small class="text-muted d-block ms-4 mb-2"><?= e($qcSecurityHelp) ?></small>
        </div>
      <?php endforeach; ?>
      <div class="col-12 col-md-6">
        <label class="form-label fw-semibold small" for="<?= e($qcSecurityPrefix) ?>_threshold">Tab-switch review threshold</label>
        <input class="form-control form-control-sm" type="number" min="1" max="50" name="tab_monitor_threshold" id="<?= e($qcSecurityPrefix) ?>_threshold" value="<?= (int)$qcSecurityFormValues['tab_monitor_threshold'] ?>">
        <small class="text-muted">Flag the attempt for staff review at this number of recorded tab/focus signals. No automatic disqualification.</small>
      </div>
    </div>
    <div class="form-text mt-2">Web browsers cannot reliably block operating-system screenshots or external screen-recording software.</div>
  </div>
</div>
