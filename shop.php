<?php
/**
 * QuizCraft - Student: Coin Rewards & Cosmetics Store
 * Browse & unlock Global & Department-Exclusive Avatars, Animated Frames, and Badges
 */
require_once __DIR__ . '/includes/portal.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/ai.php';
require_once __DIR__ . '/includes/gamification.php';
require_login();

$user = current_user();
$userId = (int)$user['id'];
$userCollegeId = !empty($user['college_id']) ? (int)$user['college_id'] : 0;
$userDeptId = !empty($user['department_id']) ? (int)$user['department_id'] : 0;
$deptName = $user['department_name'] ?? '';
$collegeName = $user['college_name'] ?? '';

// Get items user already owns
$my_inventory_raw = db_all($conn, 'SELECT item_id FROM user_inventory WHERE user_id = ?', 'i', [$userId]);
$my_item_ids = array_column($my_inventory_raw, 'item_id');
$excludeSql = !empty($my_item_ids) ? 'AND si.id NOT IN (' . implode(',', array_map('intval', $my_item_ids)) . ')' : '';

// Query active shop items matching: Global OR user's College OR user's Department
$shop_items = db_all($conn, "
    SELECT si.*, c.name AS college_name, d.name AS department_name, d.code AS department_code
    FROM shop_items si
    LEFT JOIN colleges c ON si.college_id = c.id
    LEFT JOIN departments d ON si.department_id = d.id
    WHERE si.status = 'active'
      AND (
          (si.college_id IS NULL AND si.department_id IS NULL)
          OR (si.college_id = ? AND si.department_id IS NULL)
          OR (si.department_id = ?)
      )
      $excludeSql
    ORDER BY 
      CASE WHEN si.department_id = ? THEN 0 WHEN si.college_id = ? THEN 1 ELSE 2 END,
      si.created_at DESC,
      si.cost ASC
", 'iiii', [$userCollegeId, $userDeptId, $userDeptId, $userCollegeId]);

$sevenDaysAgo = strtotime('-7 days');

// Counts for filter tabs
$totalCount = count($shop_items);
$newDropCount = count(array_filter($shop_items, fn($it) => (!empty($it['is_ai']) || strtotime($it['created_at'] ?? '2000-01-01') >= $sevenDaysAgo)));
$deptExclusiveCount = count(array_filter($shop_items, fn($it) => !empty($it['department_id'])));
$avatarCount = count(array_filter($shop_items, fn($it) => $it['item_type'] === 'avatar'));
$frameCount = count(array_filter($shop_items, fn($it) => $it['item_type'] === 'frame'));
$badgeCount = count(array_filter($shop_items, fn($it) => $it['item_type'] === 'badge'));

// Check if student has an approved payment request awaiting popup acknowledgment
$approvedPaymentPopup = null;
if (table_exists($conn, 'payment_requests')) {
    ensure_payment_requests_schema($conn);
    $approvedPaymentPopup = db_one($conn, "
        SELECT pr.*, COALESCE(p.coins, 0) AS current_coins 
        FROM payment_requests pr
        LEFT JOIN user_profiles p ON p.user_id = pr.user_id
        WHERE pr.user_id = ? 
          AND pr.status = 'approved' 
          AND (pr.popup_seen = 0 OR pr.popup_seen IS NULL)
        ORDER BY pr.reviewed_at DESC, pr.id DESC 
        LIMIT 1
    ", 'i', [$userId]);

    if ($approvedPaymentPopup) {
        db_exec($conn, 'UPDATE payment_requests SET popup_seen = 1 WHERE id = ?', 'i', [(int)$approvedPaymentPopup['id']]);
    }
}

$page_title = 'Rewards Shop';
portal_header($page_title, 'student');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <h2 class="mb-0 fw-bold"><i class="bi bi-shop text-amber me-2"></i>Cosmetics & Rewards Shop</h2>
      <?php if (!empty($deptName)): ?>
        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1">
          <i class="bi bi-laptop me-1"></i><?= e($deptName) ?>
        </span>
      <?php endif; ?>
    </div>
    <p class="text-muted mb-0">Use your hard-earned quiz coins to unlock exclusive avatars, glowing frames, and department badges.</p>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <div class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill shadow-sm fw-bold user-coins-badge">
      <i class="bi bi-coin me-1"></i> <span class="user-coins-val"><?= (int)($user['coins'] ?? 0) ?></span> Coins
    </div>
    <button type="button" class="btn btn-warning text-dark btn-sm fw-bold px-3 py-2 rounded-pill shadow-sm" onclick="openBuyCoinsModal('pack_500')" title="Top-Up Quiz Coins via UPI payment">
      <i class="bi bi-qr-code me-1"></i> + Top-Up Coins
    </button>
    <button type="button" class="btn btn-outline-info btn-sm shadow-sm px-3 py-2 rounded-pill" onclick="openMyOrdersModal()" title="View your payment requests and verification status">
      <i class="bi bi-receipt me-1"></i> My Payment Requests
    </button>
    <a href="<?= e(base_url('inventory.php')) ?>" class="btn qc-btn-ghost btn-sm shadow-sm px-3 py-2 rounded-pill">
      <i class="bi bi-backpack me-1"></i> My Inventory
    </a>
  </div>
</div>

<!-- Fresh AI & New Arrivals Alert Banner -->
<?php if ($newDropCount > 0): ?>
  <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-opacity-25 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-3 mb-4 shadow-sm">
    <div class="d-flex align-items-center gap-3">
      <div class="qc-icon bg-warning bg-opacity-10 border border-warning border-opacity-25 text-warning mb-0" style="width:42px;height:42px;font-size:1.2rem;">
        <i class="bi bi-stars"></i>
      </div>
      <div>
        <h6 class="fw-bold text-white mb-0">✨ Fresh Drops in Store! (<?= $newDropCount ?> New Items)</h6>
        <p class="text-muted small mb-0">New avatars, glowing animated frames, and department rewards were recently published by faculty & admin.</p>
      </div>
    </div>
    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold shop-filter-btn" data-filter="new">
      <i class="bi bi-fire me-1"></i> Explore New Arrivals
    </button>
  </div>
<?php endif; ?>

<!-- Department Special Showcase Alert -->
<?php if (!empty($deptName) && $deptExclusiveCount > 0): ?>
  <div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-3 mb-4 shadow-sm">
    <div class="d-flex align-items-center gap-3">
      <div class="qc-icon bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-0" style="width:42px;height:42px;font-size:1.2rem;">
        <i class="bi bi-laptop"></i>
      </div>
      <div>
        <h6 class="fw-bold text-white mb-0">Special Rewards for <?= e($deptName) ?> Students!</h6>
        <p class="text-muted small mb-0">Your department faculty has published <?= $deptExclusiveCount ?> custom frames & badges tailored for you.</p>
      </div>
    </div>
    <button type="button" class="btn btn-sm btn-info text-dark fw-semibold shop-filter-btn" data-filter="dept">
      <i class="bi bi-eye-fill me-1"></i> View Department Exclusives
    </button>
  </div>
<?php endif; ?>

<!-- Filter Tabs Toolbar -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div class="btn-group btn-group-sm flex-wrap shadow-sm" role="group">
    <button type="button" class="btn btn-outline-secondary active shop-filter-btn" data-filter="all">
      All Items (<?= $totalCount ?>)
    </button>
    <?php if ($newDropCount > 0): ?>
      <button type="button" class="btn btn-outline-warning shop-filter-btn fw-bold" data-filter="new">
        <i class="bi bi-stars me-1"></i> New & AI Drops 🔥 (<?= $newDropCount ?>)
      </button>
    <?php endif; ?>
    <?php if ($deptExclusiveCount > 0): ?>
      <button type="button" class="btn btn-outline-info shop-filter-btn fw-bold" data-filter="dept">
        <i class="bi bi-laptop me-1"></i> <?= e($deptName ?: 'Department') ?> Exclusives (<?= $deptExclusiveCount ?>)
      </button>
    <?php endif; ?>
    <button type="button" class="btn btn-outline-secondary shop-filter-btn" data-filter="frame">
      Frames 🖼️ (<?= $frameCount ?>)
    </button>
    <button type="button" class="btn btn-outline-secondary shop-filter-btn" data-filter="badge">
      Badges 🎖️ (<?= $badgeCount ?>)
    </button>
    <button type="button" class="btn btn-outline-secondary shop-filter-btn" data-filter="avatar">
      Avatars 👤 (<?= $avatarCount ?>)
    </button>
  </div>

  <div class="text-muted small">
    <i class="bi bi-info-circle me-1"></i> Purchased items can be equipped instantly in <a href="<?= e(base_url('inventory.php')) ?>" class="text-amber">My Inventory</a>
  </div>
</div>

<?php if (empty($shop_items)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-cart-check"></i>
    </div>
    <h4>All Available Items Owned!</h4>
    <p class="text-muted mb-3">You've unlocked every available reward in the store, or your teachers will release new departmental rewards soon.</p>
    <a href="<?= e(base_url('inventory.php')) ?>" class="btn qc-btn btn-sm">Open My Vault & Equip</a>
  </div>
<?php else: ?>
  <div class="row g-4" id="shopGrid">
    <?php foreach ($shop_items as $item):
      $userCoins = (int)($user['coins'] ?? 0);
      $cost = (int)$item['cost'];
      $canAfford = ($userCoins >= $cost);
      $itemType = $item['item_type'] ?? 'avatar';
      $isDept = !empty($item['department_id']);
      $isCollege = !empty($item['college_id']) && empty($item['department_id']);
      $rarity = $item['rarity'] ?: 'common';
      
      $isRecent = strtotime($item['created_at'] ?? '2000-01-01') >= $sevenDaysAgo;
      $isAi = !empty($item['is_ai']);
      $isNewOrAi = ($isRecent || $isAi);
    ?>
      <div class="col-md-6 col-lg-4 shop-item-col" 
           data-type="<?= e($itemType) ?>" 
           data-dept="<?= $isDept ? '1' : '0' ?>" 
           data-new="<?= $isNewOrAi ? '1' : '0' ?>"
           data-rarity="<?= e($rarity) ?>">
        <div class="qc-card qc-card-hover h-100 d-flex flex-column p-4 shadow-sm border-2 <?= $isDept ? 'border-info border-opacity-50' : ($isNewOrAi ? 'border-warning border-opacity-50' : '') ?>" style="<?= $isDept ? 'background: linear-gradient(180deg, rgba(6, 182, 212, 0.06) 0%, var(--qc-surface) 100%);' : ($isNewOrAi ? 'background: linear-gradient(180deg, rgba(245, 158, 11, 0.05) 0%, var(--qc-surface) 100%);' : '') ?>">
          
          <!-- Top Row Tags -->
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex gap-1 align-items-center flex-wrap">
              <span class="badge qc-rarity-pill qc-rarity-<?= e($rarity) ?>"><?= ucfirst(e($rarity)) ?></span>
              <span class="badge bg-surface-2 text-muted border px-2 py-1 small"><?= ucfirst(e($itemType)) ?></span>
              <?php if ($isRecent): ?>
                <span class="badge qc-badge-new"><i class="bi bi-stars me-1"></i>NEW</span>
              <?php endif; ?>
              <?php if ($isAi): ?>
                <span class="badge qc-badge-ai"><i class="bi bi-robot me-1"></i>AI</span>
              <?php endif; ?>
            </div>
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 fw-bold">
              <i class="bi bi-coin me-1"></i> <?= $cost ?> Coins
            </span>
          </div>

          <!-- Scope Tag -->
          <div class="mb-2">
            <?php if ($isDept): ?>
              <span class="badge bg-info text-dark fw-bold px-2 py-1">
                <i class="bi bi-laptop me-1"></i><?= e($item['department_name'] ?? 'Department') ?> Exclusive
              </span>
            <?php elseif ($isCollege): ?>
              <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                <i class="bi bi-bank me-1"></i><?= e($item['college_name'] ?? 'College') ?> Exclusive
              </span>
            <?php else: ?>
              <span class="badge bg-surface-2 text-muted border px-2 py-1">
                <i class="bi bi-globe me-1"></i>Global Reward
              </span>
            <?php endif; ?>
          </div>

          <!-- Visual Graphic Preview Area -->
          <div class="my-3 py-3 text-center position-relative bg-surface-2 rounded-3">
            <?php if ($itemType === 'avatar'): ?>
              <img src="<?= e(avatar_url($item['item_value'], $item['name'])) ?>" class="rounded-circle border border-2 border-warning shadow-sm" width="80" height="80" alt="<?= e($item['name']) ?>">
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

          <h5 class="fw-bold mb-1 text-white"><?= e($item['name']) ?></h5>
          <p class="text-muted small flex-grow-1 mb-4" style="font-size:0.82rem; line-height: 1.5;">
            <?= e($item['description']) ?>
          </p>

          <div class="d-flex flex-column gap-2 mt-auto">
            <form action="<?= e(base_url('buy_item.php')) ?>" method="post" class="w-100">
              <?= csrf_field() ?>
              <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
              <?php if ($canAfford): ?>
                <button type="submit" class="btn qc-btn w-100 py-2 shadow-sm">
                  <i class="bi bi-cart-plus me-1"></i> Unlock for <?= $cost ?> Coins
                </button>
              <?php else: ?>
                <button type="button" class="btn btn-outline-warning w-100 py-1.5 shadow-sm small" onclick="openBuyCoinsModal('pack_500')">
                  <i class="bi bi-coin me-1"></i> Top-Up (Need <?= ($cost - $userCoins) ?> Coins)
                </button>
              <?php endif; ?>
            </form>
            <?php 
              $inrPrice = max(19, min(99, round($cost / 10)));
            ?>
            <button type="button" class="btn btn-sm btn-outline-success w-100 py-1.5 shadow-sm fw-semibold" onclick="openCashPaymentForItem(<?= (int)$item['id'] ?>, '<?= e(addslashes($item['name'])) ?>', <?= $inrPrice ?>, '<?= e($item['item_type']) ?>')">
              <i class="bi bi-wallet2 me-1"></i> Buy for ₹<?= $inrPrice ?> (UPI / Card)
            </button>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- ==============================================================
     MODAL: PAYMENT GATEWAY & ADMIN CONFIRMATION (COINS, AI, AVATARS, FRAMES)
     ============================================================== -->
<div class="modal fade" id="buyCoinsQrModal" tabindex="-1" aria-labelledby="buyCoinsQrModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg bg-surface-1 rounded-4">
      
      <!-- Modal Header -->
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="p-2 rounded-circle bg-warning text-dark fw-bold fs-4 d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
            <i class="bi bi-shield-check"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="buyCoinsQrModalLabel">Secure Checkout &amp; Payment Confirmation</h5>
            <small class="text-muted">Pay via UPI (GPay, PhonePe, Paytm), Card, or Net Banking with Admin Verification</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body p-4">
        
        <!-- Package Type Selection (Coins vs AI Subscriptions) -->
        <div id="generalPacksSection">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label fw-bold small text-muted text-uppercase mb-0">1. Select Purchase Package</label>
            <span class="badge bg-secondary bg-opacity-25 text-white" id="currentSelectedCategoryBadge">Coin Packs</span>
          </div>

          <!-- Tabs for Coins vs AI Passes -->
          <ul class="nav nav-pills nav-fill mb-3 p-1 rounded-3 bg-surface-2" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active py-1.5 small fw-bold text-white" id="tabPillCoins" onclick="switchModalTab('coins')">
                <i class="bi bi-coin text-warning me-1"></i> Quiz Coins
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link py-1.5 small fw-bold text-white" id="tabPillAi" onclick="switchModalTab('ai')">
                <i class="bi bi-infinity text-info me-1"></i> AI Passes
              </button>
            </li>
          </ul>

          <!-- Coin Packs Options -->
          <div class="row g-2 mb-4" id="qrCoinsGroup">
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pack_100" onclick="selectCoinPackage('pack_100', this)">
                <span class="badge bg-info text-dark rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Starter</span>
                <div class="fw-bold fs-5 text-warning my-1">+100 <span class="fs-6 text-muted">Coins</span></div>
                <div class="fw-bold text-white small">₹19</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill active text-center" data-pack="pack_500" onclick="selectCoinPackage('pack_500', this)">
                <span class="badge bg-warning text-dark rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Popular</span>
                <div class="fw-bold fs-5 text-warning my-1">+500 <span class="fs-6 text-muted">Coins</span></div>
                <div class="fw-bold text-white small">₹49</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pack_1200" onclick="selectCoinPackage('pack_1200', this)">
                <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">Best Value</span>
                <div class="fw-bold fs-5 text-warning my-1">+1200 <span class="fs-6 text-muted">Coins</span></div>
                <div class="fw-bold text-white small">₹99</div>
              </div>
            </div>
          </div>

          <!-- AI Passes Options -->
          <div class="row g-2 mb-4 d-none" id="qrAiGroup">
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pass_1day" onclick="selectCoinPackage('pass_1day', this)">
                <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">1-Day Pass</span>
                <div class="fw-bold fs-6 text-info my-1">Unlimited Today</div>
                <div class="fw-bold text-white small">₹<?= defined('AI_UNLIMITED_PASS_PRICE') ? (int)AI_UNLIMITED_PASS_PRICE : 5 ?></div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pass_7days" onclick="selectCoinPackage('pass_7days', this)">
                <span class="badge bg-primary text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">7-Day Pro</span>
                <div class="fw-bold fs-6 text-info my-1">Weekly Study</div>
                <div class="fw-bold text-white small">₹29</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2.5 rounded-3 bg-surface-2 border qc-coin-pack-pill text-center" data-pack="pass_30days" onclick="selectCoinPackage('pass_30days', this)">
                <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size:0.65rem;">30-Day VIP</span>
                <div class="fw-bold fs-6 text-info my-1">Monthly Master</div>
                <div class="fw-bold text-white small">₹99</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Custom Item Card Header (Visible when buying a specific Avatar/Frame) -->
        <div id="singleItemCheckoutHeader" class="d-none alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 d-flex align-items-center justify-content-between p-3 rounded-3 mb-4">
          <div class="d-flex align-items-center gap-3">
            <div class="p-2 bg-info bg-opacity-10 border border-info border-opacity-25 text-info rounded-circle fs-4" id="singleItemIcon">
              <i class="bi bi-stars"></i>
            </div>
            <div>
              <div class="small text-muted text-uppercase fw-bold" id="singleItemTypeLabel">Cosmetic Item</div>
              <h5 class="fw-bold text-white mb-0" id="singleItemTitleDisplay">Cyber Flame Frame</h5>
            </div>
          </div>
          <div class="text-end">
            <span class="small text-muted d-block">Price:</span>
            <span class="fs-4 fw-bold text-warning" id="singleItemPriceDisplay">₹29.00</span>
          </div>
        </div>

        <!-- Step 2: Payment Gateway Card -->
        <div class="p-4 rounded-4 bg-surface-2 border text-center position-relative">
          <div class="d-flex justify-content-between align-items-center mb-3 text-muted small flex-wrap gap-2">
            <div><i class="bi bi-shield-check text-success me-1"></i>Official QuizCraft Payment Gateway</div>
            <div class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1" id="qrTimerBadge">
              <i class="bi bi-clock-history me-1"></i>Expires in: <span id="qrCountdown">04:59</span>
            </div>
          </div>

          <!-- Dynamic QR Image Box -->
          <div class="my-3">
            <div class="qc-qr-container position-relative">
              <?php
                $initialUpi = defined('UPI_PAYMENT_ID') ? UPI_PAYMENT_ID : '';
                $initialUpiUrl = 'upi://pay?pa=' . $initialUpi . '&pn=QuizCraft&am=49&cu=INR&tn=QuizCoins_Topup_500';
              ?>
              <img id="qrCodeImg" 
                   src="https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&data=<?= urlencode($initialUpiUrl) ?>" 
                   onerror="this.onerror=null;this.src='https://quickchart.io/qr?size=260&text=<?= urlencode($initialUpiUrl) ?>';"
                   alt="Payment QR Code"
                   style="max-width: 220px; height: auto; border-radius: 12px; background: #fff; padding: 6px; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
              <div class="mt-2 small fw-bold text-white d-flex align-items-center justify-content-center gap-1">
                <i class="bi bi-phone"></i> Scan with GPay, PhonePe, Paytm, or BHIM
              </div>
            </div>
          </div>

          <!-- Payable Amount & Reference Note -->
          <div class="my-2">
            <span class="text-muted small">Payable Amount:</span>
            <span class="display-6 fw-bold text-warning ms-1" id="qrAmountDisplay">₹49.00</span>
            <div class="text-muted small mt-1">Temporary System Ref: <code class="text-amber" id="qrTxId">QC<?= date('YmdHis') ?></code></div>
          </div>

          <!-- UPI ID Copy Box -->
          <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-surface-1 border mt-1 mb-3">
            <span class="small text-muted">UPI ID:</span>
            <strong class="small text-amber font-monospace" id="qrUpiId"><?= defined('UPI_PAYMENT_ID') ? e(UPI_PAYMENT_ID) : '' ?></strong>
            <button type="button" class="btn btn-sm btn-link p-0 text-muted hover-amber" onclick="copyUpiId(this)" title="Copy UPI ID">
              <i class="bi bi-clipboard"></i>
            </button>
          </div>

          <!-- Direct Admin Approval Info Banner -->
          <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-opacity-25 py-2.5 px-3 small mt-3 mb-2 text-start d-flex align-items-center gap-2.5 rounded-3">
            <i class="bi bi-shield-check text-warning fs-4 flex-shrink-0"></i>
            <div>
              <strong class="text-white">Direct Approval:</strong> Scan the QR code to complete payment via UPI, then click below. Your request will be sent directly to the Administrator for approval and coins will be credited automatically.
            </div>
          </div>

          <!-- Alert Container in QR Modal -->
          <div id="qrAlertBox" class="d-none mt-3"></div>

          <!-- Action Buttons -->
          <div class="mt-3 pt-2 border-top border-secondary border-opacity-10 d-flex flex-column flex-sm-row justify-content-center gap-3">
            <button type="button" class="btn btn-warning text-dark fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2" id="confirmPaymentBtn" onclick="confirmDemoPayment(this)">
              <i class="bi bi-send-fill fs-5"></i>
              <span>Send Request for Admin Approval</span>
            </button>
            <button type="button" class="btn btn-outline-secondary px-4 py-2.5 rounded-pill" data-bs-dismiss="modal">
              Cancel
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- ==============================================================
     MODAL: MY PAYMENT REQUESTS & ORDER HISTORY
     ============================================================== -->
<div class="modal fade" id="myOrdersModal" tabindex="-1" aria-labelledby="myOrdersModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg bg-surface-1 rounded-4">
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="p-2 rounded-circle bg-info text-dark fw-bold fs-5 d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
            <i class="bi bi-receipt"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="myOrdersModalLabel">My Payment Requests &amp; Orders</h5>
            <small class="text-muted">Track the approval status of your coin top-ups, AI subscriptions, and cosmetics</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body p-4">
        <div id="myOrdersLoading" class="text-center py-4">
          <div class="spinner-border text-amber mb-2" role="status"></div>
          <div class="text-muted small">Loading your payment requests...</div>
        </div>

        <div id="myOrdersEmpty" class="text-center py-4 d-none">
          <i class="bi bi-inbox fs-1 text-muted opacity-50 d-block mb-2"></i>
          <h6 class="text-white fw-bold">No Payment Requests Yet</h6>
          <p class="text-muted small">You haven't submitted any payment requests. When you top-up coins or buy passes, your verification status will show here.</p>
        </div>

        <div id="myOrdersList" class="d-flex flex-column gap-3 d-none"></div>
      </div>

      <div class="modal-footer border-secondary border-opacity-25">
        <button type="button" class="btn qc-btn-ghost btn-sm" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-warning text-dark btn-sm fw-bold" onclick="openBuyCoinsModal('pack_500')">
          <i class="bi bi-plus-circle me-1"></i> New Top-Up
        </button>
      </div>
    </div>
  </div>
</div>

<script>
const QC_CSRF = <?= json_encode(csrf_token()) ?>;
const BUY_COINS_URL = <?= json_encode(base_url('buy_coins.php')) ?>;
let currentCoinPack = 'pack_500';
let currentSelectedItemId = null;
let currentTxId = 'QC' + Date.now();
let qrTimerInterval = null;
let isPaymentCompleted = false;

// Switch between Coin Packs and AI Passes
window.switchModalTab = function(tab) {
  const coinsGroup = document.getElementById('qrCoinsGroup');
  const aiGroup = document.getElementById('qrAiGroup');
  const pillCoins = document.getElementById('tabPillCoins');
  const pillAi = document.getElementById('tabPillAi');
  const catBadge = document.getElementById('currentSelectedCategoryBadge');

  if (tab === 'coins') {
    coinsGroup.classList.remove('d-none');
    aiGroup.classList.add('d-none');
    pillCoins.classList.add('active');
    pillAi.classList.remove('active');
    if (catBadge) catBadge.textContent = 'Coin Packs';
    const firstPill = coinsGroup.querySelector('.qc-coin-pack-pill[data-pack="pack_500"]') || coinsGroup.querySelector('.qc-coin-pack-pill');
    selectCoinPackage('pack_500', firstPill);
  } else {
    coinsGroup.classList.add('d-none');
    aiGroup.classList.remove('d-none');
    pillCoins.classList.remove('active');
    pillAi.classList.add('active');
    if (catBadge) catBadge.textContent = 'AI Passes';
    const firstPill = aiGroup.querySelector('.qc-coin-pack-pill[data-pack="pass_1day"]') || aiGroup.querySelector('.qc-coin-pack-pill');
    selectCoinPackage('pass_1day', firstPill);
  }
};

// Open Buy Coins / AI Passes Modal
window.openBuyCoinsModal = function(preferredPack) {
  const targetPack = preferredPack || 'pack_500';
  isPaymentCompleted = false;
  currentSelectedItemId = null;

  // Reset modal sections
  const genSec = document.getElementById('generalPacksSection');
  const itemSec = document.getElementById('singleItemCheckoutHeader');
  if (genSec) genSec.classList.remove('d-none');
  if (itemSec) itemSec.classList.add('d-none');

  const alertBox = document.getElementById('qrAlertBox');
  if (alertBox) { alertBox.className = 'd-none'; alertBox.innerHTML = ''; }

  const confirmBtn = document.getElementById('confirmPaymentBtn');
  if (confirmBtn) {
    confirmBtn.disabled = false;
    confirmBtn.className = 'btn btn-warning text-dark fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2';
    confirmBtn.innerHTML = '<i class="bi bi-send-fill fs-5"></i> <span>Send Request for Admin Approval</span>';
  }

  const qrModalEl = document.getElementById('buyCoinsQrModal');
  if (qrModalEl && typeof bootstrap !== 'undefined') {
    const qrModal = bootstrap.Modal.getOrCreateInstance(qrModalEl);
    qrModal.show();
  }

  if (targetPack.startsWith('pass_')) {
    switchModalTab('ai');
  } else {
    switchModalTab('coins');
  }

  const pill = document.querySelector(`.qc-coin-pack-pill[data-pack="${targetPack}"]`);
  if (pill) selectCoinPackage(targetPack, pill);
  startQrCountdown();
};

// Open Cash / UPI Payment Directly for an Avatar or Frame
window.openCashPaymentForItem = async function(itemId, title, priceInr, itemType) {
  isPaymentCompleted = false;
  currentSelectedItemId = itemId;
  currentCoinPack = '';

  const genSec = document.getElementById('generalPacksSection');
  const itemSec = document.getElementById('singleItemCheckoutHeader');
  if (genSec) genSec.classList.add('d-none');
  if (itemSec) {
    itemSec.classList.remove('d-none');
    document.getElementById('singleItemTitleDisplay').textContent = title;
    document.getElementById('singleItemPriceDisplay').textContent = `₹${priceInr}.00`;
    document.getElementById('singleItemTypeLabel').textContent = itemType.toUpperCase() + ' UNLOCK';
    const iconEl = document.getElementById('singleItemIcon');
    if (iconEl) {
      iconEl.innerHTML = itemType === 'avatar' ? '<i class="bi bi-person-circle"></i>' : (itemType === 'frame' ? '<i class="bi bi-star-half"></i>' : '<i class="bi bi-award-fill"></i>');
    }
  }

  const alertBox = document.getElementById('qrAlertBox');
  if (alertBox) { alertBox.className = 'd-none'; alertBox.innerHTML = ''; }

  const confirmBtn = document.getElementById('confirmPaymentBtn');
  if (confirmBtn) {
    confirmBtn.disabled = false;
    confirmBtn.className = 'btn btn-warning text-dark fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2';
    confirmBtn.innerHTML = '<i class="bi bi-send-fill fs-5"></i> <span>Send Request for Admin Approval</span>';
  }

  const qrModalEl = document.getElementById('buyCoinsQrModal');
  if (qrModalEl && typeof bootstrap !== 'undefined') {
    const qrModal = bootstrap.Modal.getOrCreateInstance(qrModalEl);
    qrModal.show();
  }

  // Initiate QR for specific item
  try {
    const formData = new FormData();
    formData.append('csrf_token', QC_CSRF);
    formData.append('action', 'initiate_qr');
    formData.append('item_id', itemId);
    formData.append('ajax', '1');

    const res = await fetch(BUY_COINS_URL, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData
    });
    const data = await res.json();

    if (data.ok) {
      currentTxId = data.tx_id;
      document.getElementById('qrAmountDisplay').textContent = `₹${data.amount_inr}.00`;
      document.getElementById('qrTxId').textContent = data.tx_id;
      
      const qrImg = document.getElementById('qrCodeImg');
      if (qrImg) {
        qrImg.onerror = function() {
          this.onerror = null;
          this.src = 'https://quickchart.io/qr?size=260&text=' + encodeURIComponent(data.upi_url);
        };
        qrImg.src = data.qr_image;
      }
      document.getElementById('qrUpiId').textContent = data.upi_id;
    }
  } catch (e) {
    console.error('Failed to initiate QR for item:', e);
  }

  startQrCountdown();
};

// Select Package (Coin pack or AI pass)
window.selectCoinPackage = async function(packageKey, pillEl) {
  if (!packageKey) return;
  currentCoinPack = packageKey;
  currentSelectedItemId = null;

  document.querySelectorAll('.qc-coin-pack-pill').forEach(p => p.classList.remove('active'));
  if (pillEl) pillEl.classList.add('active');

  try {
    const formData = new FormData();
    formData.append('csrf_token', QC_CSRF);
    formData.append('action', 'initiate_qr');
    formData.append('package', packageKey);
    formData.append('ajax', '1');

    const res = await fetch(BUY_COINS_URL, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData
    });
    const data = await res.json();

    if (data.ok) {
      currentTxId = data.tx_id;
      document.getElementById('qrAmountDisplay').textContent = `₹${data.amount_inr}.00`;
      document.getElementById('qrTxId').textContent = data.tx_id;
      
      const qrImg = document.getElementById('qrCodeImg');
      if (qrImg) {
        qrImg.onerror = function() {
          this.onerror = null;
          this.src = 'https://quickchart.io/qr?size=260&text=' + encodeURIComponent(data.upi_url);
        };
        qrImg.src = data.qr_image;
      }
      document.getElementById('qrUpiId').textContent = data.upi_id;
    }
  } catch (e) {
    console.error('Failed to initiate QR:', e);
  }
};

// Start 5-minute QR Countdown Timer
function startQrCountdown() {
  if (qrTimerInterval) clearInterval(qrTimerInterval);
  let secondsLeft = 300;
  const timerSpan = document.getElementById('qrCountdown');

  qrTimerInterval = setInterval(() => {
    secondsLeft--;
    if (secondsLeft <= 0) {
      clearInterval(qrTimerInterval);
      if (timerSpan) timerSpan.textContent = '00:00 (Expired)';
      return;
    }
    const m = Math.floor(secondsLeft / 60).toString().padStart(2, '0');
    const s = (secondsLeft % 60).toString().padStart(2, '0');
    if (timerSpan) timerSpan.textContent = `${m}:${s}`;
  }, 1000);
}

// Copy UPI ID
window.copyUpiId = function(btn) {
  const text = document.getElementById('qrUpiId').textContent;
  navigator.clipboard.writeText(text).then(() => {
    const icon = btn.querySelector('i');
    icon.className = 'bi bi-check2 text-success';
    setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 2000);
  });
};

