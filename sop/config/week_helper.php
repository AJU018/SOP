<?php
// ============================================================
// Helper: Detect minggu semasa & check pelanggaran masa
// ============================================================

require_once __DIR__ . '/outing_rules.php';

/**
 * Dapatkan jenis minggu untuk tarikh tertentu.
 * Cari rekod outing_weeks yang week_start <= tarikh <= week_end.
 * Return: ['type' => 'BALIK'|'OUTING'|null, 'id' => int|null]
 */
function get_week_type($conn, $date_str) {
    $stmt = $conn->prepare(
        "SELECT id, week_type FROM outing_weeks
         WHERE week_start <= ? AND week_end >= ?
         LIMIT 1"
    );
    $stmt->bind_param('ss', $date_str, $date_str);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) return ['type' => null, 'id' => null];
    return ['type' => $row['week_type'], 'id' => $row['id']];
}

/**
 * Semak sama ada masa masuk melanggar peraturan (LEWAT BALIK sahaja).
 * Keluar awal BUKAN pelanggaran, jadi $action 'OUT' sentiasa return array kosong.
 * Return: array violations (kosong = tiada masalah)
 * Setiap violation: ['type', 'expected', 'actual', 'minutes_late', 'note']
 */
function check_violations($week_type, $action, $date_str, $time_str) {
    $rules = OUTING_RULES[$week_type] ?? null;
    if (!$rules || $action !== 'IN') return [];

    $ts_time  = strtotime($date_str . ' ' . $time_str);
    $deadline = strtotime($date_str . ' ' . $rules['balik_sebelum']);

    if ($week_type === 'BALIK') {
        $dow = (int) date('w', strtotime($date_str)); // 0=Ahad

        // Pelanggaran jika bukan hari Ahad ATAU lewat dari deadline
        if ($dow != $rules['balik_hari'] || $ts_time > $deadline) {
            return [[
                'type'         => 'LATE_IN',
                'expected'     => $rules['balik_sebelum'],
                'actual'       => $time_str,
                'minutes_late' => max(0, (int) (($ts_time - $deadline) / 60)),
                'note'         => 'Lewat balik (Minggu Balik — mesti sebelum 7 malam Ahad)',
            ]];
        }
    }

    if ($week_type === 'OUTING' && $ts_time > $deadline) {
        return [[
            'type'         => 'LATE_IN',
            'expected'     => $rules['balik_sebelum'],
            'actual'       => $time_str,
            'minutes_late' => (int) (($ts_time - $deadline) / 60),
            'note'         => 'Lewat balik (Minggu Outing — mesti sebelum 7 malam)',
        ]];
    }

    return [];
}

/**
 * Rekod pelanggaran terus pada baris outing_logs (satu jadual sahaja).
 * Satu log = satu pelanggaran. Jika keluar awal DAN lewat balik berlaku pada
 * log yang sama, pelanggaran terkini (lewat balik) disimpan dan nota lama kekal
 * dalam late_note. Status tindakan di-reset supaya perlu ditindak semula.
 * Return: bilangan pelanggaran disimpan (0 atau 1).
 */
function save_violations($conn, $student_id, $log_id, $week_type, $violations) {
    if (empty($violations) || !$log_id) return 0;
    $v = $violations[0];
    $stmt = $conn->prepare(
        "UPDATE outing_logs
         SET violation_type = ?, expected_time = ?, actual_time = ?, minutes_late = ?,
             notified = 0, action_taken = NULL, action_by = NULL, action_at = NULL
         WHERE id = ? AND student_id = ?"
    );
    $stmt->bind_param('sssiii', $v['type'], $v['expected'], $v['actual'], $v['minutes_late'], $log_id, $student_id);
    $stmt->execute();
    $stmt->close();
    return 1;
}
