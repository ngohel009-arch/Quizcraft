<?php
/**
 * QuizCraft - Teacher Portal: Department Rewards & Cosmetics Studio
 * Allows teachers to create and manage custom frames & badges specific to their department
 */
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/gamification.php';

require_role('Teacher');

$user = current_user();
$teacherCollegeId = !empty($user['college_id']) ? (int)$user['college_id'] : 1;
$teacherDeptId = !empty($user['department_id']) ? (int)$user['department_id'] : 1;
$deptName = $user['department_name'] ?? 'Academic Department';
$collegeName = $user['college_name'] ?? 'College';

$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $cost = max(0, (int)($_POST['cost'] ?? 100));
        $item_type = $_POST['item_type'] ?? 'frame';
        if (!in_array($item_type, ['avatar', 'frame', 'badge'], true)) {
            $item_type = 'frame';
        }

        $item_value = trim($_POST['item_value'] ?? '');
        $icon = trim($_POST['icon'] ?? 'bi-circle');
        $rarity = $_POST['rarity'] ?? 'rare';
        if (!in_array($rarity, ['common', 'rare', 'epic', 'legendary'], true)) {
            $rarity = 'rare';
        }

        $status = ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive';

        if (empty($name)) {
            $errors[] = 'Please provide a reward name.';
        }
        if (empty($item_value)) {
            $errors[] = 'Please select a style preset or value for this reward.';
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $conn->prepare('
                    INSERT INTO shop_items (name, description, cost, item_type, item_value, icon, college_id, department_id, created_by, rarity, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ');
                $userId = (int)$user['id'];
                $stmt->bind_param('ssisssiiiss', $name, $description, $cost, $item_type, $item_value, $icon, $teacherCollegeId, $teacherDeptId, $userId, $rarity, $status);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Department reward "' . e($name) . '" created for ' . e($deptName) . '!');
            } else {
                $itemId = (int)($_POST['item_id'] ?? 0);
                // Verify this item belongs to the teacher's department or was created by teacher
                $existing = db_one($conn, 'SELECT id FROM shop_items WHERE id = ? AND (department_id = ? OR created_by = ?)', 'iii', [$itemId, $teacherDeptId, (int)$user['id']]);
                if ($existing) {
                    $stmt = $conn->prepare('
                        UPDATE shop_items 
                        SET name = ?, description = ?, cost = ?, item_type = ?, item_value = ?, icon = ?, rarity = ?, status = ?
                        WHERE id = ? AND (department_id = ? OR created_by = ?)
                    ');
                    $stmt->bind_param('ssisssssiii', $name, $description, $cost, $item_type, $item_value, $icon, $rarity, $status, $itemId, $teacherDeptId, (int)$user['id']);
                    $stmt->execute();
                    $stmt->close();
                    set_flash('success', 'Department reward "' . e($name) . '" updated.');
                }
            }
            redirect(base_url('teacher/cosmetics.php'));
        }
    }

    if ($action === 'toggle_status') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $currentStatus = $_POST['current_status'] ?? 'active';
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
        db_exec($conn, 'UPDATE shop_items SET status = ? WHERE id = ? AND (department_id = ? OR created_by = ?)', 'siii', [$newStatus, $itemId, $teacherDeptId, (int)$user['id']]);
        set_flash('success', 'Reward status updated to ' . ucfirst($newStatus) . '.');
        redirect(base_url('teacher/cosmetics.php'));
    }

    if ($action === 'delete') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $item = db_one($conn, 'SELECT name FROM shop_items WHERE id = ? AND (department_id = ? OR created_by = ?)', 'iii', [$itemId, $teacherDeptId, (int)$user['id']]);
        if ($item) {
            db_exec($conn, 'DELETE FROM shop_items WHERE id = ?', 'i', [$itemId]);
            set_flash('success', 'Department reward "' . e($item['name']) . '" deleted.');
        }
        redirect(base_url('teacher/cosmetics.php'));
    }
}

