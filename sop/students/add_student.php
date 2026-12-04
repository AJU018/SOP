<?php
session_start();
include '../config/db.php';

require_once __DIR__ . '/../config/auth.php';
if (!has_role(['admin'])) {
    header("Location: ../login.php");
    exit();
}

$success = '';
$error   = '';

if (isset($_POST['save'])) {
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $bengkel  = trim($_POST['bengkel']);
    $ndp      = trim($_POST['ndp']);
    $jantina  = $_POST['jantina'] === 'P' ? 'P' : 'L';
    $no_bilik = trim($_POST['no_bilik']);
    $password = trim($_POST['password'] ?? $username);

    if ($name === '' || $username === '' || $bengkel === '') {
        $error = "Medan Nama, No. Kad Pengenalan dan Bengkel wajib diisi.";
    } else {
        $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $chk->bind_param("s", $username);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error = "No. Kad Pengenalan sudah wujud dalam sistem.";
        } else {
            $hashed = password_hash($password !== '' ? $password : $username, PASSWORD_BCRYPT);
            $conn->begin_transaction();
            try {
                // Satu rekod dalam `users` (role: student) — akaun + profil pelajar
                // ndp & no_bilik: NULL jika kosong (ndp ada UNIQUE key)
                $ndp_db      = $ndp !== ''      ? $ndp      : null;
                $no_bilik_db = $no_bilik !== '' ? $no_bilik : null;
                $stmt = $conn->prepare(
                    "INSERT INTO users (username, nama, password, role, bengkel, ndp, jantina, no_bilik)
                     VALUES (?, ?, ?, 'student', ?, ?, ?, ?)"
                );
                $stmt->bind_param("sssssss", $username, $name, $hashed, $bengkel, $ndp_db, $jantina, $no_bilik_db);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                $error = "Gagal menambah pelajar. Sila cuba lagi.";
            }
            if ($error === '') {
                $success = "Pelajar berjaya ditambah ke dalam sistem.";
                $_POST = [];
            }
        }
        $chk->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pelajar — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
    .gender-toggle { display:flex; gap:10px; }
    .gender-option { flex:1; }
    .gender-option input[type=radio] { display:none; }
    .gender-option label {
        display:flex; align-items:center; justify-content:center; gap:8px;
        padding:10px 14px; border-radius:var(--r); border:2px solid var(--border);
        cursor:pointer; font-size:.875rem; font-weight:500; transition:all .15s;
        color:var(--muted);
    }
    .gender-option input:checked + label.lbl-l {
        border-color:#3b82f6; background:#eff6ff; color:#1d4ed8;
    }
    .gender-option input:checked + label.lbl-p {
        border-color:#ec4899; background:#fdf2f8; color:#be185d;
    }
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
                    <a href="list_student.php">Senarai Pelajar</a>
                    <i class="ti ti-chevron-right"></i>
                    <span>Tambah Pelajar</span>
                </div>
            </div>
            <div class="topbar-right">
                <a href="list_student.php" class="btn btn-sm">
                    <i class="ti ti-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="content">
            <div style="max-width: 580px;">

                <div class="section-header fade-up">
                    <div>
                        <div class="section-title">Tambah Pelajar Baru</div>
                        <div class="section-sub">Daftarkan pelajar ke dalam sistem</div>
                    </div>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-ok fade-up">
                    <i class="ti ti-circle-check"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
                <?php endif; ?>
                <?php if ($error): ?>
                <div class="alert alert-err fade-up">
                    <i class="ti ti-alert-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <div class="card fade-up delay-1">
                    <div class="card-header">
                        <div>
                            <div class="card-title">Maklumat Pelajar</div>
                            <div class="card-sub">Medan bertanda * wajib diisi</div>
                        </div>
                        <div style="width:40px;height:40px;border-radius:var(--r);background:var(--emerald-light);color:var(--emerald);display:flex;align-items:center;justify-content:center;font-size:1.125rem;">
                            <i class="ti ti-user-plus"></i>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST">

                            <!-- Nama -->
                            <div class="form-group">
                                <label class="form-label">Nama Penuh *</label>
                                <div class="input-wrap">
                                    <i class="ti ti-user input-icon"></i>
                                    <input type="text" name="name" class="form-input"
                                           placeholder="cth: Ahmad bin Ali"
                                           value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"
                                           required>
                                </div>
                            </div>

                            <!-- Jantina -->
                            <div class="form-group">
                                <label class="form-label">Jantina *</label>
                                <div class="gender-toggle">
                                    <div class="gender-option">
                                        <input type="radio" name="jantina" id="jantina_l" value="L"
                                               <?= (($_POST['jantina'] ?? 'L') === 'L') ? 'checked' : '' ?>>
                                        <label for="jantina_l" class="lbl-l">
                                            <i class="ti ti-mars"></i> Lelaki
                                        </label>
                                    </div>
                                    <div class="gender-option">
                                        <input type="radio" name="jantina" id="jantina_p" value="P"
                                               <?= (($_POST['jantina'] ?? '') === 'P') ? 'checked' : '' ?>>
                                        <label for="jantina_p" class="lbl-p">
                                            <i class="ti ti-venus"></i> Perempuan
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- No. KP & No. Bilik -->
                            <div class="form-2col">
                                <div class="form-group">
                                    <label class="form-label">No. Kad Pengenalan *</label>
                                    <div class="input-wrap">
                                        <i class="ti ti-id-badge input-icon"></i>
                                        <input type="text" name="username" class="form-input mono"
                                               placeholder="cth: 051112100445"
                                               value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                                               required style="font-size:.875rem;">
                                    </div>
                                    <div class="t-xs muted mt-2">Digunakan sebagai kata laluan awal.</div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">No. Bilik Asrama</label>
                                    <div class="input-wrap">
                                        <i class="ti ti-door input-icon"></i>
                                        <input type="text" name="no_bilik" class="form-input mono"
                                               placeholder="cth: A-103"
                                               value="<?= isset($_POST['no_bilik']) ? htmlspecialchars($_POST['no_bilik']) : '' ?>"
                                               style="font-size:.875rem;">
                                    </div>
                                </div>
                            </div>

                            <!-- No. Kad Pelajar & Bengkel -->
                            <div class="form-2col">
                                <div class="form-group">
                                    <label class="form-label">No. Kad Pelajar (NDP)</label>
                                    <div class="input-wrap">
                                        <i class="ti ti-card-boards input-icon"></i>
                                        <input type="text" name="ndp" class="form-input mono"
                                               placeholder="cth: 23225177"
                                               value="<?= isset($_POST['ndp']) ? htmlspecialchars($_POST['ndp']) : '' ?>"
                                               style="font-size:.875rem;">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Bengkel *</label>
                                    <div class="input-wrap">
                                        <i class="ti ti-tool input-icon"></i>
                                        <input type="text" name="bengkel" class="form-input"
                                               placeholder="cth: DIPA"
                                               value="<?= isset($_POST['bengkel']) ? htmlspecialchars($_POST['bengkel']) : '' ?>"
                                               required>
                                    </div>
                                </div>
                            </div>

                            <div class="divider"></div>

                            <div class="flex gap-3">
                                <button type="submit" name="save" class="btn btn-emerald" style="flex:1;justify-content:center;padding:11px;">
                                    <i class="ti ti-device-floppy"></i> Simpan Pelajar
                                </button>
                                <a href="list_student.php" class="btn" style="padding:11px 18px;">Batal</a>
                            </div>

                        </form>
                    </div>
                </div>

                <?php if ($success): ?>
                <div class="card fade-up mt-4" style="border-color:var(--emerald);background:var(--emerald-light);">
                    <div class="card-body flex items-center gap-3">
                        <i class="ti ti-check" style="color:var(--emerald);font-size:1.25rem;"></i>
                        <div>
                            <div class="fw-6 t-sm" style="color:var(--emerald-dark);">Pelajar berjaya didaftarkan</div>
                            <div class="t-xs muted mt-2">
                                <a href="add_student.php" class="fw-5" style="color:var(--emerald);">+ Tambah pelajar lagi</a>
                                &nbsp;&middot;&nbsp;
                                <a href="list_student.php" class="fw-5" style="color:var(--emerald);">Lihat senarai</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>
</body>
</html>
