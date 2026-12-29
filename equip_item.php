<?php
/**
 * QuizCraft - Equip / Unequip Item Endpoint
 * Supports Avatars, Animated Frames, and Cosmetic Badges
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('inventory.php'));
}
csrf_verify();

$user = current_user();
$userId = (int)$user['id'];
$itemId = (int)($_POST['item_id'] ?? 0);
$action = $_POST['action'] ?? 'equip';
$itemType = $_POST['item_type'] ?? '';

// Handle Unequip
if ($action === 'unequip') {
    if ($itemType === 'frame') {
        db_exec($conn, 'UPDATE user_profiles SET avatar_frame = NULL WHERE user_id = ?', 'i', [$userId]);
        set_flash('success', 'Avatar frame unequipped.');
    } elseif ($itemType === 'badge') {
        db_exec($conn, 'UPDATE user_profiles SET active_badge_id = NULL WHERE user_id = ?', 'i', [$userId]);
        set_flash('success', 'Active badge unequipped.');
    } elseif ($itemType === 'avatar') {
        db_exec($conn, 'UPDATE user_profiles SET avatar = "default.png" WHERE user_id = ?', 'i', [$userId]);
        set_flash('success', 'Avatar reset to default.');
    }
    redirect(base_url('inventory.php'));
}

// Verify user owns the item
$owned_item = db_one($conn, '
    SELECT si.* FROM user_inventory ui
    JOIN shop_items si ON si.id = ui.item_id
    WHERE ui.user_id = ? AND ui.item_id = ?
', 'ii', [$userId, $itemId]);

if (!$owned_item) {
    set_flash('danger', 'You do not own this item in your inventory.');
    redirect(base_url('inventory.php'));
}

// Handle Equipping Logic based on item_type
if ($owned_item['item_type'] === 'avatar') {
    db_exec($conn, 'UPDATE user_profiles SET avatar = ? WHERE user_id = ?', 'si', [$owned_item['item_value'], $userId]);
    set_flash('success', '✨ New Avatar equipped: "' . e($owned_item['name']) . '"!');
    redirect(base_url('inventory.php'));
}

if ($owned_item['item_type'] === 'frame') {
    db_exec($conn, 'UPDATE user_profiles SET avatar_frame = ? WHERE user_id = ?', 'si', [$owned_item['item_value'], $userId]);
    set_flash('success', '🖼️ Animated Frame equipped: "' . e($owned_item['name']) . '"!');
    redirect(base_url('inventory.php'));
}

if ($owned_item['item_type'] === 'badge') {
    db_exec($conn, 'UPDATE user_profiles SET active_badge_id = ? WHERE user_id = ?', 'ii', [(int)$owned_item['id'], $userId]);
    set_flash('success', '🎖️ Active Badge equipped: "' . e($owned_item['name']) . '"!');
    redirect(base_url('inventory.php'));
}

set_flash('info', 'This item type cannot be equipped.');
redirect(base_url('inventory.php'));