// Confirm Payment & Submit Directly to Super Admin for Approval
window.confirmDemoPayment = async function(btnEl) {
  if (isPaymentCompleted) return;

  const alertBox = document.getElementById('qrAlertBox');
  if (alertBox) {
    alertBox.className = 'd-none';
    alertBox.innerHTML = '';
  }

  const userUtr = currentTxId || ('QC' + Date.now());
  const paymentMethod = 'UPI';

  const originalHtml = btnEl ? btnEl.innerHTML : '';
  if (btnEl) {
    btnEl.disabled = true;
    btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending Request to Admin...';
  }

  try {
    const formData = new FormData();
    formData.append('csrf_token', QC_CSRF);
    formData.append('action', 'confirm_payment');
    if (currentSelectedItemId) {
      formData.append('item_id', currentSelectedItemId);
    } else {
      formData.append('package', currentCoinPack);
    }
    formData.append('transaction_ref', userUtr);
    formData.append('payment_method', paymentMethod);
    formData.append('ajax', '1');

    const res = await fetch(BUY_COINS_URL, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData
    });
    
    const rawText = await res.text();
    let json = null;
    try {
      json = JSON.parse(rawText);
    } catch (parseErr) {
      console.error('Invalid server response:', rawText);
    }

    if (btnEl) {
      btnEl.disabled = false;
      btnEl.innerHTML = originalHtml;
    }

    if (json && json.ok) {
      isPaymentCompleted = true;
      if (btnEl) {
        btnEl.disabled = true;
        btnEl.className = 'btn btn-success fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2';
        btnEl.innerHTML = '<i class="bi bi-check-circle-fill fs-5"></i> <span>Request Sent to Admin!</span>';
      }
      if (alertBox) {
        alertBox.className = 'alert alert-success border-success border-opacity-25 d-flex align-items-center gap-2.5 mb-3 py-2.5 px-3 text-start';
        alertBox.innerHTML = `<i class="bi bi-check-circle-fill text-success fs-3 flex-shrink-0"></i> <div><strong>Payment Request Sent Directly!</strong> Your request has been forwarded directly to the Administrator for approval. Once approved, coins will be automatically credited to your account.</div>`;
      }
    } else {
      const errorMsg = (json && json.error) ? json.error : 'Payment request could not be recorded. Please refresh the page and try again.';
      if (alertBox) {
        alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3 text-start';
        alertBox.innerHTML = `<i class="bi bi-exclamation-octagon-fill text-danger fs-5 flex-shrink-0"></i> <div><strong>Notice:</strong> ${errorMsg}</div>`;
      }
    }
  } catch (err) {
    console.error('Confirmation fetch error:', err);
    if (btnEl) {
      btnEl.disabled = false;
      btnEl.innerHTML = originalHtml;
    }
    if (alertBox) {
      alertBox.className = 'alert alert-danger d-flex align-items-center gap-2 mb-3 py-2 px-3 text-start';
      alertBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill text-danger fs-5 flex-shrink-0"></i> <div><strong>Error:</strong> Failed to connect to server. Please check your connection and reload.</div>`;
    }
  }
};

