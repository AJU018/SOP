<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Handle kemaskini no. bilik
$toast_msg  = '';
$toast_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_bilik') {
    $no_bilik = trim($_POST['no_bilik'] ?? '');
    $upd = $conn->prepare("UPDATE users SET no_bilik = ? WHERE id = ? AND role = 'student'");
    $upd->bind_param("si", $no_bilik, $student_id);
    $upd->execute();
    $upd->close();
    $toast_msg  = 'Nombor bilik berjaya dikemaskini.';
    $toast_type = 'ok';
}

$stmt = $conn->prepare("SELECT *, nama AS name FROM users WHERE id = ? AND role = 'student'");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$avatar_file = !empty($student['avatar']) ? 'uploads/avatars/' . $student['avatar'] : null;
$has_avatar  = $avatar_file && file_exists($avatar_file);
$is_female   = ($student['jantina'] ?? 'L') === 'P';

// Stats
$q = $conn->prepare("SELECT COUNT(*) as c FROM outing_logs WHERE student_id = ?");
$q->bind_param("i", $student_id);
$q->execute();
$total_outing = $q->get_result()->fetch_assoc()['c'];
$q->close();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .avatar-wrap { position:relative; width:90px; height:90px; margin:0 auto 14px; }
    .avatar-img { width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--white);box-shadow:var(--s2);display:block; }
    .avatar-placeholder { width:90px;height:90px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;border:3px solid var(--white);box-shadow:var(--s2); }
    .avatar-placeholder.ph-l { background:var(--emerald-light); color:var(--emerald); }
    .avatar-placeholder.ph-p { background:#fdf2f8; color:#db2777; }
    .avatar-edit-btn { position:absolute;bottom:0;right:0;width:28px;height:28px;border-radius:50%;background:var(--ink);color:var(--white);border:2px solid var(--white);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:.8125rem;transition:background .15s; }
    .avatar-edit-btn:hover { background:var(--emerald); }
    #avatar-input { display:none; }
    .avatar-overlay { position:absolute;inset:0;border-radius:50%;background:rgba(15,23,42,.55);display:none;align-items:center;justify-content:center;color:white;font-size:.7rem;font-weight:600; }
    .avatar-overlay.show { display:flex; }
    .toast { position:fixed;bottom:28px;right:28px;padding:12px 18px;border-radius:var(--r-lg);font-size:.8125rem;font-weight:500;box-shadow:var(--s3);display:flex;align-items:center;gap:8px;z-index:999;transform:translateY(80px);opacity:0;transition:all .3s ease; }
    .toast.show { transform:translateY(0);opacity:1; }
    .toast.ok { background:var(--emerald-light);color:var(--emerald-dark);border:1px solid #6ee7b7; }
    .toast.err { background:var(--red-light);color:#991b1b;border:1px solid #fca5a5; }
    @keyframes spin { to { transform:rotate(360deg); } }
    .profile-name { text-align:center !important; }
    .badge-jantina { display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:.75rem;font-weight:600; }
    .badge-l { background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe; }
    .badge-p { background:#fdf2f8;color:#be185d;border:1px solid #fbcfe8; }
    .bilik-save-btn { padding:8px 16px; font-size:.8125rem; }
    </style>
</head>
<body>
<div class="shell">

    <?php include 'layout/sidebar.php'; ?>

    <div class="main">

        <div class="topbar">
            <div class="topbar-left">
                <div class="breadcrumb">
                    <a href="dashboardpelajar.php">Dashboard</a>
                    <i class="ti ti-chevron-right"></i>
                    <span>Profil Saya</span>
                </div>
            </div>
            <div class="topbar-right">
                <a href="dashboardpelajar.php" class="btn btn-sm">
                    <i class="ti ti-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="content">
            <div class="split-profile fade-up">

                <!-- Kad Profil -->
                <div>
                    <div class="card">
                        <div class="profile-hero">
                            <div class="avatar-wrap">
                                <?php if ($has_avatar): ?>
                                <img src="<?= $avatar_file ?>?v=<?= time() ?>" alt="Avatar" class="avatar-img" id="avatar-preview">
                                <?php else: ?>
                                <div class="avatar-placeholder <?= $is_female ? 'ph-p' : 'ph-l' ?>" id="avatar-placeholder">
                                    <i class="ti ti-user"></i>
                                </div>
                                <img src="" alt="Avatar" class="avatar-img" id="avatar-preview" style="display:none;">
                                <?php endif; ?>

                                <div class="avatar-overlay" id="avatar-overlay">
                                    <i class="ti ti-loader-2" style="animation:spin .8s linear infinite;"></i>
                                </div>
                                <label for="avatar-input" class="avatar-edit-btn" title="Tukar gambar profil">
                                    <i class="ti ti-camera"></i>
                                </label>
                                <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>

                            <div class="profile-name">
                                <?= htmlspecialchars(mb_strtoupper($student['name'] ?? '')) ?>
                            </div>
                            <div class="profile-course">
                                <?php
                                    $bengkel = $student['bengkel'] ?? '';
                                    echo $bengkel !== ''
                                        ? htmlspecialchars($bengkel)
                                        : '<span class="muted t-xs">Bengkel tidak ditetapkan</span>';
                                ?>
                            </div>

                            <!-- Badge Jantina -->
                            <div style="margin-top:10px;text-align:center;">
                                <?php if ($is_female): ?>
                                <span class="badge-jantina badge-p">
                                    <i class="ti ti-venus"></i> Perempuan
                                </span>
                                <?php else: ?>
                                <span class="badge-jantina badge-l">
                                    <i class="ti ti-mars"></i> Lelaki
                                </span>
                                <?php endif; ?>
                            </div>

                            <p class="t-xs muted mt-3" style="text-align:center;">
                                Klik ikon kamera untuk tukar gambar<br>
                                <span style="font-size:.625rem;">JPG, PNG, WEBP — maks 5MB</span>
                            </p>
                        </div>

                        <div class="qr-wrap">
                            <div id="qr-box" style="width:200px;height:200px;margin:0 auto;"></div>
                            <div id="qr-timer" class="mono t-xs muted" style="margin-top:8px;">Memuatkan...</div>
                            <p class="qr-hint">QR ini bertukar setiap 30 saat. Screenshot tidak akan berfungsi — tunjukkan terus pada skrin kepada pengawal.</p>
                        </div>

                        <div style="padding:0 16px 16px;">
                            <a href="logout.php" class="btn btn-danger btn-block btn-sm">
                                <i class="ti ti-logout"></i> Log Keluar
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Maklumat -->
                <div>
                    <div class="section-header">
                        <div>
                            <div class="section-title">Maklumat Pelajar</div>
                            <div class="section-sub">Data profil anda dalam sistem</div>
                        </div>
                    </div>

                    <!-- Butiran Peribadi -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <div class="card-title">Butiran Peribadi</div>
                            <i class="ti ti-user-circle" style="color:var(--muted);font-size:1.125rem;"></i>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="form-label">Nama Penuh</label>
                                <input type="text" class="form-input" value="<?= htmlspecialchars($student['name'] ?? '') ?>" readonly>
                            </div>
                            <div class="form-2col">
                                <div class="form-group">
                                    <label class="form-label">No. Kad Pengenalan</label>
                                    <input type="text" class="form-input mono" value="<?= htmlspecialchars($student['username'] ?? '') ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">No. Kad Pelajar</label>
                                    <input type="text" class="form-input mono" value="<?= htmlspecialchars($student['ndp'] ?? '') ?>" readonly>
                                </div>
                            </div>
                            <div class="form-2col" style="margin-bottom:0;">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">Bengkel</label>
                                    <input type="text" class="form-input" value="<?= htmlspecialchars($student['bengkel'] ?? '') ?>" readonly>
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">Jantina</label>
                                    <input type="text" class="form-input" value="<?= $is_female ? 'Perempuan' : 'Lelaki' ?>" readonly style="<?= $is_female ? 'color:#be185d;' : 'color:#1d4ed8;' ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No. Bilik Asrama — boleh edit -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <div>
                                <div class="card-title">Nombor Bilik Asrama</div>
                                <div class="card-sub">Anda boleh kemaskini nombor bilik anda</div>
                            </div>
                            <i class="ti ti-door" style="color:var(--muted);font-size:1.125rem;"></i>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_bilik">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label class="form-label">No. Bilik</label>
                                    <div style="display:flex;gap:10px;align-items:center;">
                                        <div class="input-wrap" style="flex:1;">
                                            <i class="ti ti-door input-icon"></i>
                                            <input type="text" name="no_bilik" class="form-input mono"
                                                   placeholder="cth: A-103"
                                                   value="<?= htmlspecialchars($student['no_bilik'] ?? '') ?>"
                                                   maxlength="20">
                                        </div>
                                        <button type="submit" class="btn btn-emerald bilik-save-btn">
                                            <i class="ti ti-device-floppy"></i> Simpan
                                        </button>
                                    </div>
                                    <div class="t-xs muted mt-2">Masukkan nombor bilik asrama anda. Contoh: A-103, B2-05</div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Statistik -->
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Statistik Outing</div>
                        </div>
                        <div class="card-body">
                            <div class="grid-2-sm">
                                <div class="stat-card sc-blue" style="margin:0;">
                                    <div class="stat-icon-wrap"><i class="ti ti-list"></i></div>
                                    <div class="stat-label">Jumlah Rekod</div>
                                    <div class="stat-value"><?= $total_outing ?></div>
                                    <div class="stat-hint">Sejak daftar</div>
                                </div>
                                <div class="stat-card sc-emerald" style="margin:0;">
                                    <div class="stat-icon-wrap"><i class="ti ti-qrcode"></i></div>
                                    <div class="stat-label">Status QR</div>
                                    <div class="stat-value" style="font-size:1rem;margin-top:4px;">Aktif</div>
                                    <div class="stat-hint">QR Kod sah</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast <?= $toast_type ? 'show ' . $toast_type : '' ?>" id="toast">
    <i class="ti ti-circle-check" id="toast-icon"></i>
    <span id="toast-msg"><?= htmlspecialchars($toast_msg) ?></span>
</div>

<script>
<?php if ($toast_msg): ?>
// Auto-hide server toast
setTimeout(() => { document.getElementById('toast').className = 'toast'; }, 3500);
<?php endif; ?>

const input    = document.getElementById('avatar-input');
const preview  = document.getElementById('avatar-preview');
const pholder  = document.getElementById('avatar-placeholder');
const overlay  = document.getElementById('avatar-overlay');
const toast    = document.getElementById('toast');

function showToast(msg, ok = true) {
    document.getElementById('toast-msg').textContent = msg;
    document.getElementById('toast-icon').className = ok ? 'ti ti-circle-check' : 'ti ti-alert-circle';
    toast.className = 'toast show ' + (ok ? 'ok' : 'err');
    setTimeout(() => toast.className = 'toast', 3500);
}

input.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    if (file.size > 5 * 1024 * 1024) { showToast('Fail terlalu besar! Maks 5MB.', false); this.value=''; return; }

    const reader = new FileReader();
    reader.onload = e => {
        preview.src = e.target.result;
        preview.style.display = 'block';
        if (pholder) pholder.style.display = 'none';
    };
    reader.readAsDataURL(file);

    overlay.classList.add('show');
    const fd = new FormData();
    fd.append('avatar', file);
    fetch('upload_avatar.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(data => {
            overlay.classList.remove('show');
            if (data.ok) { preview.src = data.url + '?v=' + Date.now(); showToast(data.msg, true); }
            else { showToast(data.msg, false); }
        })
        .catch(() => { overlay.classList.remove('show'); showToast('Ralat sambungan. Cuba lagi.', false); });
    this.value = '';
});
</script>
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
