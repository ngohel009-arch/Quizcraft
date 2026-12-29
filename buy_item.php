<?php
/**
 * QuizCraft - Buy Item Endpoint
 * Validates eligibility, deducts coins, and deposits cosmetic into inventory
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('shop.php'));
}
csrf_verify();

$user = current_user();
$userId = (int)$user['id'];
$itemId = (int)($_POST['item_id'] ?? 0);

$item = db_one($conn, 'SELECT * FROM shop_items WHERE id = ? AND status = "active"', 'i', [$itemId]);

if (!$item) {
    set_flash('danger', 'This item is not available for purchase.');
    redirect(base_url('shop.php'));
}

// Scoping checks for department or college restrictions
$userCollegeId = !empty($user['college_id']) ? (int)$user['college_id'] : 0;
$userDeptId = !empty($user['department_id']) ? (int)$user['department_id'] : 0;

if (!empty($item['department_id']) && (int)$item['department_id'] !== $userDeptId) {
    set_flash('danger', 'This item is exclusive to another department.');
    redirect(base_url('shop.php'));
}

if (!empty($item['college_id']) && empty($item['department_id']) && (int)$item['college_id'] !== $userCollegeId) {
    set_flash('danger', 'This item is exclusive to another college campus.');
    redirect(base_url('shop.php'));
}

$already_owned = db_scalar($conn, 'SELECT COUNT(*) FROM user_inventory WHERE user_id = ? AND item_id = ?', 'ii', [$userId, $itemId]);
if ($already_owned) {
    set_flash('warning', 'You already own this item.');
    redirect(base_url('inventory.php'));
}

$userCoins = (int)($user['coins'] ?? 0);
$itemCost = (int)$item['cost'];

if ($userCoins < $itemCost) {
    set_flash('danger', 'You do not have enough coins to purchase this item. (Need ' . ($itemCost - $userCoins) . ' more coins)');
    redirect(base_url('shop.php'));
}

$conn->begin_transaction();
try {
    // Deduct coins
    db_exec($conn, 'UPDATE user_profiles SET coins = coins - ? WHERE user_id = ?', 'ii', [$itemCost, $userId]);

    // Add to inventory
    db_exec($conn, 'INSERT INTO user_inventory (user_id, item_id, purchased_at) VALUES (?, ?, NOW())', 'ii', [$userId, $itemId]);

    $conn->commit();
    set_flash('success', '🎉 You unlocked "' . e($item['name']) . '"! You can now equip it from your inventory.');
    redirect(base_url('inventory.php'));
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('danger', 'An error occurred during the transaction. Please try again.');
    redirect(base_url('shop.php'));
}