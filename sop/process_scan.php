<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
header('Content-Type: application/json');
include 'config/db.php';
include 'config/week_helper.php';

// Hanya admin/pengawal yang login boleh scan
require_once __DIR__ . '/config/auth.php';
if (!has_role(['guard', 'warden', 'admin'])) {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Tidak dibenarkan']));
}
require_once 'config/qr_token.php';

function log_attempt($conn, $sid, $reason) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $by = $_SESSION['user_id'] ?? null;
    $st = $conn->prepare("INSERT INTO scan_attempts (student_id, reason, ip, scanned_by) VALUES (?, ?, ?, ?)");
    $st->bind_param("issi", $sid, $reason, $ip, $by);
    $st->execute();
    $st->close();
}


// ── Simpan gambar tangkapan kamera (JPEG sahaja, had 400KB) ──
function save_capture($dataUrl, $studentId, $kind) {
    $prefix = 'data:image/jpeg;base64,';
    if (strpos($dataUrl, $prefix) !== 0) return null;
    $bin = base64_decode(substr($dataUrl, strlen($prefix)), true);
    if ($bin === false || strlen($bin) > 400 * 1024) return null;
    if (substr($bin, 0, 3) !== "\xFF\xD8\xFF") return null;
    $info = @getimagesizefromstring($bin);
    if (!$info || $info[2] !== IMAGETYPE_JPEG) return null;

    $dir = __DIR__ . '/uploads/captures';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        // Halang akses terus melalui URL — gambar dibuka melalui logs/photo.php (perlu login)
        file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }
    $name = date('Ymd_His') . "_{$studentId}_{$kind}_" . bin2hex(random_bytes(3)) . '.jpg';
    file_put_contents($dir . '/' . $name, $bin);
    return $name;
}

function attach_photo($conn, $log_id, $kind, $student_id) {
    if (!$log_id) return;
    $name = save_capture($_POST['photo'] ?? '', $student_id, $kind);
    if (!$name) return;
    $col = ($kind === 'in') ? 'photo_in' : 'photo_out';   // senarai tetap, bukan input pengguna
    $st = $conn->prepare("UPDATE outing_logs SET $col = ? WHERE id = ?");
    $st->bind_param("si", $name, $log_id);
    $st->execute();
    $st->close();
}

$token = trim($_POST['token'] ?? '');
$v = qr_verify_token($token);
if (!$v['ok']) {
    $sid_guess = (int) explode('.', $token)[0];
    log_attempt($conn, $sid_guess ?: null, $v['error']);
    http_response_code(400);
    die(json_encode(['status' => 'error', 'message' => '⛔ ' . $v['error']]));
}

$id = $v['student_id'];

// Elak replay: setiap time-step hanya boleh digunakan sekali bagi seorang pelajar
$rp = $conn->prepare("UPDATE users SET last_qr_step = ? WHERE id = ? AND role = 'student' AND last_qr_step < ?");
$rp->bind_param("iii", $v['step'], $id, $v['step']);
$rp->execute();
if ($rp->affected_rows === 0) {
    $rp->close();
    log_attempt($conn, $id, 'QR digunakan semula (replay)');
    http_response_code(409);
    die(json_encode(['status' => 'error', 'message' => '⛔ QR ini sudah digunakan. Minta pelajar tunggu QR baharu.']));
}
$rp->close();

$date = date("Y-m-d");
$time = date("H:i:s");
$staff_id = $_SESSION['user_id'] ?? null; // guard/warden yang mengimbas

// Semak pelajar wujud
$stmt = $conn->prepare("SELECT id, nama AS name, jantina, no_bilik, avatar FROM users WHERE id = ? AND role = 'student'");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    die(json_encode(['status' => 'error', 'message' => 'Pelajar tidak wujud']));
}

$student_id   = $row['id'];
$studentName  = $row['name'];
$jantina      = $row['jantina'] ?? 'L';
$no_bilik     = $row['no_bilik'] ?? '';
$avatar       = !empty($row['avatar']) ? 'uploads/avatars/' . $row['avatar'] : '';

// Detect jenis minggu
$week_info = get_week_type($conn, $date);
$week_type = $week_info['type'] ?? 'BIASA';

