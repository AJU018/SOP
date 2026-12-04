<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
include 'config/db.php';

require_once __DIR__ . '/config/auth.php';
if (!has_role(['admin','warden'])) {
    header("Location: login.php"); exit();
}

$success = $error = '';

// ── POST: Tambah / Edit minggu ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $week_start = $_POST['week_start'] ?? '';
    $week_end   = $_POST['week_end'] ?? '';
    $week_type  = $_POST['week_type'] ?? '';
    $note       = trim($_POST['note'] ?? '');

    if ($action === 'add' && $week_start && in_array($week_type, ['BALIK','OUTING'])) {
        if (!$week_end || $week_end < $week_start) {
            $error = 'Tarikh akhir tidak sah atau lebih awal daripada tarikh mula.';
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO outing_weeks (week_start, week_end, week_type, note, created_by)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE week_end = VALUES(week_end), week_type = VALUES(week_type), note = VALUES(note)"
            );
            $aid = $_SESSION['id'] ?? null;
            $stmt->bind_param('ssssi', $week_start, $week_end, $week_type, $note, $aid);
            $stmt->execute();
            $stmt->close();
            $success = 'Minggu berjaya disimpan.';
        }
    }

    if ($action === 'delete') {
        $del_id = (int)($_POST['del_id'] ?? 0);
        $stmt   = $conn->prepare("DELETE FROM outing_weeks WHERE id = ?");
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $stmt->close();
        $success = 'Rekod minggu dipadam.';
    }

    if ($action === 'action') {
        $viol_id     = (int)($_POST['viol_id'] ?? 0);
        $action_note = trim($_POST['action_note'] ?? '');
        if ($viol_id && $action_note) {
            $by   = $_SESSION['user_id'] ?? null;
            $stmt = $conn->prepare("UPDATE outing_logs SET action_taken = ?, notified = 1, action_by = ?, action_at = NOW()
                                    WHERE id = ? AND violation_type = 'LATE_IN'");
            $stmt->bind_param('sii', $action_note, $by, $viol_id);
            $stmt->execute();
            $stmt->close();
            $success = 'Tindakan berjaya direkodkan.';
        }
    }
}

// ── GET data ────────────────────────────────────────────────
$weeks = mysqli_query($conn,
    "SELECT * FROM outing_weeks ORDER BY week_start DESC LIMIT 20"
);

$violations = mysqli_query($conn,
    "SELECT v.*, s.nama AS student_name, s.username AS matric_no
     FROM outing_logs v
     JOIN users s ON s.id = v.student_id
     WHERE v.violation_type = 'LATE_IN'
     ORDER BY v.date DESC, v.id DESC
     LIMIT 50"
);

$viol_count = mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM outing_logs WHERE violation_type = 'LATE_IN' AND notified = 0"
);
$pending = mysqli_fetch_assoc($viol_count)['c'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Minggu & Tindakan — SOP</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .week-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 99px;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .wt-balik {
        background: #fef3c7;
        color: #92400e;
    }

    .wt-outing {
        background: var(--emerald-light);
        color: var(--emerald-dark);
    }

    .viol-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 99px;
        font-size: .7rem;
        font-weight: 600;
    }

    .vb-late {
        background: #fee2e2;
        color: #991b1b;
    }

    .vb-early {
        background: #fef3c7;
        color: #78350f;
    }

    .pending-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--red);
        margin-left: 6px;
        vertical-align: middle;
    }

    .rule-box {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--r-lg);
        padding: 18px;
        margin-bottom: 20px;
    }

    .rule-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid var(--border);
        font-size: .8125rem;
    }

    .rule-row:last-child {
        border-bottom: none;
    }

    .rule-label {
        color: var(--muted);
    }

    .rule-val {
        font-weight: 600;
        color: var(--ink);
        font-family: var(--mono);
    }

    .date-range-wrap {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        gap: 8px;
    }

    .date-range-sep {
        color: var(--muted);
        font-size: .75rem;
        font-weight: 600;
        text-align: center;
        padding-top: 22px;
    }
    </style>
</head>

