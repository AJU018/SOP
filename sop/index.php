<?php
session_start();
include 'config/db.php';

require_once __DIR__ . '/config/auth.php';
if (!has_role(['admin','warden','kb'])) {
    header("Location: login.php");
    exit();
}

// Jumlah pelajar sahaja (bukan admin/warden/kb/guard)
$q1 = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$total_students = mysqli_fetch_assoc($q1)['total'];

$q2 = mysqli_query($conn, "SELECT COUNT(*) as total FROM outing_logs WHERE time_in IS NULL");
$out_count = mysqli_fetch_assoc($q2)['total'];

$students_in = $total_students - $out_count;

// Violations belum ditindak
$q_viol = mysqli_query($conn, "SELECT COUNT(*) as c FROM outing_logs WHERE violation_type = 'LATE_IN' AND notified = 0");
$pending_violations = mysqli_fetch_assoc($q_viol)['c'];

// Jenis minggu semasa
require_once 'config/week_helper.php';
$week_today = get_week_type($conn, date('Y-m-d'));

// Recent 5 outing events — outing_logs.student_id kini merujuk users.id
$q_recent = mysqli_query($conn, "
    SELECT users.nama AS name, users.avatar, outing_logs.date, outing_logs.time_out, outing_logs.time_in, outing_logs.status
    FROM outing_logs
    JOIN users ON users.id = outing_logs.student_id
    ORDER BY outing_logs.date DESC, outing_logs.time_out DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .student-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .student-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--white);
        box-shadow: var(--s1);
        flex-shrink: 0;
    }

    .student-avatar-placeholder {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: var(--emerald-light);
        color: var(--emerald);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .9rem;
        border: 2px solid var(--white);
        box-shadow: var(--s1);
        flex-shrink: 0;
    }

    .student-name {
        font-weight: 500;
        line-height: 1.2;
    }
    </style>
</head>