// Open "My Payment Requests" Modal
window.openMyOrdersModal = async function() {
  const modalEl = document.getElementById('myOrdersModal');
  if (modalEl && typeof bootstrap !== 'undefined') {
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
  }

  const loadingEl = document.getElementById('myOrdersLoading');
  const emptyEl = document.getElementById('myOrdersEmpty');
  const listEl = document.getElementById('myOrdersList');

  if (loadingEl) loadingEl.classList.remove('d-none');
  if (emptyEl) emptyEl.classList.add('d-none');
  if (listEl) { listEl.classList.add('d-none'); listEl.innerHTML = ''; }

  try {
    const res = await fetch(BUY_COINS_URL + '?action=my_requests&ajax=1', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();

    if (loadingEl) loadingEl.classList.add('d-none');

    if (data.ok && data.requests && data.requests.length > 0) {
      if (listEl) {
        listEl.classList.remove('d-none');
        listEl.innerHTML = data.requests.map(r => {
          let badge = '';
          if (r.status === 'pending') {
            badge = '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending Admin Approval</span>';
          } else if (r.status === 'approved') {
            badge = '<span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Approved &amp; Unlocked</span>';
          } else {
            badge = '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Declined</span>';
          }

          let noteHtml = r.admin_notes ? `<div class="small text-danger mt-1"><i class="bi bi-info-circle me-1"></i>Admin Note: ${r.admin_notes}</div>` : '';

          return `
            <div class="p-3 rounded-3 bg-surface-2 border d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                  <span class="fw-bold text-white fs-6">${r.item_title}</span>
                  ${badge}
                </div>
                <div class="text-muted small">
                  <span>₹${parseFloat(r.amount).toFixed(2)}</span> &middot; 
                  <span class="font-monospace text-amber">Ref: ${r.transaction_ref}</span> &middot; 
                  <span>${r.payment_method}</span> &middot; 
                  <span>${r.created_at}</span>
                </div>
                ${noteHtml}
              </div>
            </div>
          `;
        }).join('');
      }
    } else {
      if (emptyEl) emptyEl.classList.remove('d-none');
    }
  } catch (err) {
    if (loadingEl) loadingEl.classList.add('d-none');
    if (emptyEl) {
      emptyEl.classList.remove('d-none');
      emptyEl.innerHTML = '<div class="text-danger small">Failed to load payment history. Please try again.</div>';
    }
  }
};

// Clean up polling when modal is closed
const qrModalEl = document.getElementById('buyCoinsQrModal');
if (qrModalEl) {
  qrModalEl.addEventListener('hidden.bs.modal', function() {
    if (paymentPollInterval) clearInterval(paymentPollInterval);
    if (qrTimerInterval) clearInterval(qrTimerInterval);
  });
}

// Filter tabs
document.querySelectorAll('.shop-filter-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    document.querySelectorAll('.shop-filter-btn').forEach(b => {
      b.classList.remove('active', 'btn-warning', 'btn-info', 'btn-primary');
      b.classList.add('btn-outline-secondary');
    });
    this.classList.remove('btn-outline-secondary', 'btn-outline-warning', 'btn-outline-info');
    this.classList.add('active');

    const filter = this.dataset.filter;
    document.querySelectorAll('.shop-item-col').forEach(col => {
      if (filter === 'all') {
        col.classList.remove('d-none');
      } else if (filter === 'new') {
        if (col.dataset.new === '1') {
          col.classList.remove('d-none');
        } else {
          col.classList.add('d-none');
        }
      } else if (filter === 'dept') {
        if (col.dataset.dept === '1') {
          col.classList.remove('d-none');
        } else {
          col.classList.add('d-none');
        }
      } else {
        if (col.dataset.type === filter) {
          col.classList.remove('d-none');
        } else {
          col.classList.add('d-none');
        }
      }
    });
  });
});

