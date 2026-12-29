<?php
/**
 * QuizCraft - AI Cosmetic Generator & Publishing API Endpoint
 * Handles AI prompt generation, live preview rendering, and publishing to shop
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

$currentUser = current_user();
$isSuperadmin = has_role('Super Admin') || has_role('Admin') || has_role('superadmin') || ((int)($currentUser['role_id'] ?? 0) === 1) || (($currentUser['role'] ?? '') === 'admin');
$isTeacher = has_role('Teacher') || has_role('Faculty') || has_role('teacher') || ((int)($currentUser['role_id'] ?? 0) === 2) || (($currentUser['role'] ?? '') === 'teacher');

if (!$isSuperadmin && !$isTeacher) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden. Requires Super Admin or Teacher privileges.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true) ?? $_POST;
$action = $data['action'] ?? '';

// -------------------------------------------------------------
// ACTION: GENERATE COSMETIC FROM PROMPT
// -------------------------------------------------------------
if ($action === 'generate') {
    $prompt = trim($data['prompt'] ?? '');
    if (empty($prompt)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter a prompt describing the cosmetic you want to create.']);
        exit;
    }

    $itemType = trim($data['item_type'] ?? 'auto');
    $collegeId = !empty($data['college_id']) ? (int)$data['college_id'] : null;
    $departmentId = !empty($data['department_id']) ? (int)$data['department_id'] : null;

    // Enforce teacher department lock
    if ($isTeacher && !$isSuperadmin) {
        $collegeId = !empty($currentUser['college_id']) ? (int)$currentUser['college_id'] : null;
        $departmentId = !empty($currentUser['department_id']) ? (int)$currentUser['department_id'] : null;
    }

    $deptName = '';
    if ($departmentId) {
        $deptName = (string)db_scalar($conn, 'SELECT name FROM departments WHERE id = ?', 'i', [$departmentId]);
    }
    $collegeName = '';
    if ($collegeId) {
        $collegeName = (string)db_scalar($conn, 'SELECT name FROM colleges WHERE id = ?', 'i', [$collegeId]);
    }

    $cosmetic = ai_generate_cosmetic($prompt, [
        'item_type' => $itemType,
        'department_name' => $deptName,
        'college_name' => $collegeName
    ]);

    // Build Live HTML Preview
    $previewHtml = '';
    if ($cosmetic['item_type'] === 'frame') {
        $previewHtml = render_avatar('https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($cosmetic['name']), 96, [
            'frame' => $cosmetic['item_value'],
            'name' => $cosmetic['name']
        ]);
    } elseif ($cosmetic['item_type'] === 'badge') {
        $previewHtml = render_user_badge([
            'name' => $cosmetic['name'],
            'icon' => $cosmetic['icon'],
            'item_value' => $cosmetic['item_value']
        ], ['size' => 'lg']);
    } else { // avatar
        $avatarUrl = avatar_url($cosmetic['item_value'], $cosmetic['name']);
        $previewHtml = '<img src="' . e($avatarUrl) . '" class="rounded-circle border border-3 border-warning shadow-lg" width="96" height="96" alt="' . e($cosmetic['name']) . '" onerror="this.src=\'https://ui-avatars.com/api/?name=' . urlencode($cosmetic['name']) . '&background=random\'">';
    }

    echo json_encode([
        'success' => true,
        'item' => $cosmetic,
        'preview_html' => $previewHtml,
        'scope_info' => [
            'college_id' => $collegeId,
            'college_name' => $collegeName,
            'department_id' => $departmentId,
            'department_name' => $deptName
        ]
    ]);
    exit;
}

// -------------------------------------------------------------
// ACTION: ACCEPT & PUBLISH ITEM TO SHOP
// -------------------------------------------------------------
if ($action === 'accept') {
    // Validate CSRF if present in POST or header
    $csrfToken = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!empty($_SESSION['csrf_token']) && !empty($csrfToken)) {
        if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'CSRF validation failed. Please refresh the page.']);
            exit;
        }
    }

    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $cost = max(10, (int)($data['cost'] ?? 100));
    $itemType = in_array($data['item_type'] ?? '', ['avatar', 'frame', 'badge'], true) ? $data['item_type'] : 'frame';
    $itemValue = trim($data['item_value'] ?? '');
    $icon = trim($data['icon'] ?? 'bi-stars');
    $rarity = in_array($data['rarity'] ?? '', ['common', 'rare', 'epic', 'legendary'], true) ? $data['rarity'] : 'rare';
    
    $collegeId = !empty($data['college_id']) ? (int)$data['college_id'] : null;
    $departmentId = !empty($data['department_id']) ? (int)$data['department_id'] : null;

    // Enforce teacher department lock
    if ($isTeacher && !$isSuperadmin) {
        $collegeId = !empty($currentUser['college_id']) ? (int)$currentUser['college_id'] : null;
        $departmentId = !empty($currentUser['department_id']) ? (int)$currentUser['department_id'] : null;
    }

    if (empty($name)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Item name is required.']);
        exit;
    }

    if (empty($itemValue)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Item value/style is required.']);
        exit;
    }

    ensure_cosmetics_schema($conn);

    $itemId = db_exec($conn, '
        INSERT INTO shop_items 
        (name, description, cost, item_type, item_value, icon, college_id, department_id, created_by, rarity, is_ai, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, "active", NOW())
    ', 'ssisssiiis', [
        $name,
        $description,
        $cost,
        $itemType,
        $itemValue,
        $icon,
        $collegeId,
        $departmentId,
        (int)$currentUser['id'],
        $rarity
    ]);

    if (!$itemId) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save item to database.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => "🎉 \"{$name}\" was successfully published to the Rewards Shop!",
        'item_id' => $itemId,
        'item' => [
            'id' => $itemId,
            'name' => $name,
            'item_type' => $itemType,
            'cost' => $cost,
            'rarity' => $rarity
        ]
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
