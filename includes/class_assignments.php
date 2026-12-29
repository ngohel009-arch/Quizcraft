<?php
/** One accountable class teacher per college, department and class. */
function qc_class_teacher(mysqli $conn, int $collegeId, int $departmentId, string $class): ?array {
    return db_one($conn, 'SELECT ct.*, c.label, u.name AS teacher_name
        FROM class_teachers ct JOIN classes c ON c.id=ct.class_id
        JOIN users u ON u.id=ct.teacher_id
        JOIN departments d ON d.id=ct.department_id AND d.college_id=ct.college_id
        JOIN colleges co ON co.id=ct.college_id
        WHERE ct.college_id=? AND ct.department_id=? AND c.label=? AND c.status="active"
          AND d.status="active" AND co.status="active" AND u.role_id=2
          AND u.account_status="approved" AND u.college_id=ct.college_id AND u.department_id=ct.department_id',
        'iis', [$collegeId,$departmentId,$class]);
}

/** Caller holds the pending-registration row lock. */
function qc_approve_student(mysqli $conn, array $pending, int $reviewerId, string $enrollment): int {
    // Reload the locked request so stale/caller-supplied fields cannot change its audience.
    $pending = db_one($conn, 'SELECT * FROM pending_registrations WHERE id=? AND status="pending" AND role_id=3 FOR UPDATE', 'i', [(int)($pending['id'] ?? 0)]);
    if (!$pending) throw new InvalidArgumentException('Pending student registration not found or already processed.');
    if ($enrollment === '' || mb_strlen($enrollment) > 50) throw new InvalidArgumentException('Enrollment number is required and must be at most 50 characters.');
    if (db_one($conn,'SELECT id FROM users WHERE email=?','s',[$pending['email']])) throw new InvalidArgumentException('An account already uses this email.');
    if (db_one($conn,'SELECT user_id FROM user_profiles WHERE enrollment_number=?','s',[$enrollment])) throw new InvalidArgumentException('Enrollment number is already in use.');
    $mapping=qc_class_teacher($conn,(int)$pending['college_id'],(int)$pending['department_id'],(string)$pending['requested_class']);
    if (!$mapping) throw new InvalidArgumentException('Assign an approved class teacher for this student’s college, department and class first.');
    $reviewer = db_one($conn, 'SELECT id,role_id,account_status FROM users WHERE id=?', 'i', [$reviewerId]);
    if (!$reviewer || $reviewer['account_status'] !== 'approved' || ((int)$reviewer['role_id'] !== 1 && ((int)$reviewer['role_id'] !== 2 || (int)$mapping['teacher_id'] !== $reviewerId))) {
        throw new InvalidArgumentException('Only the assigned class teacher or an administrator may approve this request.');
    }
    $id=db_exec($conn,'INSERT INTO users (name,email,password,role,role_id,class,college_id,department_id,account_status,force_password_change,google_subject,created_at) VALUES (?,?,?,"user",3,?,?,?,"approved",0,?,NOW())',
        'ssssiis',[$pending['name'],$pending['email'],$pending['password'],$pending['requested_class'],(int)$pending['college_id'],(int)$pending['department_id'],$pending['google_subject'] ?: null]);
    if (function_exists('qc_get_current_session') && function_exists('qc_get_all_semesters')) {
        $currSess = qc_get_current_session($conn);
        $normReq = normalize_semester_name((string)$pending['requested_class']);
        if ($currSess && $normReq !== '') {
            foreach (qc_get_all_semesters($conn, (int)$currSess['id']) as $semRow) {
                if (normalize_semester_name((string)$semRow['name']) === $normReq) {
                    qc_enroll_student_semester($conn, $id, (int)$currSess['id'], (int)$semRow['id'], $reviewerId);
                    break;
                }
            }
        }
    }
    db_exec($conn,'INSERT INTO user_profiles (user_id,enrollment_number,mobile_number,dob,bio,avatar,address) VALUES (?,?,?,?,?,?,?)',
        'issssss',[$id,$enrollment,$pending['mobile_number'],$pending['dob'],$pending['bio'],$pending['profile_photo'] ?: 'default.png',$pending['address']]);
    db_exec($conn,'UPDATE pending_registrations SET status="approved", allocated_class=requested_class,reviewed_by=?,reviewed_at=NOW() WHERE id=?', 'ii',[$reviewerId,(int)$pending['id']]);
    audit_log($conn,'USER_APPROVED',$reviewerId,'user',$id,'Approved class registration');
    notify_user($conn,$id,'Account approved','Your account is ready. Log in with the password you chose during registration.',base_url('login.php'),'success');
    return $id;
}
function qc_student_approval_mail(array $pending): void {
    send_mail($pending['email'],'QuizCraft account approved','<p>Hello '.e($pending['name']).',</p><p>Your student account for '.e($pending['requested_class']).' has been approved. Use the password you chose during registration.</p><p><a href="'.e(base_url('login.php')).'">Log in to QuizCraft</a></p>');
}
function qc_pending_registration_count(mysqli $conn,array $user): int {
    return (int)db_scalar($conn,'SELECT COUNT(*) FROM pending_registrations pr JOIN colleges co ON co.id=pr.college_id AND co.status="active" JOIN departments d ON d.id=pr.department_id AND d.college_id=pr.college_id AND d.status="active" JOIN classes c ON c.label=pr.requested_class AND c.status="active" JOIN class_teachers ct ON ct.class_id=c.id AND ct.college_id=pr.college_id AND ct.department_id=pr.department_id WHERE pr.role_id=3 AND pr.status="pending" AND ct.teacher_id=? AND pr.college_id=? AND pr.department_id=?','iii',[(int)$user['id'],(int)$user['college_id'],(int)$user['department_id']]);
}
