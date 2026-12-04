<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Ambil data avatar pelajar
$q_student = $conn->prepare("SELECT avatar, nama AS name FROM users WHERE id = ?");
$q_student->bind_param("i", $student_id);
$q_student->execute();
$student_data = $q_student->get_result()->fetch_assoc();
$q_student->close();

$avatar_file = !empty($student_data['avatar']) ? 'uploads/avatars/' . $student_data['avatar'] : null;
$has_avatar  = $avatar_file && file_exists($avatar_file);

$q_out = $conn->prepare("SELECT COUNT(*) as c FROM outing_logs WHERE student_id = ? AND status = 'OUT' AND time_in IS NULL");
$q_out->bind_param("i", $student_id);
$q_out->execute();
$pelajar_keluar = $q_out->get_result()->fetch_assoc()['c'];
$q_out->close();

$q_in = $conn->prepare("SELECT COUNT(*) as c FROM outing_logs WHERE student_id = ? AND status = 'IN'");
$q_in->bind_param("i", $student_id);
$q_in->execute();
$pelajar_masuk = $q_in->get_result()->fetch_assoc()['c'];
$q_in->close();

$q_log = $conn->prepare("SELECT date, time_out, time_in, status FROM outing_logs WHERE student_id = ? ORDER BY date DESC, time_out DESC LIMIT 10");
$q_log->bind_param("i", $student_id);
$q_log->execute();
$logs = $q_log->get_result()->fetch_all(MYSQLI_ASSOC);
$q_log->close();