<body>
    <div class="shell">
        <?php include 'layout/sidebar.php'; ?>
        <div class="main">

            <div class="topbar">
                <div class="topbar-left">
                    <div>
                        <div class="page-title">Pengurusan Minggu & Tindakan</div>
                        <div class="page-sub">Set jenis minggu dan semak pelanggaran masa</div>
                    </div>
                </div>
                <div class="topbar-right">
                    <?php if ($pending > 0): ?>
                    <span class="badge badge-out"><i class="ti ti-alert-triangle"></i> <?= $pending ?> Belum
                        Ditindak</span>
                    <?php endif; ?>
                    <span class="t-xs muted mono"><?= date('d M Y, H:i') ?></span>
                </div>
            </div>

            <div class="content">

                <?php if ($success): ?>
                <div class="alert alert-ok fade-up"><i class="ti ti-circle-check"></i><?= htmlspecialchars($success) ?>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-err fade-up"><i class="ti ti-alert-circle"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <div class="grid-2 fade-up">

                    <!-- Set Minggu -->
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <div class="card-title"><i class="ti ti-calendar-week" style="margin-right:6px;"></i>Set
                                    Jenis Minggu</div>
                                <div class="card-sub">Tetapkan julat tarikh mula dan akhir minggu</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="add">

                                <div class="form-group">
                                    <label class="form-label">Julat Tarikh Minggu</label>
                                    <div class="date-range-wrap">
                                        <div>
                                            <div class="t-xs muted" style="margin-bottom:4px;">Tarikh Mula</div>
                                            <input type="date" name="week_start" id="week_start" class="form-input"
                                                required value="<?= date('Y-m-d') ?>" onchange="autoSetEnd(this.value)">
                                        </div>
                                        <div class="date-range-sep">→</div>
                                        <div>
                                            <div class="t-xs muted" style="margin-bottom:4px;">Tarikh Akhir</div>
                                            <input type="date" name="week_end" id="week_end" class="form-input" required
                                                value="<?= date('Y-m-d', strtotime('+4 days')) ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Jenis Minggu</label>
                                    <select name="week_type" class="form-input" required>
                                        <option value="">— Pilih —</option>
                                        <option value="BALIK">🏠 Minggu Balik</option>
                                        <option value="OUTING">🚶 Minggu Outing</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Nota (pilihan)</label>
                                    <input type="text" name="note" class="form-input"
                                        placeholder="cth: Cuti pertengahan tahun">
                                </div>

                                <button type="submit" class="btn btn-emerald btn-block">
                                    <i class="ti ti-device-floppy"></i> Simpan Minggu
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Peraturan semasa -->
                    <div>
                        <div class="rule-box">
                            <div class="section-title" style="margin-bottom:12px;"><i class="ti ti-home-2"
                                    style="margin-right:6px; color:var(--emerald);"></i>Minggu Balik</div>
                            <div class="rule-row"><span class="rule-label">Hari keluar</span><span
                                    class="rule-val">Jumaat</span></div>
                            <div class="rule-row"><span class="rule-label">Waktu keluar</span><span
                                    class="rule-val">Selepas 5:00 PTG</span></div>
                            <div class="rule-row"><span class="rule-label">Hari balik</span><span
                                    class="rule-val">Ahad</span></div>
                            <div class="rule-row"><span class="rule-label">Balik sebelum</span><span
                                    class="rule-val">7:00 MLM</span></div>
                        </div>
                        <div class="rule-box">
                            <div class="section-title" style="margin-bottom:12px;"><i class="ti ti-walk"
                                    style="margin-right:6px; color:var(--amber);"></i>Minggu Outing</div>
                            <div class="rule-row"><span class="rule-label">Waktu keluar</span><span
                                    class="rule-val">Selepas 9:00 PG</span></div>
                            <div class="rule-row"><span class="rule-label">Balik sebelum</span><span
                                    class="rule-val">7:00 MLM</span></div>
                            <div class="rule-row"><span class="rule-label">Hari</span><span class="rule-val">Hari yang
                                    sama</span></div>
                        </div>
                    </div>

                </div>

                <!-- Jadual Minggu -->
                <div class="fade-up delay-1">
                    <div class="section-header">
                        <div>
                            <div class="section-title">Rekod Minggu</div>
                            <div class="section-sub">20 minggu terkini</div>
                        </div>
                    </div>
                    <div class="card" style="margin-bottom:28px;">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Julat Tarikh</th>
                                        <th>Jenis</th>
                                        <th>Nota</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($weeks) === 0): ?>
                                    <tr>
                                        <td colspan="4" class="td-empty"><i class="ti ti-inbox"></i>Tiada rekod minggu
                                            lagi</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php while ($w = mysqli_fetch_assoc($weeks)): ?>
                                    <?php
                                        $start_fmt = date('d M Y', strtotime($w['week_start']));
                                        // Guna week_end jika ada, fallback ke +6 hari dari week_start
                                        $end_date  = !empty($w['week_end']) ? $w['week_end'] : date('Y-m-d', strtotime('+6 days', strtotime($w['week_start'])));
                                        $end_fmt   = date('d M Y', strtotime($end_date));
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="mono t-xs"><?= $start_fmt ?> — <?= $end_fmt ?></span>
                                        </td>
                                        <td>
                                            <?php if ($w['week_type'] === 'BALIK'): ?>
                                            <span class="week-type-badge wt-balik"><i class="ti ti-home"></i>
                                                Balik</span>
                                            <?php else: ?>
                                            <span class="week-type-badge wt-outing"><i class="ti ti-walk"></i>
                                                Outing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($w['note'] ?? '—') ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Padam rekod minggu ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="del_id" value="<?= $w['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger"><i
                                                        class="ti ti-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Senarai Pelanggaran -->
                <div class="fade-up delay-2">
                    <div class="section-header">
                        <div>
                            <div class="section-title">
                                Senarai Pelanggaran
                                <?php if ($pending > 0): ?><span class="pending-dot"></span><?php endif; ?>
                            </div>
                            <div class="section-sub">Pelajar yang lewat atau keluar tidak mengikut peraturan</div>
                        </div>
                        <a href="violations.php" class="btn btn-sm"><i class="ti ti-arrow-right"></i> Lihat Semua</a>
                    </div>

                    <div class="card">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Pelajar</th>
                                        <th>Tarikh</th>
                                        <th>Jenis Minggu</th>
                                        <th>Pelanggaran</th>
                                        <th>Masa Dijangka</th>
                                        <th>Masa Sebenar</th>
                                        <th>Lewat</th>
                                        <th>Status</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($violations) === 0): ?>
                                    <tr>
                                        <td colspan="9" class="td-empty"><i class="ti ti-shield-check"></i>Tiada
                                            pelanggaran direkodkan</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php while ($v = mysqli_fetch_assoc($violations)): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($v['student_name']) ?></strong>
                                            <div class="t-xs muted mono"><?= htmlspecialchars($v['matric_no']) ?></div>
                                        </td>
                                        <td><span class="mono t-xs"><?= htmlspecialchars($v['date']) ?></span></td>
                                        <td>
                                            <?php if ($v['week_type'] === 'BALIK'): ?>
                                            <span class="week-type-badge wt-balik"><i class="ti ti-home"></i>
                                                Balik</span>
                                            <?php else: ?>
                                            <span class="week-type-badge wt-outing"><i class="ti ti-walk"></i>
                                                Outing</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            
                                            <span class="viol-badge vb-late"><i class="ti ti-clock-exclamation"></i>
                                                Lewat Balik</span>
                                            
                                        </td>
                                        <td class="mono t-xs"><?= substr($v['expected_time'], 0, 5) ?></td>
                                        <td class="mono t-xs" style="color:var(--red); font-weight:600;">
                                            <?= substr($v['actual_time'], 0, 5) ?></td>
                                        <td>
                                            <?php if ($v['minutes_late'] > 0): ?>
                                            <span style="color:var(--red); font-weight:600;">+<?= $v['minutes_late'] ?>
                                                min</span>
                                            <?php else: ?>
                                            <span class="muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($v['notified']): ?>
                                            <span class="badge badge-in"><i class="ti ti-check"></i> Ditindak</span>
                                            <?php else: ?>
                                            <span class="badge badge-out"><i class="ti ti-clock"></i> Belum</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$v['notified']): ?>
                                            <button class="btn btn-sm"
                                                onclick="openAction(<?= $v['id'] ?>, '<?= htmlspecialchars($v['student_name'], ENT_QUOTES) ?>')">
                                                <i class="ti ti-gavel"></i> Tindak
                                            </button>
                                            <?php else: ?>
                                            <span
                                                class="t-xs muted"><?= htmlspecialchars($v['action_taken'] ?? '') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div><!-- /content -->
        </div><!-- /main -->
    </div><!-- /shell -->

    <!-- Modal Tindakan -->
    <div id="action-modal"
        style="display:none; position:fixed; inset:0; background:rgba(44,31,26,.5); z-index:999; align-items:center; justify-content:center;">
        <div
            style="background:var(--white); border-radius:var(--r-xl); padding:32px; width:100%; max-width:420px; box-shadow:var(--s3);">
            <div style="font-size:1rem; font-weight:700; margin-bottom:4px;">Rekod Tindakan</div>
            <div id="modal-student-name" style="font-size:.85rem; color:var(--muted); margin-bottom:20px;"></div>
            <form method="POST">
                <input type="hidden" name="action" value="action">
                <input type="hidden" name="viol_id" id="modal-viol-id">
                <div class="form-group">
                    <label class="form-label">Tindakan Diambil</label>
                    <input type="text" name="action_note" class="form-input"
                        placeholder="cth: Amaran bertulis, Surat ibu bapa..." required>
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="submit" class="btn btn-emerald" style="flex:1;"><i class="ti ti-check"></i>
                        Simpan</button>
                    <button type="button" class="btn" onclick="closeAction()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openAction(id, name) {
        document.getElementById('modal-viol-id').value = id;
        document.getElementById('modal-student-name').textContent = name;
        document.getElementById('action-modal').style.display = 'flex';
    }

    function closeAction() {
        document.getElementById('action-modal').style.display = 'none';
    }

    // Auto-set tarikh akhir kepada +4 hari dari tarikh mula
    function autoSetEnd(startVal) {
        if (!startVal) return;
        const start = new Date(startVal);
        start.setDate(start.getDate() + 4);
        const yyyy = start.getFullYear();
        const mm = String(start.getMonth() + 1).padStart(2, '0');
        const dd = String(start.getDate()).padStart(2, '0');
        document.getElementById('week_end').value = `${yyyy}-${mm}-${dd}`;
    }
    </script>
</body>

</html>