// Query department items
$filterType = $_GET['type'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$sql = '
    SELECT si.*, 
           (SELECT COUNT(*) FROM user_inventory ui WHERE ui.item_id = si.id) AS purchase_count
    FROM shop_items si
    WHERE (si.department_id = ? OR si.created_by = ?)
';
$types = 'ii';
$params = [$teacherDeptId, (int)$user['id']];

if ($filterType !== 'all') {
    $sql .= ' AND si.item_type = ?';
    $types .= 's';
    $params[] = $filterType;
}

if (!empty($search)) {
    $sql .= ' AND (si.name LIKE ? OR si.description LIKE ?)';
    $types .= 'ss';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= ' ORDER BY si.created_at DESC';
$items = db_all($conn, $sql, $types, $params);

// Stats for Teacher
$totalDeptItems = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE department_id = ? OR created_by = ?', 'ii', [$teacherDeptId, (int)$user['id']]);
$totalDeptFrames = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE item_type = "frame" AND (department_id = ? OR created_by = ?)', 'ii', [$teacherDeptId, (int)$user['id']]);
$totalDeptBadges = (int)db_scalar($conn, 'SELECT COUNT(*) FROM shop_items WHERE item_type = "badge" AND (department_id = ? OR created_by = ?)', 'ii', [$teacherDeptId, (int)$user['id']]);
$totalStudentPurchases = (int)db_scalar($conn, '
    SELECT COUNT(*) FROM user_inventory ui 
    JOIN shop_items si ON ui.item_id = si.id 
    WHERE si.department_id = ? OR si.created_by = ?
', 'ii', [$teacherDeptId, (int)$user['id']]);

$framePresets = get_frame_presets();
$badgePresets = get_badge_presets();

$page_title = 'Department Rewards Studio';
portal_header($page_title, 'teacher');
?>

<!-- Header Banner -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <div class="d-flex align-items-center gap-2 mb-1">
      <h2 class="mb-0 fw-bold"><i class="bi bi-stars text-amber me-2"></i>Department Rewards & Cosmetics</h2>
      <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-1">
        <i class="bi bi-laptop me-1"></i><?= e($deptName) ?>
      </span>
    </div>
    <p class="text-muted mb-0">Design custom animated frames and honor badges tailored for students in <strong><?= e($deptName) ?></strong> (<?= e($collegeName) ?>).</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <button type="button" class="btn btn-outline-info shadow-sm fw-bold d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#aiTeacherCosmeticModal">
      <i class="bi bi-robot fs-5"></i> Generate with AI
    </button>
    <button type="button" class="btn qc-btn shadow-sm" data-bs-toggle="modal" data-bs-target="#createDeptRewardModal">
      <i class="bi bi-plus-circle me-1"></i> Add Manually
    </button>
  </div>
</div>

<!-- Metrics Cards Row -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-warning bg-opacity-10 text-warning mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-collection"></i>
      </div>
      <div>
        <div class="text-muted small">Total Rewards</div>
        <div class="fs-4 fw-bold text-white"><?= $totalDeptItems ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-info bg-opacity-10 text-info mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-circle-square"></i>
      </div>
      <div>
        <div class="text-muted small">Dept Frames</div>
        <div class="fs-4 fw-bold text-info"><?= $totalDeptFrames ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-success bg-opacity-10 text-success mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-award-fill"></i>
      </div>
      <div>
        <div class="text-muted small">Dept Badges</div>
        <div class="fs-4 fw-bold text-success"><?= $totalDeptBadges ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="qc-card p-3 d-flex align-items-center gap-3">
      <div class="qc-icon bg-primary bg-opacity-10 text-primary mb-0" style="width:46px;height:46px;font-size:1.3rem;">
        <i class="bi bi-bag-check-fill"></i>
      </div>
      <div>
        <div class="text-muted small">Student Unlocks</div>
        <div class="fs-4 fw-bold text-primary"><?= $totalStudentPurchases ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Department Banner Info -->
<div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 d-flex align-items-center gap-3 py-3 px-4 rounded-3 mb-4">
  <div class="fs-3 text-info"><i class="bi bi-info-circle-fill"></i></div>
  <div class="small">
    <strong>Department Exclusive Cosmetics:</strong> Any frames or badges you create here are automatically tagged as <strong>Exclusive for <?= e($deptName) ?></strong> students. When your students visit the Coin Shop, your department rewards will be prominently highlighted at the very top of their shop catalog!
  </div>
</div>

<!-- Filter Toolbar -->
<div class="qc-card p-3 mb-4">
  <form method="get" class="row g-2 align-items-center">
    <div class="col-12 col-md-6">
      <div class="input-group">
        <span class="input-group-text bg-surface-2 border-secondary border-opacity-25"><i class="bi bi-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Search department rewards..." value="<?= e($search) ?>">
      </div>
    </div>
    <div class="col-6 col-md-4">
      <select name="type" class="form-select" onchange="this.form.submit()">
        <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>>All Department Rewards</option>
        <option value="frame" <?= $filterType === 'frame' ? 'selected' : '' ?>>Avatar Frames 🖼️</option>
        <option value="badge" <?= $filterType === 'badge' ? 'selected' : '' ?>>Cosmetic Badges 🎖️</option>
        <option value="avatar" <?= $filterType === 'avatar' ? 'selected' : '' ?>>Avatars 👤</option>
      </select>
    </div>
    <div class="col-6 col-md-2 text-end">
      <?php if (!empty($search) || $filterType !== 'all'): ?>
        <a href="<?= e(base_url('teacher/cosmetics.php')) ?>" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Reset</a>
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
    <h4>No Department Rewards Yet</h4>
    <p class="text-muted mb-3">Create your first department frame or badge (e.g., "<?= e($deptName) ?> Matrix Frame", "Code Ninja Badge") for your students to unlock!</p>
    <button type="button" class="btn qc-btn btn-sm" data-bs-toggle="modal" data-bs-target="#createDeptRewardModal">
      <i class="bi bi-plus-circle me-1"></i> Add First Reward
    </button>
  </div>
<?php else: ?>
  <div class="row g-4">
    <?php foreach ($items as $it): 
      $type = $it['item_type'];
      $isActive = ($it['status'] === 'active');
      $rarity = $it['rarity'] ?: 'rare';
    ?>
      <div class="col-md-6 col-lg-4">
        <div class="qc-card qc-card-hover h-100 d-flex flex-column p-4 shadow-sm border-2 <?= $isActive ? 'border-info border-opacity-25' : 'opacity-75' ?>">
          
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge qc-rarity-pill qc-rarity-<?= e($rarity) ?>"><?= ucfirst(e($rarity)) ?></span>
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1 fw-bold">
              <i class="bi bi-coin me-1"></i> <?= (int)$it['cost'] ?> Coins
            </span>
          </div>

          <!-- Preview Area -->
          <div class="text-center my-3 py-3 bg-surface-2 rounded-3 position-relative">
            <?php if ($type === 'avatar'): ?>
              <img src="<?= e(avatar_url($it['item_value'], $it['name'])) ?>" class="rounded-circle border border-2 border-warning shadow-sm" width="76" height="76" alt="<?= e($it['name']) ?>">
            <?php elseif ($type === 'frame'): ?>
              <div class="d-inline-block">
                <?= render_avatar('https://api.dicebear.com/7.x/bottts/svg?seed=DeptPreview', 76, ['frame' => $it['item_value']]) ?>
              </div>
            <?php elseif ($type === 'badge'): ?>
              <div class="py-2">
                <?= render_user_badge(['name' => $it['name'], 'icon' => $it['icon'] ?: 'bi-award', 'item_value' => $it['item_value']], ['size' => 'lg']) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="d-flex align-items-center gap-1 mb-2">
            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
              <i class="bi bi-laptop me-1"></i><?= e($deptName) ?>
            </span>
            <span class="badge bg-surface-2 text-muted border"><?= ucfirst(e($type)) ?></span>
          </div>

          <h5 class="fw-bold mb-1 text-white"><?= e($it['name']) ?></h5>
          <p class="text-muted small flex-grow-1 mb-3" style="font-size:0.8rem; line-height: 1.5;">
            <?= e($it['description']) ?>
          </p>

          <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-25 mt-auto">
            <span class="text-muted small">
              <i class="bi bi-people-fill text-info me-1"></i><?= (int)$it['purchase_count'] ?> Students Owned
            </span>
            
            <div class="d-flex gap-1">
              <!-- Toggle Status -->
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <input type="hidden" name="current_status" value="<?= e($it['status']) ?>">
                <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-success' : 'btn-outline-secondary' ?>" title="<?= $isActive ? 'Active in Shop (Click to Deactivate)' : 'Hidden (Click to Activate)' ?>">
                  <i class="bi <?= $isActive ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                </button>
              </form>

              <!-- Edit Button -->
              <button type="button" class="btn btn-sm btn-outline-info edit-dept-item-btn" 
                data-item='<?= json_encode($it, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>'
                title="Edit Reward">
                <i class="bi bi-pencil"></i>
              </button>

              <!-- Delete Button -->
              <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this department reward?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Reward">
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

<!-- ================= CREATE DEPT REWARD MODAL ================= -->
<div class="modal fade" id="createDeptRewardModal" tabindex="-1" aria-labelledby="createDeptRewardModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border shadow-lg">
      <div class="modal-header border-secondary border-opacity-25">
        <h5 class="modal-title fw-bold" id="createDeptRewardModalLabel">
          <i class="bi bi-stars text-amber me-2"></i>Create Department Reward (<?= e($deptName) ?>)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" id="createDeptItemForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        
        <div class="modal-body">
          <div class="row g-3">
            
            <!-- Type -->
            <div class="col-12">
              <label class="form-label small fw-semibold">Reward Type</label>
              <div class="d-flex gap-2">
                <input type="radio" class="btn-check" name="item_type" id="dept_type_frame" value="frame" checked onchange="toggleDeptControls('create')">
                <label class="btn btn-outline-info flex-fill py-2" for="dept_type_frame"><i class="bi bi-circle-square me-1"></i> Avatar Frame</label>

                <input type="radio" class="btn-check" name="item_type" id="dept_type_badge" value="badge" onchange="toggleDeptControls('create')">
                <label class="btn btn-outline-success flex-fill py-2" for="dept_type_badge"><i class="bi bi-award-fill me-1"></i> Cosmetic Badge</label>

                <input type="radio" class="btn-check" name="item_type" id="dept_type_avatar" value="avatar" onchange="toggleDeptControls('create')">
                <label class="btn btn-outline-warning flex-fill py-2" for="dept_type_avatar"><i class="bi bi-person-circle me-1"></i> Avatar</label>
              </div>
            </div>

            <!-- Name & Cost -->
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Reward Name *</label>
              <input type="text" name="name" class="form-control" placeholder="e.g. <?= e($deptName) ?> Matrix Frame" required>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Student Price (Coins) *</label>
              <div class="input-group">
                <span class="input-group-text bg-warning text-dark fw-bold"><i class="bi bi-coin"></i></span>
                <input type="number" name="cost" class="form-control" value="80" min="0" required>
              </div>
            </div>

            <!-- Description -->
            <div class="col-12">
              <label class="form-label small fw-semibold">Description</label>
              <textarea name="description" rows="2" class="form-control" placeholder="Explain what makes this reward special for your department..."><?= e($deptName) ?> Exclusive Reward!</textarea>
            </div>

            <!-- Rarity Tier -->
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Rarity Tier</label>
              <select name="rarity" class="form-select">
                <option value="common">Common</option>
                <option value="rare" selected>Rare</option>
                <option value="epic">Epic (Animated Glow)</option>
                <option value="legendary">Legendary (Supreme Crest)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Status</label>
              <select name="status" class="form-select">
                <option value="active" selected>Active (Available in Shop)</option>
                <option value="inactive">Inactive (Draft)</option>
              </select>
            </div>

            <!-- Frame Preset Picker -->
            <div class="col-12" id="dept_frame_picker_create">
              <label class="form-label small fw-semibold">Select Frame Preset *</label>
              <div class="row g-2 mb-2">
                <?php foreach ($framePresets as $fKey => $fInfo): ?>
                  <div class="col-6 col-sm-4">
                    <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100" style="background: var(--qc-surface-2);">
                      <input type="radio" name="dept_frame_preset" value="<?= e($fKey) ?>" onchange="selectDeptFrame('create', '<?= e($fKey) ?>', '<?= e($fInfo['rarity']) ?>')">
                      <span class="d-inline-block rounded-circle" style="width:18px;height:18px;background:<?= e($fInfo['preview_color']) ?>;"></span>
                      <span class="small fw-semibold text-truncate"><?= e($fInfo['name']) ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Badge Preset Picker -->
            <div class="col-12 d-none" id="dept_badge_picker_create">
              <label class="form-label small fw-semibold">Select Badge Icon & Color *</label>
              <div class="row g-2 mb-2">
                <?php foreach ($badgePresets as $bPreset): ?>
                  <div class="col-6 col-sm-4">
                    <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100" style="background: var(--qc-surface-2);">
                      <input type="radio" name="dept_badge_preset" value="<?= e($bPreset['color']) ?>" data-icon="<?= e($bPreset['icon']) ?>" data-name="<?= e($bPreset['name']) ?>" onchange="selectDeptBadge('create', this)">
                      <span class="qc-cosmetic-badge badge-<?= e($bPreset['color']) ?>"><i class="bi <?= e($bPreset['icon']) ?>"></i></span>
                      <span class="small fw-semibold text-truncate"><?= e($bPreset['name']) ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Avatar Preset Picker -->
            <div class="col-12 d-none" id="dept_avatar_picker_create">
              <label class="form-label small fw-semibold">Avatar Style *</label>
              <div class="row g-2 mb-2">
                <?php 
                $avatarSeeds = [
                  ['Tech Genius', 'https://api.dicebear.com/7.x/bottts/svg?seed=TechGenius'],
                  ['Cyber Ninja', 'https://api.dicebear.com/7.x/adventurer/svg?seed=CyberNinja'],
                  ['Pixel Scholar', 'https://api.dicebear.com/7.x/pixel-art/svg?seed=PixelScholar'],
                ];
                foreach ($avatarSeeds as $av):
                ?>
                  <div class="col-4">
                    <label class="p-2 border rounded-3 d-flex align-items-center gap-2 cursor-pointer w-100" style="background: var(--qc-surface-2);">
                      <input type="radio" name="dept_avatar_seed" value="<?= e($av[1]) ?>" onchange="selectDeptAvatar('create', '<?= e($av[1]) ?>', '<?= e($av[0]) ?>')">
                      <img src="<?= e($av[1]) ?>" width="24" height="24" class="rounded-circle" alt="">
                      <span class="small fw-semibold text-truncate"><?= e($av[0]) ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Value / Icon inputs -->
            <div class="col-md-8">
              <label class="form-label small fw-semibold">Item Style Class / Value *</label>
              <input type="text" name="item_value" id="dept_item_value_create" class="form-control" placeholder="CSS class or URL" required value="frame-department-tech">
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Icon</label>
              <input type="text" name="icon" id="dept_icon_create" class="form-control" value="bi-laptop">
            </div>

          </div>
        </div>
        <div class="modal-footer border-secondary border-opacity-25">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn shadow-sm"><i class="bi bi-check-circle me-1"></i> Publish for Students</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= EDIT DEPT REWARD MODAL ================= -->
<div class="modal fade" id="editDeptRewardModal" tabindex="-1" aria-labelledby="editDeptRewardModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border shadow-lg">
      <div class="modal-header border-secondary border-opacity-25">
        <h5 class="modal-title fw-bold" id="editDeptRewardModalLabel"><i class="bi bi-pencil-square text-amber me-2"></i>Edit Department Reward</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" id="editDeptItemForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="item_id" id="edit_dept_item_id">
        
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Reward Type</label>
              <select name="item_type" id="edit_dept_item_type" class="form-select">
                <option value="frame">Avatar Frame</option>
                <option value="badge">Cosmetic Badge</option>
                <option value="avatar">Avatar</option>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Name *</label>
              <input type="text" name="name" id="edit_dept_name" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Price (Coins) *</label>
              <input type="number" name="cost" id="edit_dept_cost" class="form-control" min="0" required>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Description</label>
              <textarea name="description" id="edit_dept_description" rows="2" class="form-control"></textarea>
            </div>

            <div class="col-md-6">
              <label class="form-label small fw-semibold">Rarity Tier</label>
              <select name="rarity" id="edit_dept_rarity" class="form-select">
                <option value="common">Common</option>
                <option value="rare">Rare</option>
                <option value="epic">Epic</option>
                <option value="legendary">Legendary</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Status</label>
              <select name="status" id="edit_dept_status" class="form-select">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>

            <div class="col-md-8">
              <label class="form-label small fw-semibold">Item Style / Value *</label>
              <input type="text" name="item_value" id="edit_dept_item_value" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Icon</label>
              <input type="text" name="icon" id="edit_dept_icon" class="form-control">
            </div>

          </div>
        </div>
        <div class="modal-footer border-secondary border-opacity-25">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn qc-btn shadow-sm"><i class="bi bi-save me-1"></i> Update Reward</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ==========================================
     AI DEPARTMENT REWARD GENERATOR MODAL
     ========================================== -->
<div class="modal fade" id="aiTeacherCosmeticModal" tabindex="-1" aria-labelledby="aiTeacherCosmeticModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content qc-card border-2 border-info shadow-lg" style="background: var(--qc-surface);">
      
      <div class="modal-header border-bottom border-secondary border-opacity-25 pb-3">
        <div class="d-flex align-items-center gap-2">
          <div class="qc-icon bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-0" style="width:38px;height:38px;font-size:1.2rem;">
            <i class="bi bi-robot"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold text-white mb-0" id="aiTeacherCosmeticModalLabel">AI Department Reward Studio</h5>
            <small class="text-muted">Create exclusive rewards scoped to <strong><?= e($deptName) ?></strong> students.</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        
        <!-- STEP 1: PROMPT INPUT -->
        <div id="aiTeacherPromptSection">
          <div class="mb-3">
            <label class="form-label fw-semibold text-white">
              <i class="bi bi-chat-left-dots text-info me-1"></i> What would you like to create for your students?
            </label>
            <textarea id="aiTeacherPromptInput" class="form-control" rows="3" placeholder="e.g., A glowing cyber matrix frame tailored for <?= e($deptName) ?> students with cyan pulsating circuits..."></textarea>
          </div>

          <!-- Quick Starter Prompt Chips tailored to this department -->
          <div class="mb-4">
            <label class="form-label small text-muted mb-2"><i class="bi bi-lightbulb text-warning me-1"></i> Department Quick Starters:</label>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-teacher-starter-chip" data-prompt="Pulsating cyber matrix circuit frame exclusive to <?= e($deptName) ?> students" data-type="frame">
                💻 <?= e($deptName) ?> Tech Matrix Frame
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-teacher-starter-chip" data-prompt="Elite code exterminator and algorithm master badge with emerald icon for <?= e($deptName) ?>" data-type="badge">
                🐍 Code Wizard Badge
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-teacher-starter-chip" data-prompt="Gold department scholar crest frame for top ranking students in <?= e($deptName) ?>" data-type="frame">
                👑 Department Scholar Crest Frame
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-teacher-starter-chip" data-prompt="Futuristic neural AI robotics engineer avatar for <?= e($deptName) ?> students" data-type="avatar">
                🤖 AI Engineer Avatar
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill ai-teacher-starter-chip" data-prompt="System Architect honor badge with cyan diamond core for <?= e($deptName) ?>" data-type="badge">
                💎 System Architect Badge
              </button>
            </div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label small fw-semibold text-white">Reward Type Focus</label>
              <select id="aiTeacherItemTypeSelect" class="form-select">
                <option value="auto">✨ AI Auto-Detect (Best Fit)</option>
                <option value="frame">🖼️ Animated Avatar Frame</option>
                <option value="badge">🎖️ Department Honor Badge</option>
                <option value="avatar">👤 Student Avatar</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold text-white">Target Scope</label>
              <input type="text" class="form-control" value="🔒 <?= e($deptName) ?> (Locked to Your Department)" readonly style="background: var(--qc-surface-2); color: #38bdf8;">
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="button" id="btnTeacherGenerateAi" class="btn btn-info text-dark fw-bold px-4 py-2 shadow-sm d-flex align-items-center gap-2">
              <i class="bi bi-stars"></i> <span id="btnTeacherGenerateAiText">Generate with AI</span>
            </button>
          </div>
        </div>

        <!-- STEP 2: LIVE PREVIEW & ACCEPT SECTION (Hidden Initially) -->
        <div id="aiTeacherPreviewSection" class="d-none">
          
          <div class="alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 d-flex align-items-center gap-2 py-2 mb-3">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span class="small fw-semibold text-white">Reward generated for <?= e($deptName) ?>! Review live preview and adjust before publishing.</span>
          </div>

          <div class="row g-4 mb-4 align-items-center">
            <!-- Left Live Visual Preview Graphic -->
            <div class="col-12 col-md-5 text-center">
              <div class="p-4 bg-surface-2 rounded-3 border border-info border-opacity-25 position-relative">
                <span class="badge bg-secondary position-absolute top-0 start-0 m-2 small" id="aiTeacherPreviewRarityBadge">Epic</span>
                <span class="badge bg-info text-dark position-absolute top-0 end-0 m-2 small"><i class="bi bi-laptop me-1"></i><?= e($deptName) ?></span>

                <div id="aiTeacherLiveGraphicContainer" class="my-3 d-flex justify-content-center align-items-center" style="min-height: 110px;">
                  <!-- Rendered dynamically -->
                </div>

                <div class="fw-bold text-white fs-5 mb-1" id="aiTeacherLivePreviewTitle">Reward Name</div>
                <div class="text-muted small mb-2" id="aiTeacherLivePreviewType">Animated Frame</div>
                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-1 fw-bold fs-6">
                  <i class="bi bi-coin me-1"></i> <span id="aiTeacherLivePreviewCost">100</span> Coins
                </span>
              </div>
            </div>

            <!-- Right Editable Adjustment Form -->
            <div class="col-12 col-md-7">
              <div class="row g-2">
                <div class="col-8">
                  <label class="form-label small text-muted mb-1">Item Name</label>
                  <input type="text" id="aiTeacherEditName" class="form-control form-control-sm text-white">
                </div>
                <div class="col-4">
                  <label class="form-label small text-muted mb-1">Cost (Coins)</label>
                  <input type="number" id="aiTeacherEditCost" class="form-control form-control-sm text-white" min="10" max="1000">
                </div>
                <div class="col-6">
                  <label class="form-label small text-muted mb-1">Rarity Tier</label>
                  <select id="aiTeacherEditRarity" class="form-select form-select-sm">
                    <option value="common">Common</option>
                    <option value="rare">Rare</option>
                    <option value="epic">Epic</option>
                    <option value="legendary">Legendary</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label small text-muted mb-1">Bootstrap Icon</label>
                  <input type="text" id="aiTeacherEditIcon" class="form-control form-control-sm text-white">
                </div>
                <div class="col-12">
                  <label class="form-label small text-muted mb-1">Style Value / Preset</label>
                  <input type="text" id="aiTeacherEditItemValue" class="form-control form-control-sm text-white">
                </div>
                <div class="col-12">
                  <label class="form-label small text-muted mb-1">Description</label>
                  <textarea id="aiTeacherEditDescription" class="form-control form-control-sm text-white" rows="2"></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Hidden Item Type Holder -->
          <input type="hidden" id="aiTeacherAcceptedItemType" value="frame">

          <!-- Action Buttons -->
          <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary border-opacity-25">
            <button type="button" id="btnTeacherAiRegenerate" class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-arrow-clockwise me-1"></i> Try Another Prompt
            </button>
            <button type="button" id="btnTeacherAiAcceptAndPublish" class="btn btn-info text-dark px-4 shadow-sm fw-bold">
              <i class="bi bi-cloud-upload-fill me-1"></i> Publish to Department Shop
            </button>
          </div>

        </div>

      </div>

    </div>
  </div>
</div>

<script>
function toggleDeptControls(mode) {
  const isFrame = document.getElementById(`dept_type_frame`).checked;
  const isBadge = document.getElementById(`dept_type_badge`).checked;
  const isAvatar = document.getElementById(`dept_type_avatar`).checked;

  document.getElementById(`dept_frame_picker_${mode}`).classList.toggle('d-none', !isFrame);
  document.getElementById(`dept_badge_picker_${mode}`).classList.toggle('d-none', !isBadge);
  document.getElementById(`dept_avatar_picker_${mode}`).classList.toggle('d-none', !isAvatar);
}

function selectDeptFrame(mode, frameKey, rarity) {
  document.getElementById(`dept_item_value_${mode}`).value = frameKey;
  document.getElementById(`dept_icon_${mode}`).value = 'bi-laptop';
}

function selectDeptBadge(mode, radio) {
  const color = radio.value;
  const icon = radio.getAttribute('data-icon');
  document.getElementById(`dept_item_value_${mode}`).value = color;
  document.getElementById(`dept_icon_${mode}`).value = icon;
}

function selectDeptAvatar(mode, url, name) {
  document.getElementById(`dept_item_value_${mode}`).value = url;
  document.getElementById(`dept_icon_${mode}`).value = 'bi-person-circle';
}

// Edit Dept Handlers
document.querySelectorAll('.edit-dept-item-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    const it = JSON.parse(this.dataset.item);
    document.getElementById('edit_dept_item_id').value = it.id;
    document.getElementById('edit_dept_name').value = it.name;
    document.getElementById('edit_dept_description').value = it.description || '';
    document.getElementById('edit_dept_cost').value = it.cost;
    document.getElementById('edit_dept_item_type').value = it.item_type;
    document.getElementById('edit_dept_item_value').value = it.item_value;
    document.getElementById('edit_dept_icon').value = it.icon || '';
    document.getElementById('edit_dept_rarity').value = it.rarity || 'rare';
    document.getElementById('edit_dept_status').value = it.status;

    const editModal = new bootstrap.Modal(document.getElementById('editDeptRewardModal'));
    editModal.show();
  });
});

