<?php
/**
 * QuizCraft - High-Impact Academic Platform Landing Page
 * Minor Project Showcase Standard
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in() && empty($_GET['public']) && empty($_GET['preview'])) {
    redirect(role_home_url());
}

// Fetch live statistics for landing showcase
$totalStudents = (int) db_scalar($conn, 'SELECT COUNT(*) FROM users WHERE role_id = 3');
$totalQuizzes  = (int) db_scalar($conn, 'SELECT COUNT(*) FROM quizzes WHERE status = "active"');
$totalCerts    = (int) db_scalar($conn, 'SELECT COUNT(*) FROM certificates');
$totalAttempts = (int) db_scalar($conn, 'SELECT COUNT(*) FROM results');

// Fetch top 3 featured active quizzes
$featuredQuizzes = []; // Assessments appear only inside their authorized classrooms.

$page_title = 'QuizCraft &middot; Next-Gen College Academic Quiz Platform';
include __DIR__ . '/includes/header.php';
?>

<div class="qc-landing-wrap">
  
  <!-- HERO SECTION -->
  <section class="container py-5">
    <div class="row align-items-center g-5 py-4">
      
      <!-- Left Column: Pitch & Action -->
      <div class="col-lg-7">
        <!-- Minor Project Academic Badge -->
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 mb-3 rounded-pill qc-hero-badge">
          <span class="badge bg-warning text-dark fw-bold px-2 py-1"><i class="bi bi-mortarboard-fill me-1"></i>MINOR PROJECT</span>
          <span class="small fw-semibold text-muted">Government Polytechnic, Porbandar</span>
        </div>

        <h1 class="hero-title mb-3" style="font-size: clamp(2rem, 5.5vw, 4.1rem); line-height: 1.15;">
          Assess Faster. <br>
          <span class="text-gradient-amber">Learn Smarter.</span> Compete Live.
        </h1>

        <p class="text-muted lead mb-4 pe-lg-4" style="font-size: 1.15rem; line-height: 1.6;">
          QuizCraft is a state-of-the-art academic quiz management ecosystem featuring 
          <strong class="text-white">AI Study Tutors</strong>, <strong class="text-white">1v1 Quiz Battles</strong>, 
          <strong class="text-white">Knockout Tournaments</strong>, and instant <strong class="text-white">Tamper-Proof Certificates</strong>.
        </p>

        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= e(base_url('register.php')) ?>" class="btn qc-btn btn-lg px-4 shadow-lg">
            <i class="bi bi-rocket-takeoff-fill me-2"></i>Get Started Free
          </a>
          <a href="<?= e(base_url('login.php')) ?>" class="btn qc-btn-ghost btn-lg px-4">
            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
          </a>
          <a href="<?= e(base_url('quizzes.php')) ?>" class="btn btn-outline-secondary btn-lg px-3">
            <i class="bi bi-compass me-1"></i>Explore Quizzes
          </a>
        </div>

        <!-- Trust & Feature Badges -->
        <div class="d-flex flex-wrap gap-4 pt-3 border-top border-secondary border-opacity-25 text-muted small">
          <span class="d-flex align-items-center gap-2"><i class="bi bi-shield-check text-success fs-5"></i> Anti-Cheat Exam Engine</span>
          <span class="d-flex align-items-center gap-2"><i class="bi bi-robot text-amber fs-5"></i> AI Image & Problem Solver</span>
          <span class="d-flex align-items-center gap-2"><i class="bi bi-trophy text-warning fs-5"></i> Real-time Leaderboards</span>
        </div>
      </div>

      <!-- Right Column: Interactive Platform Metric Dashboard Tile -->
      <div class="col-lg-5">
        <div class="qc-card p-4 shadow-lg border-2 position-relative qc-glow-card">
          
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold small text-amber d-flex align-items-center gap-2">
              <span class="spinner-grow spinner-grow-sm text-warning" role="status"></span>
              LIVE PLATFORM METRICS
            </span>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Operational</span>
          </div>

          <div class="row g-3">
            <!-- Metric 1: Students -->
            <div class="col-6">
              <div class="p-3 rounded-3 text-center qc-stat-tile h-100">
                <div class="qc-icon mx-auto mb-2"><i class="bi bi-people-fill text-primary"></i></div>
                <div class="fs-2 fw-bold text-white"><?= number_format($totalStudents) ?></div>
                <div class="text-muted small">Active Students</div>
              </div>
            </div>

            <!-- Metric 2: Quizzes -->
            <div class="col-6">
              <div class="p-3 rounded-3 text-center qc-stat-tile h-100">
                <div class="qc-icon mx-auto mb-2 qc-icon-amber"><i class="bi bi-ui-checks-grid text-amber"></i></div>
                <div class="fs-2 fw-bold text-white"><?= number_format($totalQuizzes) ?></div>
                <div class="text-muted small">Published Quizzes</div>
              </div>
            </div>

            <!-- Metric 3: Certificates -->
            <div class="col-6">
              <div class="p-3 rounded-3 text-center qc-stat-tile h-100">
                <div class="qc-icon mx-auto mb-2"><i class="bi bi-award-fill text-warning"></i></div>
                <div class="fs-2 fw-bold text-white"><?= number_format($totalCerts) ?></div>
                <div class="text-muted small">Certificates Issued</div>
              </div>
            </div>

            <!-- Metric 4: Quiz Attempts -->
            <div class="col-6">
              <div class="p-3 rounded-3 text-center qc-stat-tile h-100">
                <div class="qc-icon mx-auto mb-2 qc-icon-amber"><i class="bi bi-lightning-charge-fill text-danger"></i></div>
                <div class="fs-2 fw-bold text-white"><?= number_format($totalAttempts) ?></div>
                <div class="text-muted small">Quiz Attempts</div>
              </div>
            </div>
          </div>

          <div class="mt-3 pt-3 border-top text-center">
            <small class="text-muted"><i class="bi bi-stars text-amber me-1"></i> Multi-tenancy enabled for colleges & departments</small>
          </div>

        </div>
      </div>

    </div>
  </section>

  <!-- ROLE PILLARS SHOWCASE -->
  <section class="container py-5">
    <div class="text-center mb-5">
      <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-1 rounded-pill mb-2">COMPLETE ECOSYSTEM</span>
      <h2 class="fw-bold mb-2" style="font-size: 2.2rem;">Built for Every Academic Role</h2>
      <p class="text-muted mx-auto" style="max-width: 600px;">Seamlessly connected portals designed to automate testing, inspire competitive study, and elevate institutional outcomes.</p>
    </div>

    <div class="row g-4">
      
      <!-- Card 1: Student -->
      <div class="col-md-4">
        <div class="qc-card qc-card-hover h-100 p-4 d-flex flex-column border-primary border-opacity-25">
          <div class="qc-icon mb-3 bg-primary bg-opacity-10 text-primary"><i class="bi bi-mortarboard-fill"></i></div>
          <h4 class="mb-2">Student Hub</h4>
          <p class="text-muted small mb-3">Gamified learning arena with competitive 1v1 battle matches, knockout tournaments, XP progress, and verifiable certificates.</p>
          <ul class="list-unstyled small text-muted mb-4 flex-grow-1">
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>AI Study Tutor & Image Solver</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Live 1v1 Battles & Tournaments</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Gamified XP, Levels & Coin Shop</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Bookmarked Question Revision</li>
          </ul>
          <a href="<?= e(base_url('register.php')) ?>" class="btn qc-btn-ghost btn-sm w-100">Join as Student</a>
        </div>
      </div>

      <!-- Card 2: Teacher -->
      <div class="col-md-4">
        <div class="qc-card qc-card-hover h-100 p-4 d-flex flex-column border-info border-opacity-25">
          <div class="qc-icon mb-3 bg-info bg-opacity-10 text-info"><i class="bi bi-person-video3"></i></div>
          <h4 class="mb-2">Faculty Studio</h4>
          <p class="text-muted small mb-3">Author quizzes effortlessly, generate AI questions in seconds, and identify student weak spots with automatic visual reporting.</p>
          <ul class="list-unstyled small text-muted mb-4 flex-grow-1">
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>AI Quiz & Question Generator</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Student Weak Spot Analytics</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Class Performance Metrics</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Pending Student Approvals</li>
          </ul>
          <a href="<?= e(base_url('login.php')) ?>" class="btn qc-btn-ghost btn-sm w-100">Teacher Login</a>
        </div>
      </div>

      <!-- Card 3: Super Admin -->
      <div class="col-md-4">
        <div class="qc-card qc-card-hover h-100 p-4 d-flex flex-column border-warning border-opacity-25">
          <div class="qc-icon mb-3 bg-warning bg-opacity-10 text-warning"><i class="bi bi-shield-lock-fill"></i></div>
          <h4 class="mb-2">Admin Governance</h4>
          <p class="text-muted small mb-3">Enterprise multi-college management, department control, role approvals, email server configuration, and tamper-proof security audit logs.</p>
          <ul class="list-unstyled small text-muted mb-4 flex-grow-1">
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Colleges & Departments Hierarchy</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Role-Based Access Control (RBAC)</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>Security Audit & Activity Logs</li>
            <li class="mb-2"><i class="bi bi-check2-circle text-success me-2"></i>System-wide Export & Reporting</li>
          </ul>
          <a href="<?= e(base_url('login.php')) ?>" class="btn qc-btn-ghost btn-sm w-100">Admin Portal</a>
        </div>
      </div>

    </div>
  </section>

  <!-- FEATURED ACTIVE QUIZZES PREVIEW -->
  <?php if ($featuredQuizzes): ?>
    <section class="container py-5">
      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
          <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-1 rounded-pill mb-1">PRACTICE NOW</span>
          <h3 class="fw-bold mb-0">Featured Quizzes</h3>
        </div>
        <a href="<?= e(base_url('quizzes.php')) ?>" class="btn qc-btn-ghost btn-sm">
          View All Quizzes <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

      <div class="row g-4">
        <?php foreach ($featuredQuizzes as $fq): ?>
          <div class="col-md-4">
            <div class="qc-card qc-card-hover p-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25">
                  <?= e($fq['category_name'] ?: 'General') ?>
                </span>
                <span class="small text-muted fw-semibold">
                  <i class="bi bi-question-circle me-1"></i><?= (int)$fq['question_count'] ?> Qs
                </span>
              </div>
              <h5 class="fw-bold mb-2"><?= e($fq['title']) ?></h5>
              <p class="text-muted small mb-4 flex-grow-1"><?= e($fq['description'] ?: 'Challenge your knowledge with instant evaluation and certification.') ?></p>
              <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                <span class="small text-muted"><i class="bi bi-clock me-1"></i><?= (int)$fq['timer_minutes'] ?> mins</span>
                <a href="<?= e(base_url('login.php')) ?>" class="btn qc-btn btn-sm px-3">
                  Take Quiz <i class="bi bi-chevron-right ms-1"></i>
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- VERIFICATION & TRUST BANNER -->
  <section class="container py-5">
    <div class="qc-card p-4 p-md-5 text-center bg-surface-2 position-relative overflow-hidden border-2 border-warning border-opacity-25">
      <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width: 56px; height: 56px; font-size: 1.6rem;">
        <i class="bi bi-patch-check-fill text-amber"></i>
      </div>
      <h2 class="fw-bold mb-2">Instant Certificate Verification</h2>
      <p class="text-muted mx-auto mb-4" style="max-width: 550px;">
        Every certificate issued on QuizCraft is encoded with a unique verification code and QR identifier for employers, colleges, and academic evaluators.
      </p>
      <a href="<?= e(base_url('verify.php')) ?>" class="btn qc-btn btn-lg px-4 shadow">
        <i class="bi bi-search me-2"></i>Verify a Certificate Code
      </a>
    </div>
  </section>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>