// Semak pelajar sedang keluar (ada log hari ini yang belum masuk)
$check = $conn->prepare("SELECT id FROM outing_logs WHERE student_id = ? AND date = ? AND time_in IS NULL LIMIT 1");
$check->bind_param("is", $student_id, $date);
$check->execute();
$check->store_result();
$is_out = $check->num_rows > 0;
$check->close();

$violations    = [];
$violation_msg = '';
$is_late       = 0;
$late_note     = null;

if ($is_out) {
    // ── MASUK ──────────────────────────────────────────────
    if ($week_type !== 'BIASA') {
        $violations = check_violations($week_type, 'IN', $date, $time);
    }

    if (!empty($violations)) {
        $is_late       = 1;
        $late_note     = $violations[0]['note'];
        $violation_msg = ' ⚠ ' . $violations[0]['note'];
    }

    // Update log — tandakan masuk
    $upd = $conn->prepare(
        "UPDATE outing_logs
         SET time_in = ?, status = 'IN', week_type = ?, is_late = GREATEST(is_late, ?), late_note = NULLIF(CONCAT_WS('; ', late_note, ?), ''), scanned_in_by = ?
         WHERE student_id = ? AND date = ? AND time_in IS NULL"
    );
    $upd->bind_param("ssisiis", $time, $week_type, $is_late, $late_note, $staff_id, $student_id, $date);
    $upd->execute();
    $upd->close();

    // Dapatkan log_id yang baru diupdate
    $lid_q = $conn->prepare(
        "SELECT id FROM outing_logs
         WHERE student_id = ? AND date = ? AND status = 'IN'
         ORDER BY id DESC LIMIT 1"
    );
    $lid_q->bind_param("is", $student_id, $date);
    $lid_q->execute();
    $lid_row = $lid_q->get_result()->fetch_assoc();
    $lid_q->close();
    $log_id = $lid_row['id'] ?? 0;
    attach_photo($conn, $log_id, 'in', $student_id);

    // Simpan violations ke DB
    if (!empty($violations) && $log_id) {
        save_violations($conn, $student_id, $log_id, $week_type, $violations);
    }

    $status_label = empty($violations) ? '✓ Pelajar Masuk' : '⚠ Lewat Balik';
    echo json_encode([
        'status'     => $is_late ? 'late' : 'in',
        'message'    => $status_label . ' — ' . substr($time, 0, 5) . $violation_msg,
        'name'       => $studentName,
        'avatar'     => $avatar,
        'jantina'    => $jantina,
        'no_bilik'   => $no_bilik,
        'week_type'  => $week_type,
        'is_late'    => (bool) $is_late,
        'violations' => $violations,
    ]);

} else {
    // ── KELUAR ── (keluar awal bukan pelanggaran, jadi tiada semakan masa di sini)

    if (!empty($violations)) {
        $is_late       = 1;
        $late_note     = $violations[0]['note'];
        $violation_msg = ' ⚠ ' . $violations[0]['note'];
    }

    $ins = $conn->prepare(
        "INSERT INTO outing_logs (student_id, date, time_out, status, week_type, is_late, late_note, scanned_out_by)
         VALUES (?, ?, ?, 'OUT', ?, ?, ?, ?)"
    );
    $ins->bind_param("isssisi", $student_id, $date, $time, $week_type, $is_late, $late_note, $staff_id);
    $ins->execute();
    $log_id = $conn->insert_id;
    $ins->close();
    attach_photo($conn, $log_id, 'out', $student_id);

    // Simpan violations ke DB
    if (!empty($violations) && $log_id) {
        save_violations($conn, $student_id, $log_id, $week_type, $violations);
    }

    $status_label = empty($violations) ? '↑ Pelajar Keluar' : '⚠ Keluar Tidak Dibenarkan';
    echo json_encode([
        'status'     => $is_late ? 'violation' : 'out',
        'message'    => $status_label . ' — ' . substr($time, 0, 5) . $violation_msg,
        'name'       => $studentName,
        'avatar'     => $avatar,
        'jantina'    => $jantina,
        'no_bilik'   => $no_bilik,
        'week_type'  => $week_type,
        'is_late'    => (bool) $is_late,
        'violations' => $violations,
    ]);
}