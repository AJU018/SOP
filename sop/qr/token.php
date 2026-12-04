<?php
// Endpoint: hanya pelajar yang sedang log masuk boleh dapat token QR sendiri
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once __DIR__ . '/../config/qr_token.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    die(json_encode(['status' => 'error']));
}
echo json_encode([
    'status'  => 'ok',
    'token'   => qr_make_token((int) $_SESSION['student_id']),
    'expires' => QR_STEP - (time() % QR_STEP),
]);
