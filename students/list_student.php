<?php
session_start();
include '../config/db.php';

require_once __DIR__ . '/../config/auth.php';
if (!has_role(['admin','warden','kb'])) {
    header("Location: ../login.php");
    exit();
}

$search  = trim($_GET['q'] ?? '');
$jantina = $_GET['jantina'] ?? '';  // 'L', 'P', atau ''

$where  = ["role = 'student'"];
$params = [];
$types  = '';

if ($search !== '') {
    $where[] = "(nama LIKE ? OR username LIKE ? OR bengkel LIKE ?)";
    $s = '%' . $search . '%';
    array_push($params, $s, $s, $s);
    $types .= 'sss';
}
if ($jantina === 'L' || $jantina === 'P') {
    $where[] = "jantina = ?";
    $params[] = $jantina;
    $types   .= 's';
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$stmt = $conn->prepare("SELECT *, nama AS name FROM users $where_sql ORDER BY nama ASC");
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$q     = $stmt->get_result();
$total = $q->num_rows;
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Pelajar — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
    .student-cell { display:flex; align-items:center; gap:10px; }
    .student-avatar { width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--white);box-shadow:var(--s1);flex-shrink:0; }
    .student-avatar-placeholder { width:34px;height:34px;border-radius:50%;background:var(--emerald-light);color:var(--emerald);display:flex;align-items:center;justify-content:center;font-size:.9rem;border:2px solid var(--white);box-shadow:var(--s1);flex-shrink:0; }
    .badge-l { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; padding:2px 9px; border-radius:20px; font-size:.75rem; font-weight:600; }
    .badge-p { background:#fdf2f8; color:#be185d; border:1px solid #fbcfe8; padding:2px 9px; border-radius:20px; font-size:.75rem; font-weight:600; }
    .filter-tabs { display:flex; gap:8px; flex-wrap:wrap; }
    .filter-tab { padding:6px 14px; border-radius:20px; font-size:.8125rem; font-weight:500; text-decoration:none; border:1px solid var(--border); color:var(--muted); transition:all .15s; }
    .filter-tab:hover { border-color:var(--ink); color:var(--ink); }
    .filter-tab.active { background:var(--ink); color:var(--white); border-color:var(--ink); }
    .filter-tab.tab-l.active { background:#2563eb; border-color:#2563eb; color:#fff; }
    .filter-tab.tab-p.active { background:#db2777; border-color:#db2777; color:#fff; }
    </style>
</head>
<body>
<div class="shell">

    <?php include '../layout/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <div class="breadcrumb">
                    <a href="../index.php">Dashboard</a>
                    <i class="ti ti-chevron-right"></i>
                    <span>Senarai Pelajar</span>
                </div>
            </div>
            <div class="topbar-right">
                <a href="add_student.php" class="btn btn-emerald btn-sm">
                    <i class="ti ti-user-plus"></i> Tambah Pelajar
                </a>
            </div>
        </div>

        <div class="content">

            <div class="section-header fade-up">
                <div>
                    <div class="section-title">Senarai Pelajar</div>
                    <div class="section-sub"><?= $total ?> pelajar ditemui</div>
                </div>
            </div>

            <!-- Filter & Carian -->
            <div class="card mb-4 fade-up delay-1">
                <div class="card-body" style="padding:14px 18px; display:flex; flex-direction:column; gap:12px;">
                    <!-- Tab Jantina -->
                    <div class="filter-tabs">
                        <a href="?<?= http_build_query(['q'=>$search]) ?>" class="filter-tab <?= $jantina==='' ? 'active' : '' ?>">
                            <i class="ti ti-users"></i> Semua
                        </a>
                        <a href="?<?= http_build_query(['q'=>$search,'jantina'=>'L']) ?>" class="filter-tab tab-l <?= $jantina==='L' ? 'active' : '' ?>">
                            <i class="ti ti-mars"></i> Lelaki
                        </a>
                        <a href="?<?= http_build_query(['q'=>$search,'jantina'=>'P']) ?>" class="filter-tab tab-p <?= $jantina==='P' ? 'active' : '' ?>">
                            <i class="ti ti-venus"></i> Perempuan
                        </a>
                    </div>
                    <!-- Search -->
                    <form method="GET" style="display:flex;gap:10px;align-items:center;">
                        <?php if ($jantina): ?>
                        <input type="hidden" name="jantina" value="<?= htmlspecialchars($jantina) ?>">
                        <?php endif; ?>
                        <div class="input-wrap" style="flex:1;max-width:360px;">
                            <i class="ti ti-search input-icon"></i>
                            <input type="text" name="q" class="form-input"
                                   placeholder="Cari nama, no. KP, atau bengkel..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="ti ti-search"></i> Cari
                        </button>
                        <?php if ($search || $jantina): ?>
                        <a href="list_student.php" class="btn btn-sm">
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
                                <th style="width:50px;">#</th>
                                <th>Nama Pelajar</th>
                                <th>No. KP</th>
                                <th style="width:100px;">Jantina</th>
                                <th>Bengkel</th>
                                <th style="width:100px;">No. Bilik</th>
                                <th style="width:120px;text-align:center;">QR Kod</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($total === 0): ?>
                            <tr>
                                <td colspan="7" class="td-empty">
                                    <i class="ti ti-users-minus"></i>
                                    <?= $search ? 'Tiada pelajar sepadan dengan carian.' : 'Tiada pelajar berdaftar.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                        <?php $bil = 1; while ($row = $q->fetch_assoc()): ?>
                        <?php
                            $qr_url      = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($row['id']);
                            $avatar_file = !empty($row['avatar']) ? '../uploads/avatars/' . $row['avatar'] : null;
                            $has_avatar  = $avatar_file && file_exists($avatar_file);
                            $is_female   = ($row['jantina'] ?? 'L') === 'P';
                        ?>
                            <tr>
                                <td class="muted mono"><?= $bil++ ?></td>
                                <td>
                                    <div class="student-cell">
                                        <?php if ($has_avatar): ?>
                                        <img src="<?= htmlspecialchars($avatar_file) ?>?v=<?= time() ?>" alt="Avatar" class="student-avatar">
                                        <?php else: ?>
                                        <div class="student-avatar-placeholder" style="<?= $is_female ? 'background:#fdf2f8;color:#be185d;' : '' ?>">
                                            <i class="ti ti-user"></i>
                                        </div>
                                        <?php endif; ?>
                                        <span class="fw-5"><?= htmlspecialchars($row['name']) ?></span>
                                    </div>
                                </td>
                                <td><span class="mono badge badge-info"><?= htmlspecialchars($row['username']) ?></span></td>
                                <td>
                                    <?php if ($is_female): ?>
                                    <span class="badge-p"><i class="ti ti-venus"></i> Perempuan</span>
                                    <?php else: ?>
                                    <span class="badge-l"><i class="ti ti-mars"></i> Lelaki</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($row['bengkel']) ?></td>
                                <td class="mono">
                                    <?= !empty($row['no_bilik']) ? htmlspecialchars($row['no_bilik']) : '<span class="muted">—</span>' ?>
                                </td>
                                <td class="td-center">
                                    <img src="<?= $qr_url ?>" alt="QR" style="width:50px;height:50px;border-radius:4px;border:1px solid var(--border);">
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
