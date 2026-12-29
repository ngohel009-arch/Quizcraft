<?php
/**
 * QuizCraft - Super Admin: Cosmetics & Rewards Management
 * Manage system-wide & department-specific Avatars, Animated Frames, and Badges
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/gamification.php';

require_role('Super Admin');

$user = current_user();
$errors = [];
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $cost = max(0, (int)($_POST['cost'] ?? 100));
        $item_type = $_POST['item_type'] ?? 'avatar';
        if (!in_array($item_type, ['avatar', 'frame', 'badge'], true)) {
            $item_type = 'avatar';
        }

        $item_value = trim($_POST['item_value'] ?? '');
        $icon = trim($_POST['icon'] ?? 'bi-circle');
        $rarity = $_POST['rarity'] ?? 'common';
        if (!in_array($rarity, ['common', 'rare', 'epic', 'legendary'], true)) {
            $rarity = 'common';
        }

        $scope_type = $_POST['scope_type'] ?? 'global';
        $college_id = ($scope_type === 'targeted' && !empty($_POST['college_id'])) ? (int)$_POST['college_id'] : null;
        $department_id = ($scope_type === 'targeted' && !empty($_POST['department_id'])) ? (int)$_POST['department_id'] : null;

        $status = ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive';

        if (empty($name)) {
            $errors[] = 'Please provide an item name.';
        }
        if (empty($item_value)) {
            $errors[] = 'Please select or provide a style/value for the cosmetic item.';
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $conn->prepare('
                    INSERT INTO shop_items (name, description, cost, item_type, item_value, icon, college_id, department_id, created_by, rarity, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ');
                $userId = (int)$user['id'];
                $stmt->bind_param('ssisssiiiss', $name, $description, $cost, $item_type, $item_value, $icon, $college_id, $department_id, $userId, $rarity, $status);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Cosmetic item "' . e($name) . '" has been created successfully!');
            } else {
                $itemId = (int)($_POST['item_id'] ?? 0);
                $stmt = $conn->prepare('
                    UPDATE shop_items 
                    SET name = ?, description = ?, cost = ?, item_type = ?, item_value = ?, icon = ?, college_id = ?, department_id = ?, rarity = ?, status = ?
                    WHERE id = ?
                ');
                $stmt->bind_param('ssisssiissi', $name, $description, $cost, $item_type, $item_value, $icon, $college_id, $department_id, $rarity, $status, $itemId);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Cosmetic item "' . e($name) . '" has been updated.');
            }
            redirect(base_url('superadmin/cosmetics.php'));
        }
    }

    if ($action === 'toggle_status') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $currentStatus = $_POST['current_status'] ?? 'active';
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
        db_exec($conn, 'UPDATE shop_items SET status = ? WHERE id = ?', 'si', [$newStatus, $itemId]);
        set_flash('success', 'Item status updated to ' . ucfirst($newStatus) . '.');
        redirect(base_url('superadmin/cosmetics.php'));
    }

    if ($action === 'delete') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $item = db_one($conn, 'SELECT name FROM shop_items WHERE id = ?', 'i', [$itemId]);
        if ($item) {
            db_exec($conn, 'DELETE FROM shop_items WHERE id = ?', 'i', [$itemId]);
            set_flash('success', 'Cosmetic item "' . e($item['name']) . '" deleted.');
        }
        redirect(base_url('superadmin/cosmetics.php'));
    }
}

// Fetch Colleges and Departments for Scoping Dropdowns
$colleges = db_all($conn, 'SELECT id, name FROM colleges WHERE status = "active" ORDER BY name ASC');
$departments = db_all($conn, 'SELECT id, college_id, name, code FROM departments WHERE status = "active" ORDER BY name ASC');

// Query all shop items with college and department details
$filterType = $_GET['type'] ?? 'all';
$filterScope = $_GET['scope'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$sql = '
    SELECT si.*, c.name AS college_name, d.name AS department_name, d.code AS department_code,
           (SELECT COUNT(*) FROM user_inventory ui WHERE ui.item_id = si.id) AS purchase_count
    FROM shop_items si
    LEFT JOIN colleges c ON si.college_id = c.id
    LEFT JOIN departments d ON si.department_id = d.id
    WHERE 1=1
';
$types = '';
$params = [];

if ($filterType !== 'all') {
    $sql .= ' AND si.item_type = ?';
    $types .= 's';
    $params[] = $filterType;
}

if ($filterScope === 'global') {
    $sql .= ' AND si.college_id IS NULL AND si.department_id IS NULL';
} elseif ($filterScope === 'department') {
    $sql .= ' AND si.department_id IS NOT NULL';
} elseif ($filterScope === 'college') {
    $sql .= ' AND si.college_id IS NOT NULL AND si.department_id IS NULL';
}

if (!empty($search)) {
    $sql .= ' AND (si.name LIKE ? OR si.description LIKE ?)';
    $types .= 'ss';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= ' ORDER BY si.created_at DESC';
$items = db_all($conn, $sql, $types, $params);

// Statistics
$totalItems = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items');
$activeAvatars = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE item_type = "avatar" AND status = "active"');
$activeFrames = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE item_type = "frame" AND status = "active"');
$activeBadges = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE item_type = "badge" AND status = "active"');
$deptExclusives = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE department_id IS NOT NULL');

$framePresets = get_frame_presets();
$badgePresets = get_badge_presets();

$page_title = 'Rewards & Cosmetics Studio';
portal_header($page_title, 'superadmin');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h2 class="mb-1 fw-bold"><i class="bi bi-stars text-amber me-2"></i>Rewards & Cosmetics Studio</h2>
    <p class="text-muted mb-0">Create and manage avatars, glowing animated frames, and badges for all students or specific departments.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <button type="button" class="btn btn-outline-info shadow-sm fw-bold d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#aiCosmeticModal">
      <i class="bi bi-robot fs-5"></i> Generate with AI
    </button>
    <button type="button" class="btn qc-btn shadow-sm" data-bs-toggle="modal" data-bs-target="#createItemModal">
      <i class="bi bi-plus-circle me-1"></i> Create Manually
    </button>
  </div>
</div>

<!-- Metrics Cards Row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-warning bg-opacity-10 text-warning mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-shop"></i>
      </div>
      <div>
        <div class="text-muted small">Total Cosmetics</div>
        <div class="fs-4 fw-bold text-white"><?= $totalItems ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-primary bg-opacity-10 text-primary mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-person-bounding-box"></i>
      </div>
      <div>
        <div class="text-muted small">Avatars</div>
        <div class="fs-4 fw-bold text-primary"><?= $activeAvatars ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-info bg-opacity-10 text-info mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-circle-square"></i>
      </div>
      <div>
        <div class="text-muted small">Animated Frames</div>
        <div class="fs-4 fw-bold text-info"><?= $activeFrames ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-success bg-opacity-10 text-success mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-award-fill"></i>
      </div>
      <div>
        <div class="text-muted small">Cosmetic Badges</div>
        <div class="fs-4 fw-bold text-success"><?= $activeBadges ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-danger bg-opacity-10 text-danger mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-diagram-3-fill"></i>
      </div>
      <div>
        <div class="text-muted small">Dept Exclusives</div>
        <div class="fs-4 fw-bold text-danger"><?= $deptExclusives ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Filter Toolbar -->
<div class="qc-card p-3 mb-4">
  <form method="get" class="row g-2 align-items-center">
    <div class="col-12 col-md-4">
      <div class="input-group">
        <span class="input-group-text bg-surface-2 border-secondary border-opacity-25"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Search by item name or description..." value="<?= e($search) ?>">
      </div>
    </div>
    <div class="col-6 col-md-3">
      <select name="type" class="form-select" onchange="this.form.submit()">
        <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Item Types</option>
        <option value="avatar" <?= $filterType === 'avatar' ? 'selected' : '' ?>>Avatars 👤</option>
        <option value="frame" <?= $filterType === 'frame' ? 'selected' : '' ?>>Avatar Frames 🖼️</option>
        <option value="badge" <?= $filterType === 'badge' ? 'selected' : '' ?>>Badges 🎖️</option>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <select name="scope" class="form-select" onchange="this.form.submit()">
        <option value="all" <?= $filterScope === 'all' ? 'selected' : '' ?>>All Target Scopes</option>
        <option value="global" <?= $filterScope === 'global' ? 'selected' : '' ?>>🌐 Global (All Students)</option>
        <option value="department" <?= $filterScope === 'department' ? 'selected' : '' ?>>⚡ Department Exclusives</option>
        <option value="college" <?= $filterScope === 'college' ? 'selected' : '' ?>>🏛️ College Exclusives</option>
      </select>
    </div>
    <div class="col-12 col-md-2 text-md-end">
      <?php if (!empty($search) || $filterType !== 'all' || $filterScope !== 'all'): ?>
        <a href="<?= e(base_url('superadmin/cosmetics.php')) ?>" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Items Grid -->
<?php if (empty($items)): ?>
  <div class="qc-card text-center py-5">
    <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width:58px;height:58px;font-size:1.6rem;">
      <i class="bi bi-stars"></i>
    </div>
    <h4>No Cosmetic Items Found</h4>
    <p class="text-muted mb-3">No rewards match your current search and filters. Create one to get started!</p>
    <button type="button" class="btn qc-btn btn-sm" data-bs-toggle="modal" data-bs-target="#createItemModal">Create Item</button>
  </div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($items as $it): 
      $type = $it['item_type'];
      $isDept = !empty($it['department_id']);
      $isCollege = !empty($it['college_id']) && empty($it['department_id']);
      $isActive = ($it['status'] === 'active');
      $rarity = $it['rarity'] ?: 'common';
    ?>
      <div class="col-md-6 col-lg-4 col-xl-3">
        <div class="qc-card qc-card-hover h-100 d-flex flex-column p-3 shadow-sm border-2 <?= $isActive ? '' : 'opacity-75' ?>">
          
          <!-- Top Row Tags -->
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge qc-rarity-pill qc-rarity-<?= e($rarity) ?>"><?= ucfirst(e($rarity)) ?></span>
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 fw-bold">
              <i class="bi bi-coin me-1"></i> <?= (int)$it['cost'] ?> Coins
            </span>
          </div>

          <!-- Preview Area -->
          <div class="text-center my-3 py-2 bg-surface-2 rounded-3 position-relative">
            <?php if ($type === 'avatar'): ?>
              <img src="<?= e(avatar_url($it['item_value'], $it['name'])) ?>" class="rounded-circle border border-2 border-warning shadow-sm" width="68" height="68" alt="<?= e($it['name']) ?>">
            <?php elseif ($type === 'frame'): ?>
              <div class="d-inline-block">
                <?= render_avatar('https://api.dicebear.com/7.x/bottts/svg?seed=Preview', 68, ['frame' => $it['item_value']]) ?>
              </div>
            <?php elseif ($type === 'badge'): ?>
              <div class="py-2">
                <?= render_user_badge(['name' => $it['name'], 'icon' => $it['icon'] ?: 'bi-award', 'item_value' => $it['item_value']], ['size' => 'lg']) ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Scope Tag -->
          <div class="mb-2">
            <?php if ($isDept): ?>
              <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 text-truncate d-inline-block max-w-100" title="<?= e($it['department_name']) ?>">
                <i class="bi bi-laptop me-1"></i><?= e($it['department_name'] ?? 'Department') ?>
              </span>
            <?php elseif ($isCollege): ?>
              <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 text-truncate d-inline-block max-w-100" title="<?= e($it['college_name']) ?>">
                <i class="bi bi-bank me-1"></i><?= e($it['college_name'] ?? 'College') ?>
              </span>
            <?php else: ?>
              <span class="badge bg-surface-3 text-muted border">
                <i class="bi bi-globe me-1"></i>Global
              </span>
            <?php endif; ?>
            <span class="badge bg-surface-2 text-muted border ms-1"><?= ucfirst(e($type)) ?></span>
          </div>

          <h5 class="fw-bold mb-1 fs-6 text-white"><?= e($it['name']) ?></h5>
          <p class="text-muted small flex-grow-1 mb-3" style="font-size:0.78rem; line-height: 1.45;">
            <?= e($it['description']) ?>
          </p>

          <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25 mt-auto">
            <span class="text-muted small" style="font-size:0.75rem;">
              <i class="bi bi-bag-check me-1"></i><?= (int)$it['purchase_count'] ?> Owned
            </span>
            
            <div class="d-flex gap-1">
              <!-- Toggle Status -->
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <input type="hidden" name="current_status" value="<?= e($it['status']) ?>">
                <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-success' : 'btn-outline-secondary' ?>" title="<?= $isActive ? 'Active (Click to Deactivate)' : 'Inactive (Click to Activate)' ?>">
                  <i class="bi <?= $isActive ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                </button>
              </form>

              <!-- Edit Button -->
              <button type="button" class="btn btn-sm btn-outline-info edit-item-btn" 
                data-item='<?= json_encode($it, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>'
                title="Edit Item">
                <i class="bi bi-pencil"></i>
              </button>

              <!-- Delete Button -->
              <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this item?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Item">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- ================= CREATE ITEM MODAL ================= -->
<div class="modal fade" id="createItemModal" tabindex="-1" aria-labelledby="createItemModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border shadow-lg">
      <div class="modal-header border-secondary border-opacity-25">
        <h5 class="modal-title fw-bold" id="createItemModalLabel"><i class="bi bi-stars text-amber me-2"></i>Create New Cosmetic Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" id="createItemForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        
        <div class="modal-body">
          <div class="row g-3">
            
            <!-- Item Type Selection -->
            <div class="col-12">
              <label class="form-label small fw-semibold">Item Type</label>
              <div class="d-flex gap-2">
                <input type="radio" class="btn-check" name="item_type" id="type_avatar" value="avatar" checked onchange="toggleItemTypeControls('create')">
                <label class="btn btn-outline-warning flex-fill py-2" for="type_avatar"><i class="bi bi-person-circle me-1"></i> Avatar</label>

                <input type="radio" class="btn-check" name="item_type" id="type_frame" value="frame" onchange="toggleItemTypeControls('create')">
                <label class="btn btn-outline-info flex-fill py-2" for="type_frame"><i class="bi bi-circle-square me-1"></i> Avatar Frame</label>

                <input type="radio" class="btn-check" name="item_type" id="type_badge" value="badge" onchange="toggleItemTypeControls('create')">
                <label class="btn btn-outline-success flex-fill py-2" for="type_badge"><i class="bi bi-award-fill me-1"></i> Cosmetic Badge</label>
              </div>
            </div>

            <!-- Name & Cost -->
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Item Name *</label>
              <input type="text" name="name" class="form-control" placeholder="e.g. Cyberpunk Coder Frame" required>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Cost (Coins) *</label>
              <div class="input-group">
                <span class="input-group-text bg-warning text-dark fw-bold"><i class="bi bi-coin"></i></span>
                <input type="number" name="cost" class="form-control" value="100" min="0" required>
              </div>
            </div>

            <!-- Description -->
            <div class="col-12">
              <label class="form-label small fw-semibold">Description</label>
              <textarea name="description" rows="2" class="form-control" placeholder="Short description of this reward..."></textarea>
            </div>

            <!-- Rarity & Status -->
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Rarity Tier</label>
              <select name="rarity" class="form-select">
                <option value="common">Common (Standard)</option>
                <option value="rare" selected>Rare (Vibrant)</option>
                <option value="epic">Epic (Animated Glow)</option>
                <option value="legendary">Legendary (Supreme Crest)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Initial Status</label>
              <select name="status" class="form-select">
                <option value="active" selected>Active (Available in Shop)</option>
                <option value="inactive">Inactive (Draft / Hidden)</option>
              </select>
            </div>

            <!-- Target Scope: Global vs Targeted -->
            <div class="col-12 pt-2 border-top border-secondary border-opacity-25">
              <label class="form-label small fw-semibold d-block">Target Scope</label>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="scope_type" id="scope_global_create" value="global" checked onchange="toggleScopeControls('create')">
                <label class="form-check-label" for="scope_global_create">🌐 Global (All Colleges & Departments)</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="scope_type" id="scope_targeted_create" value="targeted" onchange="toggleScopeControls('create')">
                <label class="form-check-label" for="scope_targeted_create">🎯 Specific College / Department</label>
              </div>
            </div>

            <!-- College & Department Selectors -->
            <div class="col-md-6 scope-targeted-fields-create d-none">
              <label class="form-label small fw-semibold">Target College</label>
              <select name="college_id" id="college_select_create" class="form-select" onchange="filterDepartments('create')">
                <option value="">-- All Colleges --</option>
                <?php foreach ($colleges as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 scope-targeted-fields-create d-none">
              <label class="form-label small fw-semibold">Target Department</label>
              <select name="department_id" id="department_select_create" class="form-select">
                <option value="">-- All Departments in College --</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" data-college="<?= (int)$d['college_id'] ?>">
                    <?= e($d['name']) ?> (<?= e($d['code'] ?: 'Dept') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Dynamic Style & Visual Selector -->
            <div class="col-12 pt-2 border-top border-secondary border-opacity-25">
              
              <!-- Frame Presets Picker -->
              <div id="frame_picker_create" class="d-none">
                <label class="form-label small fw-semibold">Select Frame Style Preset *</label>
                <div class="row g-2 mb-2">
                  <?php foreach ($framePresets as $fKey => $fInfo): ?>
                    <div class="col-6 col-sm-4">
                      <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100 frame-preset-option" style="background: var(--qc-surface-2);">
                        <input type="radio" name="frame_preset" value="<?= e($fKey) ?>" onchange="selectFramePreset('create', '<?= e($fKey) ?>', '<?= e($fInfo['rarity']) ?>')">
                        <span class="d-inline-block rounded-circle" style="width:18px;height:18px;background:<?= e($fInfo['preview_color']) ?>;"></span>
                        <span class="small fw-semibold text-truncate"><?= e($fInfo['name']) ?></span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Badge Presets Picker -->
              <div id="badge_picker_create" class="d-none">
                <label class="form-label small fw-semibold">Select Badge Icon & Color Theme *</label>
                <div class="row g-2 mb-2">
                  <?php foreach ($badgePresets as $bPreset): ?>
                    <div class="col-6 col-sm-4">
                      <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100" style="background: var(--qc-surface-2);">
                        <input type="radio" name="badge_preset" value="<?= e($bPreset['color']) ?>" data-icon="<?= e($bPreset['icon']) ?>" data-name="<?= e($bPreset['name']) ?>" onchange="selectBadgePreset('create', this)">
                        <span class="qc-cosmetic-badge badge-<?= e($bPreset['color']) ?>"><i class="bi <?= e($bPreset['icon']) ?>"></i></span>
                        <span class="small fw-semibold text-truncate"><?= e($bPreset['name']) ?></span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Avatar Presets Picker -->
              <div id="avatar_picker_create">
                <label class="form-label small fw-semibold">Avatar Style / Seed *</label>
                <div class="row g-2 mb-2">
                  <?php 
                  $avatarSeeds = [
                    ['Adventurer Hero', 'https://api.dicebear.com/7.x/adventurer/svg?seed=AdventurerHero'],
                    ['Cyber Bot Companion', 'https://api.dicebear.com/7.x/bottts/svg?seed=CyberBot'],
                    ['Pixel Art Coder', 'https://api.dicebear.com/7.x/pixel-art/svg?seed=PixelCoder'],
                    ['Lorelei Scholar', 'https://api.dicebear.com/7.x/lorelei/svg?seed=ScholarPro'],
                    ['Big Smile Genius', 'https://api.dicebear.com/7.x/big-smile/svg?seed=GeniusSmile'],
                    ['Notionist Thinker', 'https://api.dicebear.com/7.x/notionists/svg?seed=ThinkerNotion'],
                  ];
                  foreach ($avatarSeeds as $av):
                  ?>
                    <div class="col-6 col-sm-4">
                      <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100" style="background: var(--qc-surface-2);">
                        <input type="radio" name="avatar_seed" value="<?= e($av[1]) ?>" onchange="selectAvatarPreset('create', '<?= e($av[1]) ?>', '<?= e($av[0]) ?>')">
                        <img src="<?= e($av[1]) ?>" width="24" height="24" class="rounded-circle" alt="">
                        <span class="small fw-semibold text-truncate"><?= e($av[0]) ?></span>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Direct Value / Icon Input (Flexible Fallback) -->
              <div class="row g-2 mt-1">
                <div class="col-md-8">
                  <label class="form-label small fw-semibold">Custom Item Value / CSS Class / Image URL</label>
                  <input type="text" name="item_value" id="item_value_create" class="form-control" placeholder="Value, URL, or CSS class" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label small fw-semibold">Bootstrap Icon</label>
                  <input type="text" name="icon" id="icon_create" class="form-control" value="bi-stars" placeholder="e.g. bi-trophy-fill">
                </div>
              </div>

            </div>

          </div>
        </div>
        <div class="modal-footer border-secondary border-opacity-25">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn shadow-sm"><i class="bi bi-check-circle me-1"></i> Save & Publish</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= EDIT ITEM MODAL ================= -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border shadow-lg">
      <div class="modal-header border-secondary border-opacity-25">
        <h5 class="modal-title fw-bold" id="editItemModalLabel"><i class="bi bi-pencil-square text-amber me-2"></i>Edit Cosmetic Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" id="editItemForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="item_id" id="edit_item_id">
        
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Item Type</label>
              <select name="item_type" id="edit_item_type" class="form-select">
                <option value="avatar">Avatar</option>
                <option value="frame">Avatar Frame</option>
                <option value="badge">Cosmetic Badge</option>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Item Name *</label>
              <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Cost (Coins) *</label>
              <input type="number" name="cost" id="edit_cost" class="form-control" min="0" required>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Description</label>
              <textarea name="description" id="edit_description" rows="2" class="form-control"></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label small fw-semibold">Rarity Tier</label>
              <select name="rarity" id="edit_rarity" class="form-select">
                <option value="common">Common</option>
                <option value="rare">Rare</option>
                <option value="epic">Epic</option>
                <option value="legendary">Legendary</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Status</label>
              <select name="status" id="edit_status" class="form-select">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>

            <!-- Target Scope in Edit -->
            <div class="col-md-6">
              <label class="form-label small fw-semibold">College (Optional)</label>
              <select name="college_id" id="edit_college_id" class="form-select" onchange="filterDepartments('edit')">
                <option value="">-- Global (All Colleges) --</option>
                <?php foreach ($colleges as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Department (Optional)</label>
              <select name="department_id" id="edit_department_id" class="form-select">
                <option value="">-- Global (All Departments) --</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" data-college="<?= (int)$d['college_id'] ?>">
                    <?= e($d['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-8">
              <label class="form-label small fw-semibold">Item Value / Style Class / URL *</label>
              <input type="text" name="item_value" id="edit_item_value" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Icon</label>
              <input type="text" name="icon" id="edit_icon" class="form-control">
            </div>

          </div>
        </div>
        <div class="modal-footer border-secondary border-opacity-25">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn shadow-sm"><i class="bi bi-save me-1"></i> Update Item</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ==========================================
     AI COSMETIC GENERATOR MODAL (SUPER ADMIN)
     ========================================== -->
<div class="modal fade" id="aiCosmeticModal" tabindex="-1" aria-labelledby="aiCosmeticModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border-2 border-info shadow-lg" style="background: var(--qc-surface);">
      
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="qc-icon bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-0" style="width:38px;height:38px;font-size:1.2rem;">
            <i class="bi bi-robot"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold text-white mb-0" id="aiCosmeticModalLabel">AI Cosmetic Generator Studio</h5>
            <small class="text-muted">Describe your dream cosmetic and AI will design, style, and calibrate it instantly.</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        
        <!-- STEP 1: PROMPT INPUT -->
        <div id="aiPromptSection">
          <div class="mb-3">
            <label class="form-label fw-semibold text-white">
              <i class="bi bi-chat-left-dots text-info me-1"></i> What would you like to create?
            </label>
            <textarea id="aiPromptInput" class="form-control" rows="3" placeholder="e.g., A futuristic neon matrix frame for 3rd-year computer engineering students with pulsating glowing cyan circuits..."></textarea>
          </div>

          <!-- Quick Starter Prompt Chips -->
          <div class="mb-4">
            <label class="form-label small text-muted mb-2"><i class="bi bi-lightbulb text-warning me-1"></i> Quick Inspiration Starters:</label>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="Electric neon cyan cyber frame for Computer Engineering students with animated matrix pulses" data-type="frame">
                ⚡ Cyber Matrix Frame
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="Master of Python algorithms and bug exterminator badge with emerald snake icon" data-type="badge">
                🐍 Python Code Wizard Badge
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="24K gold radiant valedictorian champion frame with glowing laurels" data-type="frame">
                👑 24K Gold Honor Frame
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="Futuristic neural cybernetic cyborg android avatar for AI enthusiasts" data-type="avatar">
                🤖 AI Neural Cyborg Avatar
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="Blazing crimson inferno flame frame for high-speed quiz streak champions" data-type="frame">
                🔥 Crimson Blaze Frame
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-starter-chip" data-prompt="Diamond mind prodigy badge for students with perfect 100% accuracy" data-type="badge">
                💎 Diamond Mind Badge
              </button>
            </div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label small fw-semibold text-white">Item Type Focus</label>
              <select id="aiItemTypeSelect" class="form-select">
                <option value="auto">✨ AI Auto-Detect (Best Fit)</option>
                <option value="frame">🖼️ Animated Avatar Frame</option>
                <option value="badge">🎖️ Honor Badge</option>
                <option value="avatar">👤 Character Avatar</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold text-white">Target Scope</label>
              <select id="aiScopeSelect" class="form-select" onchange="toggleAiScopeControls()">
                <option value="global">🌐 Global (All Students)</option>
                <option value="targeted">🎯 Targeted (College / Department)</option>
              </select>
            </div>
          </div>

          <div id="aiTargetedScopeRow" class="row g-3 mb-4 d-none">
            <div class="col-md-6">
              <label class="form-label small text-muted">College Campus</label>
              <select id="aiCollegeSelect" class="form-select form-select-sm" onchange="filterAiDepartments()">
                <option value="">-- All / General College --</option>
                <?php foreach ($colleges as $c): ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small text-muted">Specific Department</label>
              <select id="aiDepartmentSelect" class="form-select form-select-sm">
                <option value="">-- All Departments in College --</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" data-college="<?= (int)$d['college_id'] ?>"><?= e($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="button" id="btnGenerateAi" class="btn btn-info text-dark fw-bold px-4 py-2 shadow-sm d-flex align-items-center gap-2">
              <i class="bi bi-stars"></i> <span id="btnGenerateAiText">Generate Cosmetic with AI</span>
            </button>
          </div>
        </div>

        <!-- STEP 2: LIVE PREVIEW & ACCEPT SECTION (Hidden Initially) -->
        <div id="aiPreviewSection" class="d-none">
          
          <div class="alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 d-flex align-items-center gap-2 py-2 mb-3">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span class="small fw-semibold text-white">AI successfully designed this cosmetic reward! Review live preview and adjust below before publishing.</span>
          </div>

          <div class="row g-4 mb-4 align-items-center">
            <!-- Left Live Visual Preview Graphic -->
            <div class="col-12 col-md-5 text-center">
              <div class="p-4 bg-surface-2 rounded-3 border border-secondary border-opacity-25 position-relative">
                <span class="badge bg-secondary position-absolute top-0 start-0 m-2 small" id="aiPreviewRarityBadge">Epic</span>
                <span class="badge qc-badge-ai position-absolute top-0 end-0 m-2 small">🤖 AI Designed</span>

                <div id="aiLiveGraphicContainer" class="my-3 d-flex justify-content-center align-items-center" style="min-height: 110px;">
                  <!-- Dynamically rendered via render_avatar or render_user_badge -->
                </div>

                <div class="fw-bold text-white fs-5 mb-1" id="aiLivePreviewTitle">Cyber Matrix Frame</div>
                <div class="text-muted small mb-2" id="aiLivePreviewType">Animated Frame</div>
                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-1 fw-bold fs-6">
                  <i class="bi bi-coin me-1"></i> <span id="aiLivePreviewCost">120</span> Coins
                </span>
              </div>
            </div>

            <!-- Right Editable Adjustment Form -->
            <div class="col-12 col-md-7">
              <div class="row g-2">
                <div class="col-8">
                  <label class="form-label small text-muted mb-1">Item Name</label>
                  <input type="text" id="aiEditName" class="form-control form-control-sm text-white">
                </div>
                <div class="col-4">
                  <label class="form-label small text-muted mb-1">Cost (Coins)</label>
                  <input type="number" id="aiEditCost" class="form-control form-control-sm text-white" min="10" max="1000">
                </div>
                <div class="col-6">
                  <label class="form-label small text-muted mb-1">Rarity Tier</label>
                  <select id="aiEditRarity" class="form-select form-select-sm">
                    <option value="common">Common</option>
                    <option value="rare">Rare</option>
                    <option value="epic">Epic</option>
                    <option value="legendary">Legendary</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label small text-muted mb-1">Bootstrap Icon</label>
                  <input type="text" id="aiEditIcon" class="form-control form-control-sm text-white">
                </div>
                <div class="col-12">
                  <label class="form-label small text-muted mb-1">Style Value / Preset</label>
                  <input type="text" id="aiEditItemValue" class="form-control form-control-sm text-white">
                </div>
                <div class="col-12">
                  <label class="form-label small text-muted mb-1">Description</label>
                  <textarea id="aiEditDescription" class="form-control form-control-sm text-white" rows="2"></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Hidden Item Type Holder -->
          <input type="hidden" id="aiAcceptedItemType" value="frame">

          <!-- Action Buttons -->
          <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-25">
            <button type="button" id="btnAiRegenerate" class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-arrow-clockwise me-1"></i> Try Another Prompt
            </button>
            <button type="button" id="btnAiAcceptAndPublish" class="btn qc-btn px-4 shadow-sm fw-bold">
              <i class="bi bi-cloud-upload-fill me-1"></i> Accept & Publish to Shop
            </button>
          </div>

        </div>

      </div>

    </div>
  </div>
</div>

<script>
function toggleItemTypeControls(mode) {
  const isAvatar = document.getElementById(`type_avatar`).checked;
  const isFrame = document.getElementById(`type_frame`).checked;
  const isBadge = document.getElementById(`type_badge`).checked;

  document.getElementById(`avatar_picker_${mode}`).classList.toggle('d-none', !isAvatar);
  document.getElementById(`frame_picker_${mode}`).classList.toggle('d-none', !isFrame);
  document.getElementById(`badge_picker_${mode}`).classList.toggle('d-none', !isBadge);
}

function toggleScopeControls(mode) {
  const isTargeted = document.getElementById(`scope_targeted_${mode}`).checked;
  document.querySelectorAll(`.scope-targeted-fields-${mode}`).forEach(el => {
    el.classList.toggle('d-none', !isTargeted);
  });
}

function filterDepartments(mode) {
  const collegeId = document.getElementById(`college_select_${mode}`) ? document.getElementById(`college_select_${mode}`).value : document.getElementById(`edit_college_id`).value;
  const deptSelect = document.getElementById(`department_select_${mode}`) || document.getElementById(`edit_department_id`);
  
  Array.from(deptSelect.options).forEach(opt => {
    if (!opt.value) return;
    const optCol = opt.getAttribute('data-college');
    if (!collegeId || optCol === collegeId) {
      opt.style.display = '';
    } else {
      opt.style.display = 'none';
      if (opt.selected) opt.selected = false;
    }
  });
}

function toggleAiScopeControls() {
  const isTargeted = document.getElementById('aiScopeSelect').value === 'targeted';
  document.getElementById('aiTargetedScopeRow').classList.toggle('d-none', !isTargeted);
}

function filterAiDepartments() {
  const collegeId = document.getElementById('aiCollegeSelect').value;
  const deptSelect = document.getElementById('aiDepartmentSelect');
  Array.from(deptSelect.options).forEach(opt => {
    if (!opt.value) return;
    const optCol = opt.getAttribute('data-college');
    if (!collegeId || optCol === collegeId) {
      opt.style.display = '';
    } else {
      opt.style.display = 'none';
      if (opt.selected) opt.selected = false;
    }
  });
}

function selectFramePreset(mode, frameKey, rarity) {
  document.getElementById(`item_value_${mode}`).value = frameKey;
  document.getElementById(`icon_${mode}`).value = 'bi-circle-square';
  const nameInput = document.querySelector(`#${mode}ItemForm input[name="name"]`);
  if (!nameInput.value) {
    nameInput.value = frameKey.replace('frame-', '').replace('-', ' ').replace(/\b\w/g, l => l.toUpperCase()) + ' Frame';
  }
}

function selectBadgePreset(mode, radio) {
  const color = radio.value;
  const icon = radio.getAttribute('data-icon');
  const badgeName = radio.getAttribute('data-name');
  
  document.getElementById(`item_value_${mode}`).value = color;
  document.getElementById(`icon_${mode}`).value = icon;
  const nameInput = document.querySelector(`#${mode}ItemForm input[name="name"]`);
  if (!nameInput.value) {
    nameInput.value = badgeName + ' Badge';
  }
}

function selectAvatarPreset(mode, url, name) {
  document.getElementById(`item_value_${mode}`).value = url;
  document.getElementById(`icon_${mode}`).value = 'bi-person-circle';
  const nameInput = document.querySelector(`#${mode}ItemForm input[name="name"]`);
  if (!nameInput.value) {
    nameInput.value = name;
  }
}

// Attach Edit Item Handlers
document.querySelectorAll('.edit-item-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    const it = JSON.parse(this.dataset.item);
    document.getElementById('edit_item_id').value = it.id;
    document.getElementById('edit_name').value = it.name;
    document.getElementById('edit_description').value = it.description || '';
    document.getElementById('edit_cost').value = it.cost;
    document.getElementById('edit_item_type').value = it.item_type;
    document.getElementById('edit_item_value').value = it.item_value;
    document.getElementById('edit_icon').value = it.icon || '';
    document.getElementById('edit_rarity').value = it.rarity || 'common';
    document.getElementById('edit_status').value = it.status;
    document.getElementById('edit_college_id').value = it.college_id || '';
    filterDepartments('edit');
    document.getElementById('edit_department_id').value = it.department_id || '';

    const editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
    editModal.show();
  });
});

// Quick starter prompt click
document.querySelectorAll('.ai-starter-chip').forEach(chip => {
  chip.addEventListener('click', function() {
    document.getElementById('aiPromptInput').value = this.dataset.prompt;
    document.getElementById('aiItemTypeSelect').value = this.dataset.type || 'auto';
  });
});

// AI Generation Trigger
document.getElementById('btnGenerateAi').addEventListener('click', async function() {
  const prompt = document.getElementById('aiPromptInput').value.trim();
  if (!prompt) {
    alert('Please enter a prompt describing the cosmetic item.');
    document.getElementById('aiPromptInput').focus();
    return;
  }

  const btn = this;
  const btnText = document.getElementById('btnGenerateAiText');
  const origHtml = btnText.innerHTML;

  btn.disabled = true;
  btnText.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Designing Cosmetic with AI...';

  try {
    const itemType = document.getElementById('aiItemTypeSelect').value;
    const isTargeted = document.getElementById('aiScopeSelect').value === 'targeted';
    const collegeId = isTargeted ? document.getElementById('aiCollegeSelect').value : '';
    const departmentId = isTargeted ? document.getElementById('aiDepartmentSelect').value : '';

    const res = await fetch('<?= e(base_url('api/ai_cosmetic.php')) ?>', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '<?= csrf_token() ?>'
      },
      body: JSON.stringify({
        action: 'generate',
        prompt: prompt,
        item_type: itemType,
        college_id: collegeId,
        department_id: departmentId,
        csrf_token: '<?= csrf_token() ?>'
      })
    });

    const data = await res.json();
    if (!data.success) {
      alert(data.message || 'AI generation failed. Please try again.');
      return;
    }

    // Populate Live Preview & Editable fields
    const item = data.item;
    document.getElementById('aiLiveGraphicContainer').innerHTML = data.preview_html;
    document.getElementById('aiLivePreviewTitle').innerText = item.name;
    document.getElementById('aiLivePreviewType').innerText = item.item_type.toUpperCase();
    document.getElementById('aiLivePreviewCost').innerText = item.cost;
    document.getElementById('aiPreviewRarityBadge').innerText = item.rarity.toUpperCase();

    document.getElementById('aiAcceptedItemType').value = item.item_type;
    document.getElementById('aiEditName').value = item.name;
    document.getElementById('aiEditCost').value = item.cost;
    document.getElementById('aiEditRarity').value = item.rarity;
    document.getElementById('aiEditIcon').value = item.icon;
    document.getElementById('aiEditItemValue').value = item.item_value;
    document.getElementById('aiEditDescription').value = item.description;

    // Show Preview Section
    document.getElementById('aiPromptSection').classList.add('d-none');
    document.getElementById('aiPreviewSection').classList.remove('d-none');

  } catch (err) {
    console.error(err);
    alert('An unexpected error occurred during AI generation. Please check your connection.');
  } finally {
    btn.disabled = false;
    btnText.innerHTML = origHtml;
  }
});

// Regenerate / Back button
document.getElementById('btnAiRegenerate').addEventListener('click', function() {
  document.getElementById('aiPreviewSection').classList.add('d-none');
  document.getElementById('aiPromptSection').classList.remove('d-none');
});

// Accept and Publish to Shop
document.getElementById('btnAiAcceptAndPublish').addEventListener('click', async function() {
  const btn = this;
  const origHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Publishing to Shop...';

  try {
    const isTargeted = document.getElementById('aiScopeSelect').value === 'targeted';
    const collegeId = isTargeted ? document.getElementById('aiCollegeSelect').value : null;
    const departmentId = isTargeted ? document.getElementById('aiDepartmentSelect').value : null;

    const payload = {
      action: 'accept',
      name: document.getElementById('aiEditName').value.trim(),
      cost: document.getElementById('aiEditCost').value,
      rarity: document.getElementById('aiEditRarity').value,
      icon: document.getElementById('aiEditIcon').value.trim(),
      item_value: document.getElementById('aiEditItemValue').value.trim(),
      description: document.getElementById('aiEditDescription').value.trim(),
      item_type: document.getElementById('aiAcceptedItemType').value,
      college_id: collegeId,
      department_id: departmentId,
      csrf_token: '<?= csrf_token() ?>'
    };

    const res = await fetch('<?= e(base_url('api/ai_cosmetic.php')) ?>', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '<?= csrf_token() ?>'
      },
      body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (!data.success) {
      alert(data.message || 'Failed to publish cosmetic reward.');
      btn.disabled = false;
      btn.innerHTML = origHtml;
      return;
    }

    // Success!
    alert(data.message || 'Reward published to shop successfully!');
    window.location.reload();

  } catch (err) {
    console.error(err);
    alert('Failed to publish cosmetic reward. Please try again.');
    btn.disabled = false;
    btn.innerHTML = origHtml;
  }
});
</script>

<?php portal_footer(); ?>

