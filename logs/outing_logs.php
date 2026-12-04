<?php
session_start();
include '../config/db.php';

require_once __DIR__ . '/../config/auth.php';
if (!has_role(['admin','warden','kb','guard'])) {
    header("Location: ../login.php");
    exit();
}

// Filters
$filter_status  = $_GET['status'] ?? '';
$filter_date    = $_GET['date'] ?? '';
$filter_jantina = $_GET['jantina'] ?? '';

$where = [];
if ($filter_status === 'OUT') $where[] = "outing_logs.status = 'OUT'";
if ($filter_status === 'IN')  $where[] = "outing_logs.status = 'IN'";
if ($filter_date !== '')      $where[] = "outing_logs.date = '" . mysqli_real_escape_string($conn, $filter_date) . "'";
if ($filter_jantina === 'L')  $where[] = "users.jantina = 'L'";
if ($filter_jantina === 'P')  $where[] = "users.jantina = 'P'";

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$q = mysqli_query($conn, "
    SELECT users.nama AS name, users.avatar, users.jantina, users.no_bilik, outing_logs.*
    FROM outing_logs
    JOIN users ON users.id = outing_logs.student_id
    $where_sql
    ORDER BY outing_logs.date DESC, outing_logs.time_out DESC
");

$total = mysqli_num_rows($q);
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Keluar — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="../assets/style.css">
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
    </style>
</head>

<body>
    <div class="shell">

        <?php include '../layout/sidebar.php'; ?>

        <div class="main">

            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <div class="breadcrumb">
                        <a href="../index.php">Dashboard</a>
                        <i class="ti ti-chevron-right"></i>
                        <span>Log Keluar</span>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="live-pill">
                        <span class="live-dot"></span>
                        <?= $total ?> rekod
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">

                <div class="section-header fade-up">
                    <div>
                        <div class="section-title">Log Keluar Pelajar</div>
                        <div class="section-sub">Rekod keluar dan masuk semua pelajar</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4 fade-up delay-1">
                    <div class="card-body" style="padding:14px 18px;">
                        <form method="GET" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <label class="form-label" style="margin:0; white-space:nowrap;">
                                    <i class="ti ti-filter" style="font-size:.9rem; vertical-align:middle;"></i>
                                    Status:
                                </label>
                                <select name="status" class="form-input" style="width:130px; padding:7px 10px;">
                                    <option value="">Semua</option>
                                    <option value="OUT" <?= $filter_status === 'OUT' ? 'selected' : '' ?>>Keluar (OUT)
                                    </option>
                                    <option value="IN" <?= $filter_status === 'IN'  ? 'selected' : '' ?>>Masuk (IN)
                                    </option>
                                </select>
                            </div>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <label class="form-label" style="margin:0; white-space:nowrap;">Tarikh:</label>
                                <input type="date" name="date" class="form-input" style="width:160px; padding:7px 10px;"
                                    value="<?= htmlspecialchars($filter_date) ?>">
                            </div>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <label class="form-label" style="margin:0; white-space:nowrap;">Jantina:</label>
                                <select name="jantina" class="form-input" style="width:130px; padding:7px 10px;">
                                    <option value="">Semua</option>
                                    <option value="L" <?= $filter_jantina === 'L' ? 'selected' : '' ?>>&#9794; Lelaki</option>
                                    <option value="P" <?= $filter_jantina === 'P' ? 'selected' : '' ?>>&#9792; Perempuan</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="ti ti-filter"></i> Tapis
                            </button>
                            <?php if ($filter_status || $filter_date || $filter_jantina): ?>
                            <a href="outing_logs.php" class="btn btn-sm">
                                <i class="ti ti-x"></i> Reset
                            </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card fade-up delay-2">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Pelajar</th>
                                    <th style="width:100px;">Jantina</th>
                                    <th>Tarikh</th>
                                    <th>Masa Keluar</th>
                                    <th>Masa Masuk</th>
                                    <th>Tempoh</th>
                                    <th>Pelanggaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($total === 0): ?>
                                <tr>
                                    <td colspan="8" class="td-empty">
                                        <i class="ti ti-clipboard-off"></i>
                                        Tiada rekod dijumpai
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($q)):
                                // Calculate duration
                                $dur = '—';
                                if ($row['time_in'] && $row['time_out']) {
                                    $t1 = strtotime($row['date'] . ' ' . $row['time_out']);
                                    $t2 = strtotime($row['date'] . ' ' . $row['time_in']);
                                    $diff = $t2 - $t1;
                                    if ($diff > 0) {
                                        $h = floor($diff / 3600);
                                        $m = floor(($diff % 3600) / 60);
                                        $dur = $h > 0 ? "{$h}j {$m}m" : "{$m}m";
                                    }
                                }

                                // Avatar — file ni dalam logs/, so ../uploads/avatars/
                                $avatar_file = !empty($row['avatar']) ? '../uploads/avatars/' . $row['avatar'] : null;
                                $has_avatar  = $avatar_file && file_exists($avatar_file);
                                $avatar_url  = $has_avatar ? $avatar_file : null;
                                $is_female   = ($row['jantina'] ?? 'L') === 'P';
                            ?>
                                <tr>
                                    <td>
                                        <div class="student-cell">
                                            <?php if ($has_avatar): ?>
                                            <img src="<?= htmlspecialchars($avatar_url) ?>?v=<?= time() ?>" alt="Avatar"
                                                class="student-avatar">
                                            <?php else: ?>
                                            <div class="student-avatar-placeholder" style="<?= $is_female ? 'background:#fdf2f8;color:#be185d;' : '' ?>">
                                                <i class="ti ti-user"></i>
                                            </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="fw-5"><?= htmlspecialchars($row['name']) ?></span>
                                                <?php if (!empty($row['no_bilik'])): ?>
                                                <div class="t-xs muted mono">Bilik <?= htmlspecialchars($row['no_bilik']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($is_female): ?>
                                        <span style="font-size:.75rem;font-weight:600;color:#be185d;">&#9792; Perempuan</span>
                                        <?php else: ?>
                                        <span style="font-size:.75rem;font-weight:600;color:#2563eb;">&#9794; Lelaki</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="mono t-xs"><?= htmlspecialchars($row['date']) ?></span></td>
                                    <td><?= htmlspecialchars($row['time_out']) ?>
                                        <?php if (!empty($row['photo_out']) && has_role(['admin','warden','kb'])): ?>
                                        <a href="photo.php?id=<?= (int)$row['id'] ?>&k=out" target="_blank" title="Gambar semasa keluar"><i class="ti ti-camera"></i></a>
                                        <?php endif; ?></td>
                                    <td><?= $row['time_in'] ? htmlspecialchars($row['time_in']) : '<span class="muted">—</span>' ?>
                                        <?php if (!empty($row['photo_in']) && has_role(['admin','warden','kb'])): ?>
                                        <a href="photo.php?id=<?= (int)$row['id'] ?>&k=in" target="_blank" title="Gambar semasa masuk"><i class="ti ti-camera"></i></a>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="t-xs muted"><?= $dur ?></span></td>
                                    <td>
                                        <?php if (($row['violation_type'] ?? '') === 'LATE_IN'): ?>
                                        <a href="../violations.php?log_id=<?= (int)$row['id'] ?>" class="badge badge-out" style="text-decoration:none;">
                                            <i class="ti ti-alert-triangle"></i> Lewat
                                        </a>
                                        <?php else: ?>
                                        <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] === 'IN'): ?>
                                        <span class="badge badge-in"><i class="ti ti-check"></i> Dalam</span>
                                        <?php else: ?>
                                        <span class="badge badge-out"><i class="ti ti-arrow-right"></i> Keluar</span>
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
</body>

</html>