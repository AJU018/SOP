<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

include 'config/db.php';

function jsonResponse($status, $message, $redirect = '', $field = '') {
    echo json_encode([
        'status'   => $status,
        'message'  => $message,
        'redirect' => $redirect,
        'field'    => $field
    ]);
    exit;
}

if (!isset($_POST['action'])) {
    jsonResponse('error', 'Permintaan tidak sah.');
}

$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');

if (empty($user)) jsonResponse('error', 'Sila masukkan No. IC atau username.', '', 'username');
if (empty($pass)) jsonResponse('error', 'Sila masukkan kata laluan.', '', 'password');

/* ========= SEMUA PENGGUNA: satu jadual `users` dengan role ========= */
$stmt = $conn->prepare("SELECT id, username, nama, password, role, status FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $user);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$u || $u['status'] !== 'active' || !password_verify($pass, $u['password'])) {
    jsonResponse('error', 'Login gagal! No. IC atau kata laluan salah.', '', 'password');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $u['id'];
$_SESSION['user']    = $u['username'];
$_SESSION['role']    = $u['role'];
$_SESSION['nama']    = $u['nama'];

if ($u['role'] === 'student') {
    // Jadual `students` sudah digabung ke `users`; outing_logs.student_id merujuk users.id
    $_SESSION['student_id'] = (int) $u['id'];
    $_SESSION['name']       = $u['nama'];
    $_SESSION['nama']       = $u['nama'];
    jsonResponse('success', 'Log masuk berjaya!', 'dashboardpelajar.php');
}

// Staf: guard terus ke scanner, lain-lain ke dashboard
$dest = ($u['role'] === 'guard') ? 'scan.php' : 'index.php';
jsonResponse('success', 'Log masuk berjaya!', $dest);
?>