<body>
    <div class="shell">

        <?php include 'layout/sidebar.php'; ?>

        <div class="main">

            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <div>
                        <div class="page-title">Dashboard Admin</div>
                        <div class="page-sub">Ringkasan sistem outing pelajar</div>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="live-pill">
                        <span class="live-dot"></span>
                        Langsung
                    </div>
                    <span class="t-xs muted mono"><?= date('d M Y, H:i') ?></span>
                </div>
            </div>

            <!-- Content -->
            <div class="content">

                <!-- Violation Alert -->
                <?php if ($pending_violations > 0): ?>
                <div class="alert alert-warn fade-up" style="cursor:pointer;" onclick="window.location='violations.php'">
                    <i class="ti ti-alert-triangle"></i>
                    <div>
                        <strong><?= $pending_violations ?> pelanggaran masa belum ditindak.</strong>
                        <div style="font-size:.8rem; margin-top:2px;">Klik untuk semak dan rekod tindakan terhadap pelajar yang lewat balik.</div>
                    </div>
                    <i class="ti ti-chevron-right" style="margin-left:auto; flex-shrink:0;"></i>
                </div>
                <?php endif; ?>

                <!-- Week Type Banner -->
                <?php if ($week_today['type']): ?>
                <div class="alert fade-up" style="<?= $week_today['type']==='BALIK' ? 'background:#fef3c7;color:#78350f;border:1px solid #fcd34d;' : 'background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;' ?>">
                    <i class="ti ti-<?= $week_today['type']==='BALIK' ? 'home' : 'walk' ?>"></i>
                    <div>
                        <strong>Minggu <?= $week_today['type']==='BALIK' ? 'Balik' : 'Outing' ?> aktif minggu ini.</strong>
                        <div style="font-size:.8rem; margin-top:2px;">
                            <?php if ($week_today['type']==='BALIK'): ?>
                            Pelajar mesti balik pada hari Ahad sebelum 7:00 MLM.
                            <?php else: ?>
                            Pelajar mesti balik sebelum 7:00 MLM pada hari yang sama.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="stats-grid fade-up">

                    <div class="stat-card sc-blue">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-users"></i>
                        </div>
                        <div class="stat-label">Jumlah Pelajar</div>
                        <div class="stat-value"><?= $total_students ?></div>
                        <div class="stat-hint">Berdaftar dalam sistem</div>
                    </div>

                    <div class="stat-card sc-red">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-door-exit"></i>
                        </div>
                        <div class="stat-label">Sedang Keluar</div>
                        <div class="stat-value"><?= $out_count ?></div>
                        <div class="stat-hint">Belum check-in balik</div>
                    </div>

                    <div class="stat-card sc-emerald">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-home-check"></i>
                        </div>
                        <div class="stat-label">Dalam Asrama</div>
                        <div class="stat-value"><?= $students_in ?></div>
                        <div class="stat-hint">Hadir semasa ini</div>
                    </div>

                    <div class="stat-card sc-amber">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-calendar-today"></i>
                        </div>
                        <div class="stat-label">Tarikh Hari Ini</div>
                        <div class="stat-value" style="font-size:1.25rem;"><?= date('d/m/Y') ?></div>
                        <div class="stat-hint"><?= date('l') ?></div>
                    </div>

                </div>

                <!-- Quick Nav -->
                <div class="section-header fade-up delay-1">
                    <div>
                        <div class="section-title">Navigasi Pantas</div>
                        <div class="section-sub">Akses fungsi utama sistem</div>
                    </div>
                </div>

                <div class="nav-grid fade-up delay-2">

                    <a class="nav-card" href="students/add_student.php">
                        <div class="nav-icon">
                            <i class="ti ti-user-plus"></i>
                        </div>
                        <div>
                            <div class="nav-eyebrow">Pelajar</div>
                            <div class="nav-title">Tambah Pelajar</div>
                        </div>
                    </a>

                    <a class="nav-card" href="students/list_student.php">
                        <div class="nav-icon">
                            <i class="ti ti-list-details"></i>
                        </div>
                        <div>
                            <div class="nav-eyebrow">Pelajar</div>
                            <div class="nav-title">Senarai Pelajar</div>
                        </div>
                    </a>

                    <a class="nav-card" href="logs/outing_logs.php">
                        <div class="nav-icon">
                            <i class="ti ti-file-description"></i>
                        </div>
                        <div>
                            <div class="nav-eyebrow">Laporan</div>
                            <div class="nav-title">Log Keluar</div>
                        </div>
                    </a>

                    <a class="nav-card" href="scan.php">
                        <div class="nav-icon">
                            <i class="ti ti-scan"></i>
                        </div>
                        <div>
                            <div class="nav-eyebrow">Imbasan</div>
                            <div class="nav-title">Scan QR Pelajar</div>
                        </div>
                    </a>

                </div>

                <!-- Recent Activity -->
                <div class="fade-up delay-3">
                    <div class="section-header">
                        <div>
                            <div class="section-title">Aktiviti Terkini</div>
                            <div class="section-sub">5 rekod keluar/masuk terbaru</div>
                        </div>
                        <a href="logs/outing_logs.php" class="btn btn-sm">
                            <i class="ti ti-arrow-right"></i>
                            Lihat Semua
                        </a>
                    </div>

                    <div class="card">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nama Pelajar</th>
                                        <th>Tarikh</th>
                                        <th>Keluar</th>
                                        <th>Masuk</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($q_recent) === 0): ?>
                                    <tr>
                                        <td colspan="5" class="td-empty">
                                            <i class="ti ti-inbox"></i>
                                            Tiada rekod aktiviti lagi
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php while ($row = mysqli_fetch_assoc($q_recent)): ?>
                                    <?php
                                        $avatar_file = !empty($row['avatar']) ? 'uploads/avatars/' . $row['avatar'] : null;
                                        $has_avatar  = $avatar_file && file_exists($avatar_file);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="student-cell">
                                                <?php if ($has_avatar): ?>
                                                <img src="<?= htmlspecialchars($avatar_file) ?>?v=<?= time() ?>"
                                                    alt="Avatar" class="student-avatar">
                                                <?php else: ?>
                                                <div class="student-avatar-placeholder">
                                                    <i class="ti ti-user"></i>
                                                </div>
                                                <?php endif; ?>
                                                <span class="student-name"><?= htmlspecialchars($row['name']) ?></span>
                                            </div>
                                        </td>
                                        <td><span class="mono t-xs"><?= htmlspecialchars($row['date']) ?></span></td>
                                        <td><?= htmlspecialchars($row['time_out']) ?></td>
                                        <td><?= $row['time_in'] ? htmlspecialchars($row['time_in']) : '<span class="muted">—</span>' ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] === 'IN'): ?>
                                            <span class="badge badge-in"><i class="ti ti-circle-check"></i> Dalam</span>
                                            <?php else: ?>
                                            <span class="badge badge-out"><i class="ti ti-circle-arrow-right"></i>
                                                Keluar</span>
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

            </div>
        </div>
    </div>
</body>

</html>