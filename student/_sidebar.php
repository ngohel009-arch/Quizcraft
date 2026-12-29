<?php
/**
 * QuizCraft - Student Portal Sidebar Navigation
 */
global $conn;
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$currentUser = current_user();
$unread_notifications = notifications_unread_count($conn, (int)($currentUser['id'] ?? 0));
$bookmarked_count = (int) db_scalar($conn, 'SELECT COUNT(*) FROM bookmarked_questions WHERE user_id = ?', 'i', [(int)($currentUser['id'] ?? 0)]);
$student_xp = (int)($currentUser['xp'] ?? 0);
$student_coins = (int)($currentUser['coins'] ?? 0);

$links = [
    'Learning Center' => [
        ['learning/index.php', 'bi-calendar-check', 'My Study Plan'],
        ['student/index.php', 'bi-speedometer2', 'Dashboard'],
        ['quizzes.php', 'bi-ui-checks-grid', 'Explore Quizzes'],
        ['results.php', 'bi-bar-chart-line', 'My Results'],
        ['ai_tutor.php', 'bi-robot', 'AI Tutor', 0, 'AI', 'bg-warning text-dark'],
        ['bookmarked_questions.php', 'bi-bookmark', 'Bookmarks', $bookmarked_count],
    ],
    'Competitive Arena' => [
        ['my_battles.php', 'bi-lightning-charge', '1v1 Battles'],
        ['tournaments.php', 'bi-trophy', 'Tournaments'],
        ['leaderboard.php', 'bi-award', 'Leaderboard'],
    ],
    'Rewards & Progress' => [
        ['gamification.php', 'bi-graph-up', 'Learning Progress'],
        ['mastery.php', 'bi-patch-check', 'Mastery Levels'],
        ['achievements.php', 'bi-star', 'Achievements'],
        ['student/verify_certificate.php', 'bi-patch-check', 'Verify Certificate'],
        ['shop.php', 'bi-shop', 'Coin Shop'],
        ['inventory.php', 'bi-bag-check', 'My Inventory'],
    ],
    'Campus & Profile' => [
        ['announcements.php', 'bi-megaphone', 'Announcements'],
        ['notifications.php', 'bi-bell', 'Notifications', $unread_notifications],
        ['feedback.php', 'bi-chat-left-quote', 'Send Feedback'],
        ['profile.php', 'bi-person-circle', 'My Profile'],
    ]
];
?>
<aside class="qc-sidebar">
  <!-- Student Gamification Card -->
  <div class="p-3 mb-2 rounded-3 text-start qc-sidebar-role-card">
    <div class="d-flex align-items-center gap-2 mb-2">
      <?= render_avatar($currentUser, 36, ['frame' => $currentUser['avatar_frame'] ?? '', 'show_badge' => true]) ?>
      <div class="min-w-0">
        <div class="fw-bold small text-white text-truncate"><?= e($currentUser['name'] ?? 'Student') ?></div>
        <div class="text-muted text-truncate" style="font-size:0.72rem;"><?= e($currentUser['class'] ?: 'Student Portal') ?></div>
      </div>
    </div>
    <!-- Quick XP & Coins Meter -->
    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25" style="font-size:0.75rem;">
      <span class="text-amber fw-semibold"><i class="bi bi-trophy-fill me-1"></i><?= $student_xp ?> XP</span>
      <span class="text-warning fw-semibold"><i class="bi bi-coin me-1"></i><?= $student_coins ?> Coins</span>
    </div>
  </div>

  <div class="qc-sidebar-search">
    <i class="bi bi-search"></i>
    <input type="search" class="form-control form-control-sm qc-sidebar-filter" placeholder="Filter menu..." aria-label="Filter student menu">
  </div>

  <div class="qc-sidebar-nav" data-portal="student">
    <?php
      $anyActiveSection = false;
      $sectionBlocks = [];
      foreach ($links as $section => $items) {
        $hasActive = false;
        $sectionCount = 0;
        foreach ($items as $item) {
          if ($currentPage === basename($item[0])) { $hasActive = true; $anyActiveSection = true; }
          if (isset($item[3]) && basename($item[0]) !== 'bookmarked_questions.php') {
            $sectionCount += (int)$item[3];
          }
        }
        $sectionBlocks[] = ['title' => $section, 'items' => $items, 'active' => $hasActive, 'count' => $sectionCount];
      }
      foreach ($sectionBlocks as $idx => $blk):
        $isOpen = $blk['active'] || (!$anyActiveSection && $idx === 0);
    ?>
      <div class="qc-nav-group <?= $isOpen ? 'is-open' : '' ?>">
        <button type="button" class="qc-nav-toggle" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
          <span class="d-flex align-items-center gap-2">
            <span><?= e($blk['title']) ?></span>
            <?php if ($blk['count'] > 0): ?>
              <span class="badge bg-danger rounded-pill" style="font-size:0.62rem;"><?= (int)$blk['count'] ?></span>
            <?php endif; ?>
          </span>
          <i class="bi bi-chevron-down qc-chevron"></i>
        </button>
        <div class="qc-nav-items">
          <?php foreach ($blk['items'] as $item): 
            $isActive = ($currentPage === basename($item[0]));
          ?>
            <a href="<?= e(base_url($item[0])) ?>" class="<?= $isActive ? 'active' : '' ?>">
              <i class="bi <?= e($item[1]) ?>"></i>
              <span class="flex-grow-1"><?= e($item[2]) ?></span>
              <?php 
                $isBookmarks = (basename($item[0]) === 'bookmarked_questions.php');
                $bmClass = 'qc-sidebar-bookmark-badge badge bg-warning text-dark rounded-pill ms-auto' . ($bookmarked_count > 0 ? '' : ' d-none');
              ?>
              <?php if ($isBookmarks): ?>
                <span class="<?= $bmClass ?>" id="sidebarBookmarkBadge"><?= $bookmarked_count ?></span>
              <?php elseif (isset($item[3]) && (int)$item[3] > 0): ?>
                <span class="badge bg-danger rounded-pill ms-auto"><?= (int)$item[3] ?></span>
              <?php elseif (!empty($item[4])): ?>
                <span class="badge <?= e($item[5] ?? 'bg-primary') ?> ms-auto" style="font-size:0.65rem"><?= e($item[4]) ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="qc-nav-group">
      <button type="button" class="qc-nav-toggle" aria-expanded="false">
        <span>Session</span>
        <i class="bi bi-chevron-down qc-chevron"></i>
      </button>
      <div class="qc-nav-items">
        <a href="<?= e(base_url('logout.php')) ?>" class="text-danger">
          <i class="bi bi-box-arrow-right"></i>
          <span>Log Out</span>
        </a>
      </div>
    </div>
  </div>
</aside>
