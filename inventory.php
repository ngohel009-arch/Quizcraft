<?php
/**
 * QuizCraft - Student: Inventory & Cosmetics Vault
 * Equip, unequip, and showcase Avatars, Animated Frames, and Badges
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/gamification.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];

// Get all items owned by user
$my_items = db_all($conn, '
    SELECT si.*, ui.purchased_at, d.name AS department_name, c.name AS college_name
    FROM user_inventory ui
    JOIN shop_items si ON si.id = ui.item_id
    LEFT JOIN departments d ON si.department_id = d.id
    LEFT JOIN colleges c ON si.college_id = c.id
    WHERE ui.user_id = ?
    ORDER BY ui.purchased_at DESC
', 'i', [$userId]);

$totalOwned = count($my_items);
$avatarsOwned = count(array_filter($my_items, fn($it) => $it['item_type'] === 'avatar'));
$framesOwned = count(array_filter($my_items, fn($it) => $it['item_type'] === 'frame'));
$badgesOwned = count(array_filter($my_items, fn($it) => $it['item_type'] === 'badge'));

$page_title = 'My Cosmetics Vault';
portal_header($page_title, 'student');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-backpack-fill text-amber me-2"></i>My Cosmetics Vault</h2>
    <p class="text-muted mb-0">Manage, equip, and showcase your purchased avatars, animated frames, and department honor badges.</p>
  </div>
  <a href="<?= e(base_url('shop.php')) ?>" class="btn qc-btn btn-sm shadow-sm">
    <i class="bi bi-shop me-1"></i> Browse Rewards Shop
  </a>
</div>

<!-- LIVE HERO AVATAR SHOWCASE CARD -->
<div class="qc-card mb-4 p-4 shadow-sm border-2 border-warning border-opacity-50" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.08) 0%, var(--qc-surface) 100%);">
  <div class="row g-4 align-items-center">
    
    <!-- Left Avatar with Frame and Badge Pip -->
    <div class="col-12 col-md-auto text-center text-md-start">
      <div class="d-inline-block position-relative">
        <?= render_avatar($user, 96, ['frame' => $user['avatar_frame'] ?? '', 'show_badge' => true]) ?>
      </div>
    </div>

    <!-- Center User Stats & Equipped Items -->
    <div class="col-12 col-md">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h4 class="fw-bold mb-0 text-white"><?= e($user['name']) ?></h4>
        <?php if (!empty($user['active_badge_name'])): ?>
          <?= render_user_badge($user, ['size' => 'md']) ?>
        <?php endif; ?>
      </div>
      <p class="text-muted small mb-2">
        <?= e($user['class'] ?: 'Student') ?> &middot; <?= e($user['department_name'] ?? 'General Academic') ?>
      </p>

      <div class="d-flex flex-wrap gap-2 align-items-center small">
        <span class="badge bg-surface-2 text-muted border px-2 py-1">
          <i class="bi bi-circle-square text-info me-1"></i> Frame: <strong><?= !empty($user['avatar_frame']) ? e(ucwords(str_replace(['frame-', '-'], ['', ' '], $user['avatar_frame']))) : 'None (Standard)' ?></strong>
        </span>
        <span class="badge bg-surface-2 text-muted border px-2 py-1">
          <i class="bi bi-award text-success me-1"></i> Active Badge: <strong><?= !empty($user['active_badge_name']) ? e($user['active_badge_name']) : 'None' ?></strong>
        </span>
        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
          <i class="bi bi-coin me-1"></i> <?= (int)($user['coins'] ?? 0) ?> Coins
        </span>
      </div>
    </div>

    <!-- Right Quick Unequip Actions -->
    <div class="col-12 col-md-auto text-md-end">
      <div class="d-flex flex-wrap justify-content-md-end gap-2">
        <?php if (!empty($user['avatar_frame'])): ?>
          <form action="<?= e(base_url('equip_item.php')) ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="unequip">
            <input type="hidden" name="item_type" value="frame">
            <button type="submit" class="btn btn-outline-secondary btn-sm" title="Remove Frame">
              <i class="bi bi-x-circle me-1"></i> Remove Frame
            </button>
          </form>
        <?php endif; ?>

        <?php if (!empty($user['active_badge_id'])): ?>
          <form action="<?= e(base_url('equip_item.php')) ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="unequip">
            <input type="hidden" name="item_type" value="badge">
            <button type="submit" class="btn btn-outline-secondary btn-sm" title="Remove Active Badge">
              <i class="bi bi-x-circle me-1"></i> Remove Badge
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<!-- Category Tabs Toolbar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div class="btn-group btn-group-sm flex-wrap shadow-sm" role="group">
    <button type="button" class="btn btn-outline-secondary active inv-filter-btn" data-filter="all">
      All Owned (<?= $totalOwned ?>)
    </button>
    <button type="button" class="btn btn-outline-secondary inv-filter-btn" data-filter="frame">
      Frames 🖼️ (<?= $framesOwned ?>)
    </button>
    <button type="button" class="btn btn-outline-secondary inv-filter-btn" data-filter="badge">
      Badges 🎖️ (<?= $badgesOwned ?>)
    </button>
    <button type="button" class="btn btn-outline-secondary inv-filter-btn" data-filter="avatar">
      Avatars 👤 (<?= $avatarsOwned ?>)
    </button>
  </div>
</div>

<?php if (empty($my_items)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-box-seam"></i>
    </div>
    <h4>Your Inventory is Empty</h4>
    <p class="text-muted mb-3">You haven't unlocked any cosmetics or department rewards yet. Earn coins by completing quizzes!</p>
    <a href="<?= e(base_url('shop.php')) ?>" class="btn qc-btn btn-sm">Explore Coin Shop</a>
  </div>
<?php else: ?>
  <div class="row g-4" id="invGrid">
    <?php foreach ($my_items as $item):
      $itemType = $item['item_type'];
      $isDept = !empty($item['department_id']);
      $rarity = $item['rarity'] ?: 'common';

      // Check if equipped
      $isEquipped = false;
      if ($itemType === 'avatar' && $user['avatar'] === $item['item_value']) {
          $isEquipped = true;
      } elseif ($itemType === 'frame' && ($user['avatar_frame'] ?? '') === $item['item_value']) {
          $isEquipped = true;
      } elseif ($itemType === 'badge' && (int)($user['active_badge_id'] ?? 0) === (int)$item['id']) {
          $isEquipped = true;
      }
    ?>
      <div class="col-md-6 col-lg-4 inv-item-col" data-type="<?= e($itemType) ?>">
        <div class="qc-card qc-card-hover h-100 d-flex flex-column text-center p-4 shadow-sm border-2 <?= $isEquipped ? 'border-success border-opacity-75 shadow-lg' : '' ?>" style="<?= $isEquipped ? 'background: linear-gradient(180deg, rgba(16, 185, 129, 0.08) 0%, var(--qc-surface) 100%);' : '' ?>">
          
          <!-- Top Row Status -->
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex gap-1 align-items-center">
              <span class="badge qc-rarity-pill qc-rarity-<?= e($rarity) ?>"><?= ucfirst(e($rarity)) ?></span>
              <span class="badge bg-surface-2 text-muted border px-2 py-1 small"><?= ucfirst(e($itemType)) ?></span>
            </div>
            <?php if ($isEquipped): ?>
              <span class="badge bg-success text-white px-2 py-1 shadow-sm"><i class="bi bi-check-circle-fill me-1"></i> Equipped</span>
            <?php else: ?>
              <span class="badge bg-surface-2 text-muted border px-2 py-1">In Vault</span>
            <?php endif; ?>
          </div>

          <!-- Scope Tag -->
          <?php if ($isDept): ?>
            <div class="text-start mb-2">
              <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 small">
                <i class="bi bi-laptop me-1"></i><?= e($item['department_name'] ?? 'Department') ?> Exclusive
              </span>
            </div>
          <?php endif; ?>

          <!-- Visual Graphic Area -->
          <div class="my-3 py-3 position-relative d-inline-block mx-auto w-100 bg-surface-2 rounded-3">
            <?php if ($itemType === 'avatar'): ?>
              <img src="<?= e(avatar_url($item['item_value'], $item['name'])) ?>" class="rounded-circle border border-2 <?= $isEquipped ? 'border-success' : 'border-secondary' ?> shadow-sm" width="80" height="80" alt="<?= e($item['name']) ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($item['name']) ?>&background=random'">
            <?php elseif ($itemType === 'frame'): ?>
              <div class="d-inline-block">
                <?= render_avatar('https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($user['name']), 80, ['frame' => $item['item_value']]) ?>
              </div>
            <?php elseif ($itemType === 'badge'): ?>
              <div class="py-2">
                <?= render_user_badge(['name' => $item['name'], 'icon' => $item['icon'] ?: 'bi-award', 'item_value' => $item['item_value']], ['size' => 'lg']) ?>
              </div>
            <?php endif; ?>
          </div>

          <h5 class="fw-bold mb-1 <?= $isEquipped ? 'text-success' : 'text-white' ?>"><?= e($item['name']) ?></h5>
          <p class="text-muted small flex-grow-1 mb-4" style="font-size:0.8rem; line-height: 1.5;">
            <?= e($item['description']) ?>
          </p>

          <div class="mt-auto">
            <?php if ($isEquipped): ?>
              <form action="<?= e(base_url('equip_item.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="unequip">
                <input type="hidden" name="item_type" value="<?= e($itemType) ?>">
                <button type="submit" class="btn btn-outline-success w-100 py-2 shadow-sm">
                  <i class="bi bi-check-circle-fill me-1"></i> Active (Click to Unequip)
                </button>
              </form>
            <?php else: ?>
              <form action="<?= e(base_url('equip_item.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="equip">
                <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn qc-btn w-100 py-2 shadow-sm">
                  <i class="bi bi-shield-check me-1"></i> Equip This <?= ucfirst(e($itemType)) ?>
                </button>
              </form>
            <?php endif; ?>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
document.querySelectorAll('.inv-filter-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.inv-filter-btn').forEach(b => b.classList.remove('active'));
    this.classList.add('active');

    const filter = this.dataset.filter;
    document.querySelectorAll('.inv-item-col').forEach(col => {
      if (filter === 'all' || col.dataset.type === filter) {
        col.classList.remove('d-none');
      } else {
        col.classList.add('d-none');
      }
    });
  });
});
</script>

<?php portal_footer(); ?>