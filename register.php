<?php
/**
 * QuizCraft - Unified Registration for Students and Teachers
 * Showcase Grade Academic Registration Flow
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/class_assignments.php';

if (is_logged_in()) {
    redirect(role_home_url());
}

$googleRegistration = $_SESSION['google_registration'] ?? null;
if (!is_array($googleRegistration) || time() - (int)($googleRegistration['verified_at'] ?? 0) > 900 || empty($googleRegistration['subject']) || !filter_var($googleRegistration['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    $googleRegistration = null;
    unset($_SESSION['google_registration']);
}
$is_teacher_reg = !$googleRegistration && (($_POST['role'] ?? $_GET['role'] ?? '') === 'teacher');

$errors = [];
$classAssignments = db_all($conn, 'SELECT c.label,ct.college_id,ct.department_id,u.name AS teacher_name FROM class_teachers ct JOIN classes c ON c.id=ct.class_id JOIN users u ON u.id=ct.teacher_id WHERE c.status="active" AND u.role_id=2 AND u.account_status="approved" AND u.college_id=ct.college_id AND u.department_id=ct.department_id ORDER BY c.sort_order,c.label');
$colleges = db_all($conn, 'SELECT id, name FROM colleges WHERE status = "active" ORDER BY name');
$departments = db_all($conn, 'SELECT id, name, college_id FROM departments WHERE status = "active" ORDER BY name');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $role = $googleRegistration ? 'student' : ($_POST['role'] ?? 'student'); // 'student' or 'teacher'
    $name = clean_input($_POST['name'] ?? '');
    $email = $googleRegistration ? $googleRegistration['email'] : clean_input($_POST['email'] ?? '');
    $googleSubject = $googleRegistration['subject'] ?? null;
    $mobile = clean_input($_POST['mobile_number'] ?? '');
    $dob = clean_input($_POST['dob'] ?? '');
    $password = $_POST['password'] ?? '';
    $address = clean_input($_POST['address'] ?? '');
    $bio = clean_input($_POST['bio'] ?? '');
    $collegeId = (int)($_POST['college_id'] ?? 0);
    $departmentId = (int)($_POST['department_id'] ?? 0);
    $requestedClass = $role === 'student' ? clean_input($_POST['requested_class'] ?? '') : null;
    $classTeacher = null;

    // Basic Validation
    if (empty($role) || !in_array($role, ['student', 'teacher'])) $errors[] = 'Please select your role (Student or Teacher).';
    if (mb_strlen($name) < 3) $errors[] = 'Full name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (!preg_match('/^\d{10}$/', $mobile)) $errors[] = 'Mobile number must be 10 digits.';
    $todayStr = date('Y-m-d');
    if (empty($dob)) {
        $errors[] = 'Please select your Date of Birth.';
    } else {
        $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$dobDate || $dobDate->format('Y-m-d') !== $dob || $dob >= $todayStr) {
            $errors[] = "Please select a valid Date of Birth. Today's date and future dates are not allowed.";
        }
    }
    if (mb_strlen($password) < 6) $errors[] = 'Password must be at least 6 characters long.';
    if ($collegeId === 0) $errors[] = 'Please select your college.';
    if ($departmentId === 0) $errors[] = 'Please select your department.';

    if (!db_one($conn, 'SELECT d.id FROM departments d JOIN colleges c ON c.id=d.college_id WHERE d.id=? AND c.id=? AND d.status="active" AND c.status="active"', 'ii', [$departmentId,$collegeId])) $errors[] = 'Select an active department belonging to your college.';
    if ($role === 'student') {
        $classTeacher=qc_class_teacher($conn,$collegeId,$departmentId,(string)$requestedClass);
        if (!$classTeacher) $errors[] = 'Select your class. If it is not listed, ask the administrator to assign its class teacher first.';
    }

    // Handle profile photo upload
    $profilePhotoPath = null;
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $fileType = finfo_file($fileInfo, $_FILES['profile_photo']['tmp_name']);
        finfo_close($fileInfo);

        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = 'Invalid file type. Please upload a JPG, PNG, or WEBP image.';
        } elseif ($_FILES['profile_photo']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'File size exceeds the 2MB limit.';
        } else {
            $fileName = bin2hex(random_bytes(20)) . '.' . ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$fileType];
            $uploadPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadPath)) {
                $profilePhotoPath = 'uploads/photos/' . $fileName;
            } else {
                $errors[] = 'Failed to upload profile photo.';
            }
        }
    }

    // Check for existing user/registration
    if (empty($errors)) {
        if (db_one($conn, 'SELECT id FROM users WHERE email = ?', 's', [$email])) {
            $errors[] = 'This email address is already registered. Please log in.';
        } else {
            $existingPending = db_one($conn, 'SELECT * FROM pending_registrations WHERE email = ? AND status = "pending"', 's', [$email]);
            $repairVerifiedRequest = $existingPending && $googleRegistration
                && (int)$existingPending['id'] === (int)($googleRegistration['pending_id'] ?? 0)
                && (int)$existingPending['role_id'] === 3
                && (!$existingPending['google_subject'] || hash_equals($existingPending['google_subject'], $googleSubject))
                && (empty($existingPending['college_id']) || empty($existingPending['department_id']) || empty($existingPending['requested_class']));
            if ($existingPending && !$repairVerifiedRequest) $errors[] = 'A registration for this email is already pending approval.';
        }
    }

    if (empty($errors)) {
        $roleId = ($role === 'teacher') ? 2 : 3;
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        db_exec(
            $conn,
            'INSERT INTO pending_registrations (name, email, mobile_number, dob, password, role_id, address, bio, college_id, department_id, profile_photo, requested_class, google_subject, created_at, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), "pending")
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                mobile_number = VALUES(mobile_number),
                dob = VALUES(dob),
                password = VALUES(password),
                role_id = VALUES(role_id),
                address = VALUES(address),
                bio = VALUES(bio),
                college_id = VALUES(college_id),
                department_id = VALUES(department_id),
                profile_photo = VALUES(profile_photo),
                requested_class = VALUES(requested_class),
                google_subject = COALESCE(VALUES(google_subject), google_subject),
                reviewed_by = NULL, reviewed_at = NULL, rejection_reason = NULL,
                status = "pending",
                created_at = NOW()',
            'sssssissiisss',
            [$name, $email, $mobile, $dob, $hashedPassword, $roleId, $address, $bio, $collegeId, $departmentId, $profilePhotoPath, $requestedClass, $googleSubject]
        );
        unset($_SESSION['google_registration']);
        if ($classTeacher) notify_user($conn, (int)$classTeacher['teacher_id'], 'Student registration request', $name . ' has requested enrollment in ' . $requestedClass . '.', base_url('teacher/pending_users.php'));
        set_flash('success', $role === 'student' ? 'Registration submitted to your assigned class teacher. After approval, log in with the password you chose.' : 'Teacher registration submitted for administrator approval.');
        redirect(base_url('login.php'));
    }
}

$page_title = 'Create Academic Account';
include __DIR__ . '/includes/header.php';
?>
<div class="container py-5" style="max-width: 780px;">
  <div class="qc-card p-4 p-sm-5 shadow-lg border-2 border-warning border-opacity-25">
    
    <!-- Top Branding & Title -->
    <div class="text-center mb-4">
      <div class="qc-icon mx-auto qc-icon-amber mb-3" style="width: 52px; height: 52px; font-size: 1.4rem;">
        <i class="bi bi-person-plus-fill text-amber"></i>
      </div>
      <h3 class="fw-bold mb-1">Create an Account</h3>
      <p class="text-muted small mb-0">Join QuizCraft as a Student or Faculty member.</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger py-2 small">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" id="registrationForm" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <?php if ($googleRegistration): ?><div class="alert alert-info small">Google email verified. Complete your student enrollment details below.</div><?php endif; ?>
      <!-- Role Selector Segmented Controls -->
      <div class="mb-4">
        <label class="form-label small fw-semibold">I am registering as a...</label>
        <div class="row g-2">
          <div class="col-6">
            <input type="radio" class="btn-check" name="role" id="roleStudent" value="student" <?= !$is_teacher_reg ? 'checked' : '' ?> required>
            <label class="btn btn-outline-warning w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="roleStudent">
              <i class="bi bi-mortarboard-fill"></i> <span>Student</span>
            </label>
          </div>
          <div class="col-6">
            <input type="radio" class="btn-check" name="role" id="roleTeacher" value="teacher" <?= $is_teacher_reg ? 'checked' : '' ?> <?= $googleRegistration ? 'disabled' : '' ?> required>
            <label class="btn btn-outline-info w-100 py-2 d-flex align-items-center justify-content-center gap-2" for="roleTeacher">
              <i class="bi bi-person-video3"></i> <span>Teacher / Faculty</span>
            </label>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Full Name</label>
          <div class="input-group">
            <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-person"></i></span>
            <input type="text" name="name" class="form-control border-start-0 ps-0" value="<?= e($_POST['name'] ?? $googleRegistration['name'] ?? '') ?>" placeholder="John Doe" required>
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Email Address</label>
          <div class="input-group">
            <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control border-start-0 ps-0" value="<?= e($googleRegistration['email'] ?? $_POST['email'] ?? '') ?>" <?= $googleRegistration ? 'readonly' : '' ?> placeholder="john@college.edu" required>
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Mobile Number</label>
          <div class="input-group">
            <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-phone"></i></span>
            <input type="tel" name="mobile_number" class="form-control border-start-0 ps-0" value="<?= e($_POST['mobile_number'] ?? '') ?>" required placeholder="10 digit mobile">
          </div>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Date of Birth</label>
          <div class="input-group">
            <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-calendar"></i></span>
            <input type="date" name="dob" id="dob" class="form-control border-start-0 ps-0" max="<?= date('Y-m-d', strtotime('-1 day')) ?>" value="<?= e($_POST['dob'] ?? '') ?>" required>
          </div>
        </div>
        
        <div class="col-md-6">
          <label class="form-label small fw-semibold">College / Institution</label>
          <select name="college_id" id="college_id" class="form-select" required>
            <option value="">-- Select College --</option>
            <?php foreach ($colleges as $college): ?>
              <option value="<?= (int)$college['id'] ?>" <?= ((int)($_POST['college_id'] ?? 0)) === (int)$college['id'] ? 'selected' : '' ?>><?= e($college['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Academic Department</label>
          <select name="department_id" id="department_id" class="form-select" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $department): ?>
              <option value="<?= (int)$department['id'] ?>" data-college-id="<?= (int)$department['college_id'] ?>" class="d-none" <?= ((int)($_POST['department_id'] ?? 0)) === (int)$department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12" id="studentClassGroup">
          <label class="form-label small fw-semibold" for="requested_class">Your class / semester</label>
          <select name="requested_class" id="requested_class" class="form-select"><option value="">-- Select Class --</option></select>
          <small class="text-muted">Your request goes only to the assigned teacher for this class and department. If your class is missing, contact your administrator.</small>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text bg-surface-2 border-end-0 text-muted"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="regPassword" class="form-control border-start-0 border-end-0 ps-0" required placeholder="Minimum 6 characters">
            <button type="button" class="input-group-text bg-surface-2 text-muted border-start-0" onclick="toggleRegPassword()">
              <i class="bi bi-eye" id="regEyeIcon"></i>
            </button>
          </div>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Profile Photo (Optional)</label>
          <input type="file" name="profile_photo" class="form-control" accept="image/jpeg, image/png, image/webp">
          <small class="form-text text-muted">Max file size: 2MB. Square 1:1 image recommended.</small>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Address (Optional)</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Residential city / area"><?= e($_POST['address'] ?? '') ?></textarea>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Short Bio (Optional)</label>
          <textarea name="bio" class="form-control" rows="2" placeholder="Tell us about your learning or teaching interests"><?= e($_POST['bio'] ?? '') ?></textarea>
        </div>
      </div>

      <button type="submit" class="btn qc-btn w-100 py-2 mt-4 shadow">
        <i class="bi bi-person-check-fill me-1"></i> Submit Registration for Review
      </button>

      <div class="text-center mt-4 pt-3 border-top text-muted small">
        Already have an account? <a href="<?= e(base_url('login.php')) ?>" class="text-amber fw-semibold text-decoration-none">Log In</a>
      </div>
    </form>

  </div>
</div>

<script>
function toggleRegPassword() {
  const pwd = document.getElementById('regPassword');
  const icon = document.getElementById('regEyeIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    pwd.type = 'password';
    icon.className = 'bi bi-eye';
  }
}

document.addEventListener('DOMContentLoaded', function() {
  const dobInput = document.getElementById('dob');
  const registrationForm = document.getElementById('registrationForm');

  function getYesterdayIso() {
    const today = new Date();
    const yesterday = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 1);
    const yyyy = yesterday.getFullYear();
    const mm = String(yesterday.getMonth() + 1).padStart(2, '0');
    const dd = String(yesterday.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  function getTodayIso() {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  function updateDobLimits() {
    if (!dobInput) return '';
    const maxDate = getYesterdayIso();
    dobInput.setAttribute('max', maxDate);
    dobInput.max = maxDate;
    return maxDate;
  }

  function validateDob() {
    if (!dobInput) return true;
    const maxDate = updateDobLimits();
    const val = (dobInput.value || '').trim();
    if (!val) {
      dobInput.setCustomValidity('');
      return true;
    }

    const todayStr = getTodayIso();
    if (val >= todayStr || val > maxDate) {
      dobInput.setCustomValidity("Please select a valid Date of Birth. Today's date and future dates are not allowed.");
      return false;
    } else {
      dobInput.setCustomValidity('');
      return true;
    }
  }

  if (dobInput) {
    updateDobLimits();
    dobInput.addEventListener('input', validateDob);
    dobInput.addEventListener('change', validateDob);
  }

  if (registrationForm && dobInput) {
    registrationForm.addEventListener('submit', function(event) {
      if (!validateDob()) {
        event.preventDefault();
        event.stopPropagation();
        dobInput.reportValidity();
      }
    });
  }

  const collegeSelect = document.getElementById('college_id');
  const departmentSelect = document.getElementById('department_id');
  const departmentOptions = Array.from(departmentSelect.options);
  const assignedClasses = <?= json_encode($classAssignments, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const classSelect = document.getElementById('requested_class');
  let selectedClass = <?= json_encode($_POST['requested_class'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  function filterClasses() {
    const isStudent = document.getElementById('roleStudent').checked;
    document.getElementById('studentClassGroup').hidden = !isStudent;
    classSelect.required = isStudent; classSelect.disabled = !isStudent;
    const previous=classSelect.value || selectedClass;
    classSelect.replaceChildren(new Option('-- Select Class --',''));
    assignedClasses.filter(c=>String(c.college_id)===collegeSelect.value && String(c.department_id)===departmentSelect.value).forEach(c=>classSelect.add(new Option(c.label+' — '+c.teacher_name,c.label)));
    classSelect.value=Array.from(classSelect.options).some(o=>o.value===previous)?previous:'';
    selectedClass='';
  }
  departmentSelect.addEventListener('change',filterClasses);
  document.querySelectorAll('input[name="role"]').forEach(r=>r.addEventListener('change',filterClasses));

  function filterDepartments() {
    const selectedCollegeId = collegeSelect.value;
    let currentDepartmentValue = departmentSelect.value;
    
    departmentSelect.innerHTML = '';
    departmentSelect.add(new Option('-- Select Department --', ''));

    departmentOptions.forEach(option => {
      const clonedOption = option.cloneNode(true);
      if (clonedOption.value !== '' && clonedOption.dataset.collegeId === selectedCollegeId) {
        clonedOption.classList.remove('d-none');
        departmentSelect.add(clonedOption);
      }
    });

    if (departmentSelect.querySelector('option[value="' + currentDepartmentValue + '"]')) {
      departmentSelect.value = currentDepartmentValue;
    } else {
      departmentSelect.value = '';
    }
  }

  collegeSelect.addEventListener('change', function(){filterDepartments();filterClasses();});
  filterDepartments();
  filterClasses();

  // Secret shortcut keys: Alt+T for Teacher, Alt+S for Student
  document.addEventListener('keydown', function(event) {
    if (event.altKey && (event.key === 't' || event.key === 'T')) {
      event.preventDefault();
      const roleTeacher = document.getElementById('roleTeacher');
      if (roleTeacher) roleTeacher.click();
    } else if (event.altKey && (event.key === 's' || event.key === 'S')) {
      event.preventDefault();
      const roleStudent = document.getElementById('roleStudent');
      if (roleStudent) roleStudent.click();
    }
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>