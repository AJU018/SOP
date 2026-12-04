<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Akses ditolak.']);
    exit();
}

$student_id = $_SESSION['student_id'];

// Buat folder jika belum ada
$upload_dir = __DIR__ . '/uploads/avatars/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'msg' => 'Tiada fail atau ralat semasa upload.']);
    exit();
}

$file     = $_FILES['avatar'];
$tmp      = $file['tmp_name'];
$size     = $file['size'];
$mime     = mime_content_type($tmp);

$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
if (!in_array($mime, $allowed)) {
    echo json_encode(['ok' => false, 'msg' => 'Format tidak disokong. Guna JPG, PNG, WEBP atau GIF.']);
    exit();
}

if ($size > 5 * 1024 * 1024) {
    echo json_encode(['ok' => false, 'msg' => 'Saiz fail melebihi 5MB.']);
    exit();
}

$ext = match($mime) {
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
    default      => 'jpg'
};

$filename = 'avatar_' . $student_id . '_' . time() . '.' . $ext;
$dest     = $upload_dir . $filename;

// Padam gambar lama
$old = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
$old->bind_param("i", $student_id);
$old->execute();
$old_data = $old->get_result()->fetch_assoc();
$old->close();

if (!empty($old_data['avatar'])) {
    $old_path = $upload_dir . $old_data['avatar'];
    if (file_exists($old_path)) unlink($old_path);
}

if (!move_uploaded_file($tmp, $dest)) {
    echo json_encode(['ok' => false, 'msg' => 'Gagal simpan fail. Semak permission folder uploads/.']);
    exit();
}

// Simpan nama fail ke DB
$upd = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
$upd->bind_param("si", $filename, $student_id);
$upd->execute();
$upd->close();

echo json_encode([
    'ok'  => true,
    'msg' => 'Gambar profil berjaya dikemas kini.',
    'url' => 'uploads/avatars/' . $filename
]);