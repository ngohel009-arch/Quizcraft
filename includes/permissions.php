<?php
/**
 * QuizCraft - Roles: Super Admin (1), Teacher (2), Student (3)
 */

function ensure_roles_and_permissions_schema(mysqli $conn): void
{
    // Schema is provisioned by database/quizcraft_final.sql or the explicit upgrade.
    return;
}

function load_permissions_for_role(mysqli $conn, int $roleId): array
{
    static $cache = [];
    if (isset($cache[$roleId])) {
        return $cache[$roleId];
    }
    $permissions = db_all(
        $conn,
        'SELECT p.name FROM permissions p
         JOIN role_permissions rp ON p.id = rp.permission_id
         WHERE rp.role_id = ?',
        'i',
        [$roleId]
    );
    $cache[$roleId] = array_column($permissions, 'name');
    return $cache[$roleId];
}

function has_permission(string $permissionName): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    // Super Admin has full permission
    if ((int)($user['role_id'] ?? 0) === 1 || ($user['role'] ?? '') === 'admin') {
        return true;
    }
    // Check direct permissions loaded for user
    if (in_array($permissionName, $user['permissions'] ?? [], true)) {
        return true;
    }
    // Teacher portal fallback for all standard faculty operations
    if (has_role('Teacher')) {
        $teacherPermissions = [
            'manage_quizzes',
            'manage_questions',
            'manage_users',
            'view_results',
            'view_reports',
            'view_student_performance',
            'view_student_weak_spots',
            'manage_announcements',
            'create_own_quiz',
            'view_department_results',
            'manage_battles',
            'manage_tournaments',
            'view_dashboard',
            'view_pending_registrations',
            'approve_users',
            'manage_categories',
            'manage_classes',
            'manage_certificates',
            'manage_timetable',
            'manage_academic',
            'manage_college_profile',
            'view_leaderboard',
        ];
        if (in_array($permissionName, $teacherPermissions, true)) {
            return true;
        }
    }
    return false;
}

function has_role(string $roleName): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $name = (string)($user['role_name'] ?? '');
    $rid = (int)($user['role_id'] ?? 0);
    $role = strtolower((string)($user['role'] ?? ''));

    if (strcasecmp($roleName, 'Super Admin') === 0 || strcasecmp($roleName, 'superadmin') === 0 || strcasecmp($roleName, 'Admin') === 0) {
        return $rid === 1 || $role === 'admin' || $role === 'superadmin' || strcasecmp($name, 'Super Admin') === 0 || strcasecmp($name, 'Admin') === 0 || strcasecmp($name, 'superadmin') === 0;
    }
    if (strcasecmp($roleName, 'Teacher') === 0 || strcasecmp($roleName, 'Faculty') === 0 || strcasecmp($roleName, 'teacher') === 0) {
        return $rid === 2 || $role === 'teacher' || strcasecmp($name, 'Teacher') === 0 || strcasecmp($name, 'Faculty') === 0;
    }
    if (strcasecmp($roleName, 'Student') === 0 || strcasecmp($roleName, 'User') === 0) {
        return $rid === 3 || $role === 'student' || $role === 'user' || strcasecmp($name, 'Student') === 0;
    }
    if (strcasecmp($roleName, 'Principal') === 0 || strcasecmp($roleName, 'HOD') === 0) {
        return false; // removed legacy roles
    }
    return strcasecmp($name, $roleName) === 0;
}

function require_permission(string $permissionName): void
{
    require_login();
    if (!has_permission($permissionName)) {
        set_flash('danger', 'You do not have permission to access this page.');
        redirect(role_home_url());
    }
}

function require_role(string $roleName): void
{
    require_login();
    if (!has_role($roleName)) {
        set_flash('danger', 'Access denied.');
        redirect(role_home_url());
    }
}

function get_accessible_college_id(): ?int
{
    $user = current_user();
    if (!$user) {
        return null;
    }
    if ((int)($user['role_id'] ?? 0) === 1) {
        return null; // Super Admin: all
    }
    $cid = (int)($user['college_id'] ?? 0);
    return $cid > 0 ? $cid : null;
}