// Celebration Modal for Approved Payments
function showCelebrationModal(info) {
  if (info) {
    if (info.item_title) {
      const titleEl = document.getElementById('creditedItemTitle');
      if (titleEl) titleEl.innerHTML = '<i class="bi bi-stars"></i> ' + info.item_title;
    }
    if (info.amount) {
      const amtEl = document.getElementById('creditedAmountPaid');
      if (amtEl) amtEl.textContent = '₹' + info.amount;
    }
    if (info.tx_ref) {
      const refEl = document.getElementById('creditedTxRef');
      if (refEl) refEl.textContent = info.tx_ref;
    }
    if (info.current_coins !== undefined) {
      const coinsEl = document.getElementById('creditedCoinsNum');
      if (coinsEl) coinsEl.textContent = info.current_coins;
      document.querySelectorAll('.user-coins-val').forEach(el => el.textContent = info.current_coins);
    }
  }
  var el = document.getElementById('paymentCreditedModal');
  if (el && typeof bootstrap !== 'undefined') {
    var buyModalEl = document.getElementById('buyCoinsQrModal');
    if (buyModalEl) {
      var buyModal = bootstrap.Modal.getInstance(buyModalEl);
      if (buyModal) buyModal.hide();
    }
    var modal = new bootstrap.Modal(el, { backdrop: 'static' });
    modal.show();
  }
}

