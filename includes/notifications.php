<?php
/**
 * QuizCraft — Notifications
 */

function notify_user(
    mysqli $conn,
    int $userId,
    string $title,
    string $message,
    ?string $link = null,
    string $type = 'info'
): void {
    if ($userId <= 0) return;
    try {
        db_exec(
            $conn,
            'INSERT INTO notifications (user_id, title, message, link_url, type, is_read, created_at)
             VALUES (?,?,?,?,?,0,NOW())',
            'issss',
            [$userId, $title, $message, $link, $type]
        );
    } catch (Throwable $e) {
        /* best-effort */
    }
}

function notifications_unread_count(mysqli $conn, int $userId): int
{
    try {
        return (int) db_scalar(
            $conn,
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            'i',
            [$userId]
        );
    } catch (Throwable $e) {
        return 0;
    }
}

function notifications_latest(mysqli $conn, int $userId, int $limit = 8): array
{
    try {
        return db_all(
            $conn,
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . (int)$limit,
            'i',
            [$userId]
        );
    } catch (Throwable $e) {
        return [];
    }
}

function notification_mark_read(mysqli $conn, int $userId, int $id): void
{
    db_exec(
        $conn,
        'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
        'ii',
        [$id, $userId]
    );
}

function notification_mark_all_read(mysqli $conn, int $userId): void
{
    db_exec(
        $conn,
        'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0',
        'i',
        [$userId]
    );
}

function notification_icon(string $type): string
{
    return match ($type) {
        'battle'      => 'bi-trophy',
        'tournament'  => 'bi-award',
        'certificate' => 'bi-patch-check',
        'success'     => 'bi-check-circle',
        'warning'     => 'bi-exclamation-triangle',
        'danger'      => 'bi-x-circle',
        default       => 'bi-bell',
    };
}

/** Notify students who are eligible to attempt a newly active quiz. */
function notify_quiz_available(mysqli $conn, int $quizId, string $title, string $class): int
{
    if ($quizId <= 0) {
        return 0;
    }

    $quiz = db_one($conn, 'SELECT * FROM quizzes WHERE id=?', 'i', [$quizId]);
    if (!$quiz) return 0;
    $recipients = array_values(array_filter(db_all($conn, 'SELECT * FROM users WHERE role_id=3 AND account_status="approved"'), fn($student) => is_student_eligible_for_quiz($student, $quiz)));

    foreach ($recipients as $recipient) {
        notify_user(
            $conn,
            (int) $recipient['id'],
            'New quiz available',
            'A new quiz is ready: "' . $title . '".',
            base_url('quiz.php?id=' . $quizId),
            'success'
        );
    }

    return count($recipients);
}
