<?php
// Determine active page for nav highlighting
$current = basename($_SERVER['PHP_SELF']);
$in_sub  = (strpos($_SERVER['PHP_SELF'], '/students/') !== false)
          || (strpos($_SERVER['PHP_SELF'], '/logs/') !== false);

function nav_active($files, $current) {
    $files = is_array($files) ? $files : [$files];
    return in_array($current, $files) ? 'active' : '';
}

require_once __DIR__ . '/../config/auth.php';
$role = $_SESSION['role'] ?? '';
$can  = fn(array $r) => in_array($role, $r, true);
$is_staff = $can(ROLES_STAFF);
$nama = $_SESSION['nama'] ?? 'Pengguna';
?>
<aside class="sidebar">

    <div class="sb-brand">
        <div class="sb-logo-row">
            <div class="sb-icon">
                <i class="ti ti-qrcode" style="color:#fff; font-size:20px;"></i>
            </div>
            <div>
                <div class="sb-name">SOP</div>
                <div class="sb-tagline">Sistem Outing Pelajar</div>
            </div>
        </div>
    </div>

    <nav class="sb-nav">

        <?php if ($is_staff): ?>

        <?php if ($can(['admin','warden','kb'])): ?>
        <div class="sb-section">Utama</div>

        <a href="<?= $in_sub ? '../index.php' : 'index.php' ?>"
            class="nav-link <?= nav_active('index.php', $current) ?>">
            <i class="ti ti-layout-dashboard"></i>
            <span>Dashboard</span>
        </a>

        <?php endif; ?>

        <?php if ($can(['admin','warden','kb'])): ?>
        <div class="sb-section">Pelajar</div>

        <a href="<?= $in_sub ? '../students/list_student.php' : 'students/list_student.php' ?>"
            class="nav-link <?= nav_active('list_student.php', $current) ?>">
            <i class="ti ti-users"></i>
            <span>Senarai Pelajar</span>
        </a>

        <?php if ($can(['admin'])): ?>
        <a href="<?= $in_sub ? '../students/add_student.php' : 'students/add_student.php' ?>"
            class="nav-link <?= nav_active('add_student.php', $current) ?>">
            <i class="ti ti-user-plus"></i>
            <span>Tambah Pelajar</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <div class="sb-section">Operasi</div>

        <?php if ($can(['guard','warden','admin'])): ?>
        <a href="<?= $in_sub ? '../scan.php' : 'scan.php' ?>" class="nav-link <?= nav_active('scan.php', $current) ?>">
            <i class="ti ti-scan"></i>
            <span>Scan QR</span>
        </a>
        <?php endif; ?>

        <a href="<?= $in_sub ? '../logs/outing_logs.php' : 'logs/outing_logs.php' ?>"
            class="nav-link <?= nav_active('outing_logs.php', $current) ?>">
            <i class="ti ti-file-text"></i>
            <span>Log Keluar</span>
        </a>

        <?php if ($can(['admin','warden','kb'])): ?>
        <div class="sb-section">Kawalan</div>
        <?php endif; ?>

        <?php if ($can(['admin','warden'])): ?>
        <a href="<?= $in_sub ? '../admin_weeks.php' : 'admin_weeks.php' ?>"
            class="nav-link <?= nav_active('admin_weeks.php', $current) ?>">
            <i class="ti ti-calendar-week"></i>
            <span>Minggu Outing</span>
        </a>
        <?php endif; ?>

        <?php if ($can(['admin','warden','kb'])): ?>

        <a href="<?= $in_sub ? '../violations.php' : 'violations.php' ?>"
            class="nav-link <?= nav_active('violations.php', $current) ?>">
            <i class="ti ti-alert-triangle"></i>
            <span>Pelanggaran</span>
            <?php
            {
                global $conn;
$vq = mysqli_query($conn, "SELECT COUNT(*) c FROM outing_logs WHERE violation_type = 'LATE_IN' AND notified=0");
                $vc = $vq ? mysqli_fetch_assoc($vq)['c'] : 0;
                if ($vc > 0) echo '<span style="margin-left:auto;background:var(--red);color:#fff;border-radius:99px;font-size:.6rem;padding:1px 7px;font-weight:700;">' . $vc . '</span>';
            }
            ?>
        </a>
        <?php endif; ?>

        <?php else: ?>

        <div class="sb-section">Navigasi</div>

        <a href="dashboardpelajar.php" class="nav-link <?= nav_active('dashboardpelajar.php', $current) ?>">
            <i class="ti ti-layout-dashboard"></i>
            <span>Dashboard</span>
        </a>

        <a href="profilepage.php" class="nav-link <?= nav_active('profilepage.php', $current) ?>">
            <i class="ti ti-user-circle"></i>
            <span>Profil Saya</span>
        </a>

        <?php endif; ?>

    </nav>

    <div class="sb-footer">
        <div class="sb-user">
            <div class="sb-avatar">
                <i class="ti ti-user" style="font-size:14px;"></i>
            </div>
            <div style="flex:1; min-width:0;">
                <div class="sb-uname"><?= htmlspecialchars($nama) ?></div>
                <div class="sb-role"><?= htmlspecialchars(role_label($role)) ?></div>
            </div>
            <a href="<?= $in_sub ? '../logout.php' : 'logout.php' ?>" class="sb-logout" title="Log Keluar">
                <i class="ti ti-logout"></i>
            </a>
        </div>
    </div>

</aside>