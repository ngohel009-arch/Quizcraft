<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!is_logged_in()) {
    echo json_encode(['count' => 0]);
    exit;
}
echo json_encode([
    'count' => notifications_unread_count($conn, (int) current_user()['id'])
]);