$status_now = ($pelajar_keluar > 0) ? 'OUT' : 'IN';
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelajar — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .topbar-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid var(--white);
        box-shadow: var(--s2);
        display: block;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .topbar-avatar-link:hover .topbar-avatar,
    .topbar-avatar-link:hover .topbar-avatar-placeholder {
        transform: scale(1.08);
        box-shadow: var(--s3);
    }

    .topbar-avatar-placeholder {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--emerald-light);
        color: var(--emerald);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        border: 2px solid var(--white);
        box-shadow: var(--s2);
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .qr-avatar {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid var(--white);
        box-shadow: var(--s2);
        margin-bottom: 10px;
        display: block;
    }

    .qr-avatar-placeholder {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: var(--emerald-light);
        color: var(--emerald);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        border: 3px solid var(--white);
        box-shadow: var(--s2);
        margin: 0 auto 10px;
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
                        <div class="page-title">Selamat Datang, <?= htmlspecialchars($_SESSION['nama']) ?>!</div>
                        <div class="page-sub">Dashboard pelajar &mdash; rekod outing anda</div>
                    </div>
                </div>
                <div class="topbar-right">

                    <!-- Avatar -->
                    <a href="profilepage.php" class="topbar-avatar-link" title="Profil Saya"
                        style="display:flex; align-items:center; text-decoration:none;">
                        <?php if ($has_avatar): ?>
                        <img src="<?= htmlspecialchars($avatar_file) ?>?v=<?= time() ?>" alt="Avatar"
                            class="topbar-avatar">
                        <?php else: ?>
                        <div class="topbar-avatar-placeholder">
                            <i class="ti ti-user"></i>
                        </div>
                        <?php endif; ?>
                    </a>

                    <?php if ($status_now === 'OUT'): ?>
                    <span class="badge badge-out" style="padding:5px 12px; font-size:.75rem;">
                        <i class="ti ti-circle-arrow-right"></i> Sedang Keluar
                    </span>
                    <?php else: ?>
                    <span class="badge badge-in" style="padding:5px 12px; font-size:.75rem;">
                        <i class="ti ti-circle-check"></i> Dalam Asrama
                    </span>
                    <?php endif; ?>
                    <span class="t-xs muted mono topbar-date"><?= date('d M Y') ?></span>
                </div>
            </div>

            <!-- Content -->
            <div class="content">

                <!-- Stats -->
                <div class="stats-grid fade-up">

                    <div class="stat-card sc-red">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-door-exit"></i>
                        </div>
                        <div class="stat-label">Rekod Keluar</div>
                        <div class="stat-value"><?= $pelajar_keluar ?></div>
                        <div class="stat-hint">Belum check-in semula</div>
                    </div>

                    <div class="stat-card sc-emerald">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-home-check"></i>
                        </div>
                        <div class="stat-label">Jumlah Masuk</div>
                        <div class="stat-value"><?= $pelajar_masuk ?></div>
                        <div class="stat-hint">Check-in berjaya</div>
                    </div>

                    <div class="stat-card sc-blue">
                        <div class="stat-icon-wrap">
                            <i class="ti ti-list-check"></i>
                        </div>
                        <div class="stat-label">Jumlah Rekod</div>
                        <div class="stat-value"><?= count($logs) ?></div>
                        <div class="stat-hint">Aktiviti direkodkan</div>
                    </div>

                </div>

                <!-- Grid: log + QR -->
                <div class="split-qr fade-up delay-2">

                    <!-- Log Table -->
                    <div>
                        <div class="section-header">
                            <div>
                                <div class="section-title">Rekod Keluar Terkini</div>
                                <div class="section-sub">10 rekod terbaru anda</div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Tarikh</th>
                                            <th>Keluar</th>
                                            <th>Masuk</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($logs)): ?>
                                        <tr>
                                            <td colspan="4" class="td-empty">
                                                <i class="ti ti-inbox"></i>
                                                Tiada rekod keluar lagi
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td><span class="mono t-xs"><?= htmlspecialchars($log['date']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($log['time_out']) ?></td>
                                            <td><?= $log['time_in'] ? htmlspecialchars($log['time_in']) : '<span class="muted">—</span>' ?>
                                            </td>
                                            <td>
                                                <?php if ($log['status'] === 'IN'): ?>
                                                <span class="badge badge-in"><i class="ti ti-check"></i> IN</span>
                                                <?php else: ?>
                                                <span class="badge badge-out"><i class="ti ti-arrow-right"></i>
                                                    OUT</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code -->
                    <div>
                        <div class="section-header">
                            <div>
                                <div class="section-title">QR Kod Saya</div>
                                <div class="section-sub">Tunjuk semasa scan</div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="qr-wrap">

                                <!-- Avatar atas QR -->
                                <?php if ($has_avatar): ?>
                                <img src="<?= htmlspecialchars($avatar_file) ?>?v=<?= time() ?>" alt="Avatar"
                                    class="qr-avatar">
                                <?php else: ?>
                                <div class="qr-avatar-placeholder">
                                    <i class="ti ti-user"></i>
                                </div>
                                <?php endif; ?>

                                <!-- Nama pelajar -->
                                <div style="font-size:.8rem; font-weight:600; margin-bottom:10px; color:var(--ink);">
                                    <?= htmlspecialchars(mb_strtoupper($_SESSION['nama'])) ?>
                                </div>

                                <div id="qr-box" style="width:200px;height:200px;margin:0 auto;"></div>
                                <div id="qr-timer" class="mono t-xs muted" style="margin-top:8px;">Memuatkan...</div>
                                <p class="qr-hint">QR ini bertukar setiap 30 saat. Screenshot tidak akan berfungsi — tunjukkan terus pada skrin kepada pengawal.
                                </p>
                                <a href="profilepage.php" class="btn btn-sm">
                                    <i class="ti ti-user-circle"></i>
                                    Lihat Profil
                                </a>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
    (function () {
        const box = document.getElementById('qr-box');
        const timerEl = document.getElementById('qr-timer');
        let qr = null, left = 0;

        async function refresh() {
            try {
                const r = await fetch('qr/token.php', { cache: 'no-store' });
                const d = await r.json();
                if (d.status !== 'ok') { location.href = 'login.php'; return; }
                if (!qr) qr = new QRCode(box, { text: d.token, width: 200, height: 200 });
                else { qr.clear(); qr.makeCode(d.token); }
                left = d.expires;
            } catch (e) { timerEl.textContent = 'Ralat sambungan'; }
        }
        setInterval(() => {
            if (left > 0) { left--; timerEl.textContent = 'Tukar dalam ' + left + ' saat'; }
            if (left <= 0) refresh();
        }, 1000);
        refresh();
    })();
    </script>
</body>

</html>