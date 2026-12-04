<?php
// ============================================================
// QR dinamik: token bertukar setiap QR_STEP saat & ditandatangani HMAC
// Format token:  <student_id>.<time_step>.<signature>
// ============================================================
require_once __DIR__ . '/qr_secret.php';

const QR_STEP   = 30;  // saat — token baharu setiap 30 saat
const QR_WINDOW = 1;   // terima 1 langkah lepas (toleransi jam/rangkaian) => sah ~30-60 saat

function qr_sign($student_id, $step) {
    return substr(hash_hmac('sha256', $student_id . '|' . $step, QR_SECRET), 0, 24);
}

function qr_make_token($student_id) {
    $step = intdiv(time(), QR_STEP);
    return $student_id . '.' . $step . '.' . qr_sign($student_id, $step);
}

/**
 * Return ['ok'=>bool, 'student_id'=>int, 'step'=>int, 'error'=>string]
 */
function qr_verify_token($token) {
    $parts = explode('.', (string) $token);
    if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1])) {
        return ['ok' => false, 'error' => 'QR tidak sah (format salah)'];
    }
    [$sid, $step, $sig] = $parts;
    $sid = (int) $sid; $step = (int) $step;

    if (!hash_equals(qr_sign($sid, $step), $sig)) {
        return ['ok' => false, 'error' => 'QR palsu / tidak sah'];
    }
    $now = intdiv(time(), QR_STEP);
    if ($step > $now + 1 || $step < $now - QR_WINDOW) {
        return ['ok' => false, 'error' => 'QR tamat tempoh — minta pelajar refresh QR'];
    }
    return ['ok' => true, 'student_id' => $sid, 'step' => $step];
}