// Teacher Quick Starter Prompts
document.querySelectorAll('.ai-teacher-starter-chip').forEach(chip => {
  chip.addEventListener('click', function() {
    document.getElementById('aiTeacherPromptInput').value = this.dataset.prompt;
    document.getElementById('aiTeacherItemTypeSelect').value = this.dataset.type || 'auto';
  });
});

// Teacher AI Generation Trigger
document.getElementById('btnTeacherGenerateAi').addEventListener('click', async function() {
  const prompt = document.getElementById('aiTeacherPromptInput').value.trim();
  if (!prompt) {
    alert('Please enter a prompt describing the department reward.');
    document.getElementById('aiTeacherPromptInput').focus();
    return;
  }

  const btn = this;
  const btnText = document.getElementById('btnTeacherGenerateAiText');
  const origHtml = btnText.innerHTML;

  btn.disabled = true;
  btnText.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Designing Department Reward...';

  try {
    const itemType = document.getElementById('aiTeacherItemTypeSelect').value;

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
        csrf_token: '<?= csrf_token() ?>'
      })
    });

    const data = await res.json();
    if (!data.success) {
      alert(data.message || 'AI generation failed. Please try again.');
      return;
    }

    const item = data.item;
    document.getElementById('aiTeacherLiveGraphicContainer').innerHTML = data.preview_html;
    document.getElementById('aiTeacherLivePreviewTitle').innerText = item.name;
    document.getElementById('aiTeacherLivePreviewType').innerText = item.item_type.toUpperCase();
    document.getElementById('aiTeacherLivePreviewCost').innerText = item.cost;
    document.getElementById('aiTeacherPreviewRarityBadge').innerText = item.rarity.toUpperCase();

    document.getElementById('aiTeacherAcceptedItemType').value = item.item_type;
    document.getElementById('aiTeacherEditName').value = item.name;
    document.getElementById('aiTeacherEditCost').value = item.cost;
    document.getElementById('aiTeacherEditRarity').value = item.rarity;
    document.getElementById('aiTeacherEditIcon').value = item.icon;
    document.getElementById('aiTeacherEditItemValue').value = item.item_value;
    document.getElementById('aiTeacherEditDescription').value = item.description;

    // Show Preview
    document.getElementById('aiTeacherPromptSection').classList.add('d-none');
    document.getElementById('aiTeacherPreviewSection').classList.remove('d-none');

  } catch (err) {
    console.error(err);
    alert('An unexpected error occurred during AI generation. Please check your connection.');
  } finally {
    btn.disabled = false;
    btnText.innerHTML = origHtml;
  }
});

