<?php
if (!defined('QC_ROOT')) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Shared question fields used when editing an existing quiz question.
 * The caller supplies a question row and is responsible for the form/CSRF token.
 */
function question_form_fields(array $question = []): string
{
    $value = static function (string $key) use ($question): string {
        return htmlspecialchars((string) ($question[$key] ?? ''), ENT_QUOTES, 'UTF-8');
    };
    $correct = (string) ($question['correct_option'] ?? 'A');
    $marks = max(1, (int) ($question['marks'] ?? 1));
    $negativeMarks = max(0, (int) ($question['negative_marks'] ?? 0));

    ob_start();
    ?>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label fw-bold">Question *</label>
            <textarea name="question_text" class="form-control" rows="3" required><?= $value('question_text') ?></textarea>
        </div>
        <?php foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $key => $letter): ?>
            <div class="col-md-6">
                <label class="form-label">Option <?= $letter ?> *</label>
                <input type="text" name="option_<?= $key ?>" class="form-control" required value="<?= $value('option_' . $key) ?>">
            </div>
        <?php endforeach; ?>
        <div class="col-md-4">
            <label class="form-label">Correct Answer *</label>
            <select name="correct_option" class="form-select" required>
                <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                    <option value="<?= $letter ?>" <?= $correct === $letter ? 'selected' : '' ?>>Option <?= $letter ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Marks for Correct Answer</label>
            <input type="number" name="marks" class="form-control" min="1" value="<?= $marks ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Negative Marks</label>
            <input type="number" name="negative_marks" class="form-control" min="0" value="<?= $negativeMarks ?>">
            <div class="form-text">Deducted only for an incorrect answer.</div>
        </div>
        <div class="col-12">
            <label class="form-label">Explanation</label>
            <textarea name="explanation" class="form-control" rows="3"><?= $value('explanation') ?></textarea>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
