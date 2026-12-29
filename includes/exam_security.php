<?php
/** Shared helpers for per-quiz and per-attempt examination security. */
function qc_exam_security_defaults(): array {
    return [
        'one_question_per_page' => 1,
        'randomize_questions' => 0,
        'shuffle_options' => 0,
        'tab_monitor_enabled' => 1,
        'tab_monitor_threshold' => 3,
        'enable_watermark' => 1,
        'enable_policy_notice' => 1,
        'enable_webcam' => 0,
        'require_screen_share' => 1,
    ];
}

function qc_exam_security_settings(array $source, ?array $fallback = null): array {
    $defaults = $fallback ?? qc_exam_security_defaults();
    $out = [];
    foreach (['one_question_per_page','randomize_questions','shuffle_options','tab_monitor_enabled','enable_watermark','enable_policy_notice','enable_webcam','require_screen_share'] as $key) {
        $value = array_key_exists($key, $source) ? $source[$key] : ($defaults[$key] ?? 0);
        if (is_array($value)) $value = end($value);
        $out[$key] = in_array(strtolower(trim((string)$value)), ['1','true','yes','on'], true) ? 1 : 0;
    }
    $threshold = array_key_exists('tab_monitor_threshold', $source) ? (int)$source['tab_monitor_threshold'] : (int)($defaults['tab_monitor_threshold'] ?? 3);
    $out['tab_monitor_threshold'] = max(1, min(50, $threshold));
    return $out;
}

function qc_exam_security_from_quiz(array $quiz): array {
    return qc_exam_security_settings($quiz, qc_exam_security_defaults());
}

/** Cryptographically secure Fisher-Yates shuffle; sequences are persisted per attempt. */
function qc_exam_secure_shuffle(array &$items): void {
    for ($i = count($items) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        if ($i !== $j) {
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
    }
}

/** Return stable option-column identifiers for the options that actually exist. */
function qc_exam_option_columns(array $question): array {
    $keys = [];
    foreach (['option_a','option_b','option_c','option_d'] as $key) {
        if (array_key_exists($key, $question) && $question[$key] !== null && (string)$question[$key] !== '') $keys[] = $key;
    }
    return $keys;
}

/** Accept old A-D payloads for already-running attempts and stable option_* IDs for new attempts. */
function qc_exam_option_key($value): ?string {
    if (!is_string($value)) return null;
    $value = trim($value);
    if (preg_match('/^[A-D]$/i', $value)) return 'option_' . strtolower($value);
    return in_array($value, ['option_a','option_b','option_c','option_d'], true) ? $value : null;
}

/** Convert a stable option ID (or legacy A-D value) back to the original answer letter for grading/results. */
function qc_exam_option_letter($value): ?string {
    if (!is_string($value)) return null;
    $value = trim($value);
    if (preg_match('/^[A-D]$/i', $value)) return strtoupper($value);
    if (preg_match('/^option_([a-d])$/', $value, $m)) return strtoupper($m[1]);
    return null;
}

/** Validate and apply the persisted question ID sequence without dropping or duplicating questions. */
function qc_exam_order_questions(array $questions, $orderValue): array {
    $ids = array_map('intval', array_column($questions, 'id'));
    $order = is_array($orderValue) ? $orderValue : (is_string($orderValue) ? json_decode($orderValue, true) : null);
    if (!is_array($order) || count($order) !== count($ids)) return $questions;
    $normalized = array_map('intval', $order);
    if (count(array_unique($normalized)) !== count($ids) || count(array_diff($ids, $normalized)) || count(array_diff($normalized, $ids))) return $questions;
    $byId = [];
    foreach ($questions as $q) $byId[(int)$q['id']] = $q;
    $ordered = [];
    foreach ($normalized as $id) $ordered[] = $byId[$id];
    return $ordered;
}

/** Normalize persisted option order to the question's current stable option IDs. */
function qc_exam_option_order(array $question, $orderValue): array {
    $available = qc_exam_option_columns($question);
    $stored = is_array($orderValue) ? $orderValue : (is_string($orderValue) ? json_decode($orderValue, true) : null);
    $normalized = [];
    if (is_array($stored)) {
        foreach ($stored as $value) {
            $key = qc_exam_option_key($value);
            if ($key !== null && in_array($key, $available, true) && !in_array($key, $normalized, true)) $normalized[] = $key;
        }
    }
    // Old or incomplete snapshots fall back to a stable original order, never a newly randomized order.
    foreach ($available as $key) if (!in_array($key, $normalized, true)) $normalized[] = $key;
    return $normalized;
}