<?php if ($approvedPaymentPopup): ?>
document.addEventListener('DOMContentLoaded', function() {
  showCelebrationModal(null);
});
<?php endif; ?>

// Live Polling: Check if Admin approved payment while user is browsing (every 5 seconds)
setInterval(async function() {
  var el = document.getElementById('paymentCreditedModal');
  if (el && el.classList.contains('show')) return;
  try {
    const res = await fetch('buy_coins.php?action=check_approved&ajax=1');
    const data = await res.json();
    if (data && data.ok && data.approved && data.request) {
      showCelebrationModal(data.request);
    }
  } catch(e) {}
}, 5000);
</script>

<!-- Payment Credited Celebration Modal Popup -->
<div class="modal fade" id="paymentCreditedModal" tabindex="-1" aria-labelledby="paymentCreditedModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content qc-modal text-center p-4 border-warning border-opacity-50 shadow-lg">
      <div class="modal-body p-2">
        <!-- Glowing Coin Icon -->
        <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle shadow-lg" style="width:76px; height:76px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color:#fff;">
          <i class="bi bi-coin fs-1"></i>
        </div>

        <div class="mb-2">
          <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 px-3 py-1 fw-bold text-uppercase" style="font-size:0.75rem;">
            <i class="bi bi-check-circle-fill me-1"></i> Payment Verified &amp; Approved
          </span>
        </div>

        <h3 class="fw-bold text-white mb-2" id="paymentCreditedModalLabel">
          Coins Credited Successfully! 🎉
        </h3>

        <p class="text-muted small mb-4" style="line-height:1.6;">
          Your payment request has been confirmed and approved by the Administrator. Your requested items have been deposited directly into your account!
        </p>

        <!-- Receipt Card -->
        <div class="p-3 rounded-3 mb-4 text-start border border-secondary border-opacity-25" style="background: var(--qc-surface-2);">
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Package Credited:</span>
            <span class="fw-bold text-warning d-flex align-items-center gap-1" id="creditedItemTitle">
              <i class="bi bi-stars"></i> <?= e($approvedPaymentPopup['item_title'] ?? 'Coin Pack') ?>
            </span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Amount Paid:</span>
            <span class="fw-semibold text-white" id="creditedAmountPaid">₹<?= e(number_format((float)($approvedPaymentPopup['amount'] ?? 0), 2)) ?></span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="text-muted small">Transaction Ref:</span>
            <code class="text-info" style="font-size:0.8rem;" id="creditedTxRef"><?= e($approvedPaymentPopup['transaction_ref'] ?? 'N/A') ?></code>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted small">Total Wallet Balance:</span>
            <span class="badge bg-warning text-dark fw-bold px-3 py-1 fs-6" id="creditedWalletBalance">
              <i class="bi bi-coin me-1"></i> <span id="creditedCoinsNum"><?= (int)($approvedPaymentPopup['current_coins'] ?? $user['coins'] ?? 0) ?></span> Coins
            </span>
          </div>
        </div>

        <!-- Action Buttons in button format -->
        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
          <button type="button" class="btn qc-btn fw-bold px-4 py-2" data-bs-dismiss="modal">
            <i class="bi bi-check-lg me-1"></i> Awesome, Got It!
          </button>
          <a href="<?= e(base_url('student/index.php')) ?>" class="btn qc-btn-ghost fw-semibold px-4 py-2">
            <i class="bi bi-speedometer2 me-1"></i> Student Dashboard
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php portal_footer(); ?>