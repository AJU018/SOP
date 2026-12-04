<?php
// Papar gambar tangkapan kamera — hanya admin / warden / KB
session_start();
include '../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!has_role(['admin', 'warden', 'kb'])) { http_response_code(403); exit; }

$id  = (int) ($_GET['id'] ?? 0);
$col = (($_GET['k'] ?? '') === 'in') ? 'photo_in' : 'photo_out';

$st = $conn->prepare("SELECT $col AS f FROM outing_logs WHERE id = ?");
$st->bind_param("i", $id);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();

$name = basename($row['f'] ?? '');
$path = __DIR__ . '/../uploads/captures/' . $name;
if ($name === '' || !is_file($path)) { http_response_code(404); exit; }

header('Content-Type: image/jpeg');
header('Cache-Control: private, max-age=3600');
readfile($path);