// Teacher Back button
document.getElementById('btnTeacherAiRegenerate').addEventListener('click', function() {
  document.getElementById('aiTeacherPreviewSection').classList.add('d-none');
  document.getElementById('aiTeacherPromptSection').classList.remove('d-none');
});

// Teacher Accept and Publish
document.getElementById('btnTeacherAiAcceptAndPublish').addEventListener('click', async function() {
  const btn = this;
  const origHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Publishing to Department Shop...';

  try {
    const payload = {
      action: 'accept',
      name: document.getElementById('aiTeacherEditName').value.trim(),
      cost: document.getElementById('aiTeacherEditCost').value,
      rarity: document.getElementById('aiTeacherEditRarity').value,
      icon: document.getElementById('aiTeacherEditIcon').value.trim(),
      item_value: document.getElementById('aiTeacherEditItemValue').value.trim(),
      description: document.getElementById('aiTeacherEditDescription').value.trim(),
      item_type: document.getElementById('aiTeacherAcceptedItemType').value,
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
      alert(data.message || 'Failed to publish department reward.');
      btn.disabled = false;
      btn.innerHTML = origHtml;
      return;
    }

    alert(data.message || 'Department reward published successfully!');
    window.location.reload();

  } catch (err) {
    console.error(err);
    alert('Failed to publish reward. Please try again.');
    btn.disabled = false;
    btn.innerHTML = origHtml;
  }
});
</script>

<?php portal_footer(); ?>


