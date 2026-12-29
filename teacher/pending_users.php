<?php
/**
 * QuizCraft - Teacher: Pending User Registrations
 * Allows teachers to approve or reject new student sign-ups.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/class_assignments.php';

require_role('Teacher');
require_permission('manage_users');

$currentUser = current_user();
$teacherId = (int)$currentUser['id'];
$departmentId = (int)$currentUser['department_id'];

// The same assignment boundary protects the queue and every approve/reject action.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action=$_POST['action'] ?? '';
    $pendingId=(int)($_POST['pending_id'] ?? 0);
    try {
        $conn->begin_transaction();
        $pendingUser=db_one($conn,'SELECT pr.* FROM pending_registrations pr WHERE pr.id=? AND pr.status="pending" AND pr.role_id=3 FOR UPDATE','i',[$pendingId]);
        $mapping=$pendingUser ? qc_class_teacher($conn,(int)$pendingUser['college_id'],(int)$pendingUser['department_id'],(string)$pendingUser['requested_class']) : null;
        if (!$pendingUser || !$mapping || (int)$mapping['teacher_id'] !== $teacherId) throw new InvalidArgumentException('Registration not found or you are not its assigned class teacher.');
        if ($action === 'approve') {
            qc_approve_student($conn,$pendingUser,$teacherId,trim($_POST['enrollment_number'] ?? ''));
            $conn->commit();
            qc_student_approval_mail($pendingUser);
            set_flash('success','Student approved. They can use their registration password to log in.');
        } elseif ($action === 'reject') {
            $reason=trim($_POST['rejection_reason'] ?? '') ?: 'Details were incorrect or incomplete.';
            db_exec($conn,'UPDATE pending_registrations SET status="rejected",reviewed_by=?,reviewed_at=NOW(),rejection_reason=? WHERE id=?','isi',[$teacherId,$reason,$pendingId]);
            audit_log($conn,'USER_REJECTED',$teacherId,'pending_registration',$pendingId,'Class teacher rejected registration');
            $conn->commit();
            send_mail($pendingUser['email'],'QuizCraft registration update',student_rejected_email_template($pendingUser['name'],$reason));
            set_flash('info','Registration rejected.');
        } else throw new InvalidArgumentException('Choose approve or reject.');
    } catch (InvalidArgumentException $error) {
        $conn->rollback(); set_flash('danger',$error->getMessage());
    } catch (Throwable $error) {
        $conn->rollback(); throw $error;
    }
    redirect(base_url('teacher/pending_users.php'));
}
$pending=db_all($conn,'SELECT pr.*,col.name AS college_name,d.name AS department_name
    FROM pending_registrations pr JOIN colleges col ON col.id=pr.college_id
    JOIN departments d ON d.id=pr.department_id AND d.college_id=pr.college_id
    JOIN classes c ON c.label=pr.requested_class AND c.status="active"
    JOIN class_teachers ct ON ct.class_id=c.id AND ct.college_id=pr.college_id AND ct.department_id=pr.department_id
    WHERE ct.teacher_id=? AND pr.college_id=? AND pr.department_id=? AND pr.role_id=3 AND pr.status="pending"
      AND col.status="active" AND d.status="active" ORDER BY pr.created_at', 'iii',[$teacherId,(int)$currentUser['college_id'],$departmentId]);

$page_title = 'Pending Registrations';
portal_header($page_title, 'teacher');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h3 class="mb-0">Pending Registrations</h3>
        <p class="text-muted mb-0 small">Review and approve new student accounts for your assigned classes and department.</p>
    </div>
</div>

<?php if (empty($pending)): ?>
    <div class="qc-card text-center py-5">
        <div class="qc-icon mx-auto"><i class="bi bi-person-check"></i></div>
        <h5>No pending registrations</h5>
        <p class="text-muted mb-0">There are no new student sign-ups to review at this time.</p>
    </div>
<?php else: ?>
    <?php foreach ($pending as $p): ?>
    <div class="qc-card mb-3">
        <div class="row g-3">
            <div class="col-md-2 text-center">
                <img src="<?= e(base_url($p['profile_photo'] ?: 'assets/img/default-avatar.png')) ?>" class="rounded-circle" width="80" height="80" alt="Avatar">
            </div>
            <div class="col-md-5">
                <h5 class="mb-1"><?= e($p['name']) ?></h5>
                <p class="mb-1"><i class="bi bi-envelope me-2"></i><?= e($p['email']) ?></p>
                <p class="mb-0"><i class="bi bi-phone me-2"></i><?= e($p['mobile_number']) ?></p>
            </div>
            <div class="col-md-5">
                <p class="mb-1"><i class="bi bi-calendar-event me-2"></i><strong>DOB:</strong> <?= e($p['dob'] ? date('d M Y', strtotime($p['dob'])) : 'N/A') ?></p>
                <p class="mb-1"><i class="bi bi-building me-2"></i><strong>College:</strong> <?= e($p['college_name']) ?></p>
                <p class="mb-1"><i class="bi bi-mortarboard me-2"></i><strong>Class:</strong> <?= e($p['requested_class'] ?? 'N/A') ?></p>
                <p class="mb-0"><i class="bi bi-diagram-3 me-2"></i><strong>Department:</strong> <?= e($p['department_name'] ?? 'N/A') ?></p>
            </div>
            <div class="col-12">
                <p class="mb-1"><i class="bi bi-geo-alt me-2"></i><strong>Address:</strong> <?= e($p['address'] ?: 'N/A') ?></p>
                <?php if ($p['bio']): ?>
                <p class="mb-0 fst-italic text-muted"><i class="bi bi-info-circle me-2"></i><?= e($p['bio']) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <hr class="my-2">
                <div class="d-flex flex-wrap gap-2 justify-content-end">
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= (int)$p['id'] ?>"><i class="bi bi-x-circle me-1"></i> Reject</button>
                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?= (int)$p['id'] ?>"><i class="bi bi-check-circle me-1"></i> Approve</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal<?= (int)$p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" class="modal-content">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="pending_id" value="<?= (int)$p['id'] ?>">
                <div class="modal-header"><h5 class="modal-title">Approve: <?= e($p['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>To approve this registration, please assign a unique Enrollment Number.</p>
                    <div class="mb-3">
                        <label class="form-label">Enrollment Number</label>
                        <input type="text" name="enrollment_number" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve and Create Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal<?= (int)$p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" class="modal-content">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="pending_id" value="<?= (int)$p['id'] ?>">
                <div class="modal-header"><h5 class="modal-title">Reject: <?= e($p['name']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p>You can provide a reason for rejection. This reason will be logged and emailed to the student.</p>
                    <div class="mb-3">
                        <label class="form-label">Reason for Rejection (Optional)</label>
                        <textarea name="rejection_reason" class="form-control" rows="3" placeholder="e.g., Profile photo is not clear."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php portal_footer(); ?>