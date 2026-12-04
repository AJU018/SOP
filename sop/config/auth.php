<?php
// ============================================================
// Kawalan akses ikut role
// Role: admin, warden, kb, guard, student
// ============================================================
const ROLES_STAFF = ['admin', 'warden', 'kb', 'guard'];

function has_role(array $roles): bool {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles, true);
}

function require_role(array $roles, string $login = 'login.php'): void {
    if (!has_role($roles)) {
        header("Location: $login");
        exit();
    }
}

function role_label(string $role): string {
    return [
        'admin'   => 'Pentadbir',
        'warden'  => 'Warden',
        'kb'      => 'KB',
        'guard'   => 'Guard',
        'student' => 'Pelajar',
    ][$role] ?? 'Pengguna';
}