function can_access_college(?int $collegeId): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ((int)($user['role_id'] ?? 0) === 1) {
        return true;
    }
    if (!$collegeId) {
        return false;
    }
    return (int)($user['college_id'] ?? 0) === (int)$collegeId;
}

function assert_college_access(?int $collegeId): void
{
    if (!can_access_college($collegeId)) {
        http_response_code(403);
        set_flash('danger', 'Access Denied.');
        redirect(role_home_url());
    }
}

function get_college_scope_sql(string $alias = 'u'): array
{
    $scope = ['sql' => '', 'types' => '', 'params' => []];
    $user = current_user();
    if (!$user || (int)($user['role_id'] ?? 0) === 1) {
        return $scope;
    }
    if (!empty($user['college_id'])) {
        $scope['sql'] = " AND {$alias}.college_id = ?";
        $scope['types'] = 'i';
        $scope['params'][] = (int)$user['college_id'];
    }
    return $scope;
}

function get_department_scope_sql(string $alias = 'd'): array
{
    $scope = ['sql' => '', 'types' => '', 'params' => []];
    $user = current_user();
    if (!$user || (int)($user['role_id'] ?? 0) === 1) {
        return $scope;
    }
    // Teachers optionally scoped by department if set
    if (has_role('Teacher') && !empty($user['department_id'])) {
        $scope['sql'] = " AND {$alias}.department_id = ?";
        $scope['types'] = 'i';
        $scope['params'][] = (int)$user['department_id'];
        return $scope;
    }
    if (!empty($user['college_id'])) {
        $scope['sql'] = " AND {$alias}.college_id = ?";
        $scope['types'] = 'i';
        $scope['params'][] = (int)$user['college_id'];
    }
    return $scope;
}

function get_user_scope(): string
{
    $user = current_user();
    if (!$user) {
        return 'SELF';
    }
    $rid = (int)($user['role_id'] ?? 0);
    if ($rid === 1 || ($user['role'] ?? '') === 'admin') {
        return 'GLOBAL';
    }
    if (has_role('Teacher')) {
        return 'OWN';
    }
    return 'SELF';
}

function get_assignable_roles(mysqli $conn): array
{
    $user = current_user();
    if (!$user) {
        return [];
    }
    // Super Admin can assign Teacher and Student (and Super Admin)
    if ((int)($user['role_id'] ?? 0) === 1) {
        return db_all($conn, 'SELECT id, name, description FROM roles WHERE status = "active" ORDER BY id');
    }
    // Teacher cannot assign Super Admin
    if (has_role('Teacher') && has_permission('manage_users')) {
        return db_all($conn, 'SELECT id, name, description FROM roles WHERE status = "active" AND id <> 1 ORDER BY id');
    }
    return [];
}

function can_assign_role(int $roleId): bool
{
    if ($roleId <= 0) {
        return false;
    }
    if ((int)(current_user()['role_id'] ?? 0) === 1) {
        return true;
    }
    if ($roleId === 1) {
        return false;
    }
    return has_permission('manage_users');
}

function role_home_url(): string
{
    $user = current_user();
    if (!$user) {
        return base_url('login.php');
    }
    $rid = (int)($user['role_id'] ?? 0);
    if ($rid === 1 || ($user['role'] ?? '') === 'admin') {
        return base_url('superadmin/index.php');
    }
    if ($rid === 2 || has_role('Teacher')) {
        return base_url('teacher/index.php');
    }
    return base_url('student/index.php');
}

function require_role_portal(string ...$roles): void
{
    require_login();
    $ok = false;
    foreach ($roles as $r) {
        if ($r === 'Super Admin' && is_admin()) {
            $ok = true;
            break;
        }
        if (has_role($r)) {
            $ok = true;
            break;
        }
        // accept Faculty as Teacher
        if ($r === 'Teacher' && has_role('Teacher')) {
            $ok = true;
            break;
        }
    }
    if (!$ok) {
        set_flash('danger', 'Access denied for this portal.');
        redirect(role_home_url());
    }
}
