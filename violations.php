<?php

// ============================================================
// 1. MULAKAN SESSION & TETAPKAN TIMEZONE
// ============================================================

// Membolehkan sistem menggunakan session pengguna yang telah login.
session_start();

// Tetapkan timezone kepada waktu Malaysia.
date_default_timezone_set('Asia/Kuala_Lumpur');

// Sambungkan halaman ini dengan database.
include 'config/db.php';


// ============================================================
// 2. KESELAMATAN AKSES ADMIN
// ============================================================

// Semak sama ada pengguna mempunyai session 'role'
// dan role tersebut mestilah 'admin'.
//
// Jika pengguna bukan admin atau belum login,
// pengguna akan dihantar ke halaman login.
require_once __DIR__ . '/config/auth.php';
if (!has_role(['admin','warden','kb'])) {
    header("Location: login.php"); exit();
}


// ============================================================
// 3. AMBIL FILTER DARIPADA URL
// ============================================================

// Ambil nilai filter daripada URL menggunakan GET.
//
// type  = jenis pelanggaran
// notif = status tindakan
// week  = jenis minggu
//
// Jika tiada nilai diberikan, gunakan string kosong.
$filter_type  = $_GET['type']   ?? '';
$filter_notif = $_GET['notif']  ?? '';
$filter_week  = $_GET['week']   ?? '';
$filter_log   = (int) ($_GET['log_id'] ?? 0);  // pautan dari halaman Log Keluar


// ============================================================
// 4. BINA SYARAT FILTER UNTUK SQL
// ============================================================

// Array ini akan menyimpan semua syarat filter
// yang dipilih oleh admin.
$where = ["v.violation_type = 'LATE_IN'"];   // outing_logs yang ada pelanggaran


// ------------------------------------------------------------
// Filter berdasarkan jenis pelanggaran
// ------------------------------------------------------------

// Sistem hanya menerima dua jenis pelanggaran:
//
// LATE_IN       = Pelajar lewat balik
//
// real_escape_string() digunakan untuk membersihkan
// nilai sebelum dimasukkan ke dalam query SQL.
if ($filter_type === 'LATE_IN') $where[] = "v.violation_type = 'LATE_IN'";


// ------------------------------------------------------------
// Filter berdasarkan status tindakan
// ------------------------------------------------------------

// notified = 0 bermaksud pelanggaran belum ditindak.
if ($filter_notif === '0') $where[] = "v.notified = 0";

// notified = 1 bermaksud pelanggaran sudah ditindak.
if ($filter_notif === '1') $where[] = "v.notified = 1";


// ------------------------------------------------------------
// Filter berdasarkan jenis minggu
// ------------------------------------------------------------

// BALIK  = Minggu Balik
// OUTING = Minggu Outing
if (in_array($filter_week, ['BALIK','OUTING'])) $where[] = "v.week_type = '" . $filter_week . "'";


// ============================================================
// 5. GABUNGKAN SEMUA FILTER
// ============================================================

// Jika terdapat filter, sistem akan menambah perkataan WHERE
// dan menggabungkan semua syarat menggunakan AND.
//
// Contoh:
//
// WHERE v.week_type = 'BALIK'
// AND v.notified = 0
//
// Jika tiada filter, $where_sql akan menjadi kosong.
if ($filter_log > 0) $where[] = "v.id = " . $filter_log;

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';


// ============================================================
// 6. QUERY UTAMA REKOD PELANGGARAN
// ============================================================

// Ambil data daripada 3 table:
//
// violations   = maklumat pelanggaran
// users        = maklumat pelajar (role = student)
// outing_logs   = maklumat rekod outing
//
// JOIN digunakan untuk menggabungkan maklumat daripada
// table-table tersebut berdasarkan ID yang berkaitan.
//
// v = alias untuk table violations
// s = alias untuk table users
// ol = alias untuk table outing_logs
$q = mysqli_query($conn,
    "SELECT v.*, s.nama AS student_name, s.username AS matric_no, s.bengkel AS course
     FROM outing_logs v
     JOIN users s ON s.id = v.student_id
     $where_sql
     ORDER BY v.date DESC, v.id DESC"
);


// Kira jumlah rekod yang diperoleh daripada query.
$total = mysqli_num_rows($q);


// ============================================================
// 7. KIRA PELANGGARAN YANG BELUM DITINDAK
// ============================================================

// Kira jumlah rekod yang mempunyai notified = 0.
$pending_q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM outing_logs WHERE violation_type = 'LATE_IN' AND notified = 0");

// Ambil jumlah pelanggaran yang belum ditindak.
$pending   = mysqli_fetch_assoc($pending_q)['c'];

?>
<!DOCTYPE html>
<html lang="ms">

<head>

    <!-- Tetapan asas halaman HTML -->
    <meta charset="UTF-8">

    <!-- Pastikan halaman responsive pada telefon/tablet -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Tajuk halaman pada browser -->
    <title>Senarai Pelanggaran — SOP</title>


    <!-- ====================================================
         FONT
         ==================================================== -->

    <!-- Menggunakan font Sora dan JetBrains Mono -->
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">


    <!-- ====================================================
         ICON
         ==================================================== -->

    <!-- Library icon Tabler digunakan untuk icon sistem -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">


    <!-- CSS utama sistem -->
    <link rel="stylesheet" href="assets/style.css">


    <style>
    /* ========================================================
       STYLE UNTUK BADGE JENIS MINGGU
       ======================================================== */

    /* Style asas untuk badge BALIK dan OUTING */
    .week-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 99px;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase
    }


    /* Warna badge untuk Minggu Balik */
    .wt-balik {
        background: #fef3c7;
        color: #92400e
    }


    /* Warna badge untuk Minggu Outing */
    .wt-outing {
        background: var(--emerald-light);
        color: var(--emerald-dark)
    }


    /* ========================================================
       STYLE UNTUK BADGE PELANGGARAN
       ======================================================== */

    /* Style asas badge pelanggaran */
    .viol-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 99px;
        font-size: .7rem;
        font-weight: 600
    }


    /* Warna untuk pelanggaran Lewat Balik */
    .vb-late {
        background: #fee2e2;
        color: #991b1b
    }


    /* Warna untuk pelanggaran Keluar Awal */
    .vb-early {
        background: #fef3c7;
        color: #78350f
    }
    </style>

</head>


<body>

    <!-- ====================================================
         CONTAINER UTAMA SISTEM
         ==================================================== -->

    <div class="shell">


        <!-- ==================================================
             SIDEBAR
             ================================================== -->

        <!-- Panggil sidebar daripada fail berasingan.
             Tujuannya supaya sidebar boleh digunakan semula
             pada halaman lain. -->
        <?php include 'layout/sidebar.php'; ?>


        <!-- ==================================================
             KANDUNGAN UTAMA
             ================================================== -->

        <div class="main">


            <!-- ==================================================
                 TOPBAR
                 ================================================== -->

            <div class="topbar">

                <div class="topbar-left">

                    <div>

                        <!-- Tajuk halaman -->
                        <div class="page-title">
                            Senarai Pelanggaran
                        </div>

                        <!-- Penerangan ringkas halaman -->
                        <div class="page-sub">
                            Semua rekod pelajar yang melanggar masa outing
                        </div>

                    </div>

                </div>


                <!-- Bahagian kanan topbar -->
                <div class="topbar-right">


                    <!-- ==================================================
                         NOTIFIKASI PELANGGARAN BELUM DITINDAK
                         ================================================== -->

                    <!-- Hanya dipaparkan jika terdapat pelanggaran
                         yang belum ditindak. -->
                    <?php if ($pending > 0): ?>

                    <span class="badge badge-out">

                        <i class="ti ti-alert-triangle"></i>

                        <?= $pending ?> belum ditindak

                    </span>

                    <?php endif; ?>


                    <!-- Button untuk pergi ke halaman pengurusan minggu -->
                    <a href="admin_weeks.php" class="btn btn-sm">

                        <i class="ti ti-settings"></i>

                        Urus Minggu

                    </a>

                </div>

            </div>


            <!-- ==================================================
                 CONTENT UTAMA
                 ================================================== -->

            <div class="content">


                <!-- ==================================================
                     SUMMARY STATISTICS
                     ================================================== -->

                <div class="stats-grid fade-up" style="margin-bottom:20px;">

                    <?php

                    // --------------------------------------------------
                    // Statistik 1
                    // --------------------------------------------------
                    // Kira jumlah keseluruhan pelanggaran.
                    $s1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM outing_logs WHERE violation_type = 'LATE_IN'"));


                    // --------------------------------------------------
                    // Statistik 2
                    // --------------------------------------------------
                    // Kira jumlah pelanggaran yang belum ditindak.
                    $s2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM outing_logs WHERE violation_type = 'LATE_IN' AND notified=0"));


                    // --------------------------------------------------
                    // Statistik 3
                    // --------------------------------------------------
                    // Kira jumlah kes Lewat Balik.
                    $s3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM outing_logs WHERE violation_type='LATE_IN'"));

                    ?>


                    <!-- Kad jumlah keseluruhan pelanggaran -->
                    <div class="stat-card sc-red">

                        <div class="stat-icon-wrap">
                            <i class="ti ti-alert-circle"></i>
                        </div>

                        <div class="stat-label">
                            Jumlah Pelanggaran
                        </div>

                        <!-- Paparkan jumlah daripada database -->
                        <div class="stat-value">
                            <?= $s1['c'] ?>
                        </div>

                    </div>


                    <!-- Kad pelanggaran belum ditindak -->
                    <div class="stat-card sc-amber">

                        <div class="stat-icon-wrap">
                            <i class="ti ti-clock-exclamation"></i>
                        </div>

                        <div class="stat-label">
                            Belum Ditindak
                        </div>

                        <div class="stat-value">
                            <?= $s2['c'] ?>
                        </div>

                    </div>


                    <!-- Kad jumlah Lewat Balik -->
                    <div class="stat-card sc-red">

                        <div class="stat-icon-wrap">
                            <i class="ti ti-door-enter"></i>
                        </div>

                        <div class="stat-label">
                            Lewat Balik
                        </div>

                        <div class="stat-value">
                            <?= $s3['c'] ?>
                        </div>

                    </div>

                </div>

                <!-- FILTER -->
                <!-- Form menggunakan GET kerana filter dihantar
                     melalui URL. -->
                <form method="GET" class="card fade-up delay-1" style="padding:16px 18px; margin-bottom:20px;">

                    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">

                        <!-- FILTER JENIS MINGGU -->
                        <div class="form-group" style="margin:0; flex:1; min-width:140px;">

                            <label class="form-label">
                                Jenis Minggu
                            </label>

                            <select name="week" class="form-input">

                                <!-- Paparkan semua rekod -->
                                <option value="">
                                    Semua
                                </option>

                                <!-- Pilihan Minggu Balik -->
                                <option value="BALIK" <?= $filter_week==='BALIK'?'selected':'' ?>>
                                    Minggu Balik
                                </option>

                                <!-- Pilihan Minggu Outing -->
                                <option value="OUTING" <?= $filter_week==='OUTING'?'selected':'' ?>>
                                    Minggu Outing
                                </option>

                            </select>

                        </div>

                        <!-- Filter Jenis Pelanggaran -->
                        <div class="form-group" style="margin:0; flex:1; min-width:140px;">

                            <label class="form-label">
                                Jenis Pelanggaran
                            </label>

                            <select name="type" class="form-input">

                                <option value="">
                                    Semua
                                </option>

                                <!-- Filter Lewat Balik -->
                                <option value="LATE_IN" <?= $filter_type==='LATE_IN'?'selected':'' ?>>
                                    Lewat Balik
                                </option>

                            </select>

                        </div>

                        <!-- Filter Status Tindakan -->
                        <div class="form-group" style="margin:0; flex:1; min-width:140px;">

                            <label class="form-label">
                                Status Tindakan
                            </label>

                            <select name="notif" class="form-input">

                                <option value="">
                                    Semua
                                </option>

                                <!-- Pelanggaran belum ditindak -->
                                <option value="0" <?= $filter_notif==='0'?'selected':'' ?>>
                                    Tiada Tindakan
                                </option>

                                <!-- Pelanggaran sudah ditindak -->
                                <option value="1" <?= $filter_notif==='1'?'selected':'' ?>>
                                    Sudah Ditindak
                                </option>

                            </select>

                        </div>


                        <!-- Button untuk menjalankan filter -->
                        <button type="submit" class="btn btn-emerald" style="height:42px;">

                            <i class="ti ti-filter"></i>

                            Tapis

                        </button>


                        <!-- Button untuk membuang semua filter -->
                        <a href="violations.php" class="btn" style="height:42px;">

                            <i class="ti ti-x"></i>

                            Reset

                        </a>

                    </div>

                </form>

                <!-- TABLE REKOD PELANGGARAN -->
                <div class="fade-up delay-2">


                    <!-- Tajuk section -->
                    <div class="section-header">

                        <div>

                            <div class="section-title">
                                Rekod Pelanggaran
                            </div>

                            <!-- Paparkan jumlah rekod selepas filter -->
                            <div class="section-sub">
                                <?= $total ?> rekod dijumpai
                            </div>

                        </div>

                    </div>


                    <!-- Card yang mengandungi table -->
                    <div class="card">

                        <div class="table-wrap">

                            <table>

                                <!-- TAJUK TABLE -->
                                <thead>

                                    <tr>

                                        <th>#</th>

                                        <th>Pelajar</th>

                                        <th>Tarikh</th>

                                        <th>Minggu</th>

                                        <th>Pelanggaran</th>

                                        <th>Dijangka</th>

                                        <th>Sebenar</th>

                                        <th>Lewat</th>

                                        <th>Tindakan</th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <!-- SEMAK JIKA TIADA REKOD -->
                                    <?php if ($total === 0): ?>

                                    <!-- Jika tiada rekod, paparkan mesej -->
                                    <tr>

                                        <td colspan="9" class="td-empty">

                                            <i class="ti ti-shield-check"></i>

                                            Tiada pelanggaran ditemui

                                        </td>

                                    </tr>


                                    <?php else: ?>

                                    <!-- LOOP SEMUA REKOD -->
                                    <?php $i = 1; while ($v = mysqli_fetch_assoc($q)): ?>


                                    <tr>


                                        <!-- Nombor rekod -->
                                        <td class="muted t-xs">
                                            <?= $i++ ?>
                                        </td>

                                        <!-- MAKLUMAT PELAJAR -->
                                        <td>

                                            <!-- Nama pelajar -->
                                            <strong>
                                                <?= htmlspecialchars($v['student_name']) ?>
                                            </strong>

                                            <!-- Nombor matrik -->
                                            <div class="t-xs muted mono">
                                                <?= htmlspecialchars($v['matric_no']) ?>
                                            </div>


                                            <!-- Kursus / bengkel -->
                                            <?php if ($v['course']): ?>

                                            <div class="t-xs muted">

                                                <?= htmlspecialchars($v['course']) ?>

                                            </div>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Tarikh outing -->
                                        <td>

                                            <span class="mono t-xs">

                                                <?= htmlspecialchars($v['date']) ?>

                                            </span>
                                            <div class="t-xs">
                                                <a href="logs/outing_logs.php?date=<?= urlencode($v['date']) ?>">Log #<?= (int)$v['id'] ?></a>
                                            </div>

                                        </td>

                                        <!-- JENIS MINGGU -->
                                        <td>

                                            <!-- Jika jenis minggu ialah BALIK -->
                                            <?php if ($v['week_type'] === 'BALIK'): ?>

                                            <span class="week-type-badge wt-balik">

                                                <i class="ti ti-home"></i>

                                                Balik

                                            </span>


                                            <!-- Jika bukan BALIK, ia dianggap OUTING -->
                                            <?php else: ?>

                                            <span class="week-type-badge wt-outing">

                                                <i class="ti ti-walk"></i>

                                                Outing

                                            </span>

                                            <?php endif; ?>

                                        </td>

                                        <!-- JENIS PELANGGARAN -->
                                        <td>

                                            <!-- Jika jenis pelanggaran ialah LATE_IN -->
                                            

                                            <span class="viol-badge vb-late">

                                                <i class="ti ti-clock-exclamation"></i>

                                                Lewat Balik

                                            </span>

                                        </td>

                                        <!-- MASA DIJANGKA -->
                                        <td class="mono t-xs">

                                            <!-- substr mengambil 5 aksara pertama.
                                                 Contoh 22:00:00 menjadi 22:00 -->
                                            <?= substr($v['expected_time'],0,5) ?>

                                        </td>

                                        <!-- MASA SEBENAR -->

                                        <td class="mono t-xs" style="color:var(--red);font-weight:600;">

                                            <!-- Masa sebenar pelajar melakukan
                                                 check-in / check-out -->
                                            <?= substr($v['actual_time'],0,5) ?>

                                        </td>

                                        <!-- JUMLAH MINIT LEWAT -->
                                        <td>

                                            <!-- Jika minutes_late lebih daripada 0,
                                                 paparkan jumlah minit lewat -->
                                            <?php if ($v['minutes_late'] > 0): ?>

                                            <span style="color:var(--red);font-weight:600;">

                                                +<?= $v['minutes_late'] ?> min

                                            </span>


                                            <!-- Jika tiada kelewatan -->
                                            <?php else: ?>

                                            <span class="muted">
                                                —
                                            </span>

                                            <?php endif; ?>

                                        </td>

                                        <!-- STATUS TINDAKAN -->

                                        <td>


                                            <!-- Jika notified = 1,
                                                 pelanggaran sudah ditindak -->
                                            <?php if ($v['notified']): ?>

                                            <span class="badge badge-in"
                                                title="<?= htmlspecialchars($v['action_taken']??'') ?>">

                                                <i class="ti ti-check"></i>

                                                Ditindak

                                            </span>


                                            <!-- Paparkan tindakan yang telah diambil -->
                                            <div class="t-xs muted" style="margin-top:3px;">

                                                <?= htmlspecialchars($v['action_taken']??'') ?>

                                            </div>


                                            <!-- Jika notified = 0,
                                                 pelanggaran masih belum ditindak -->
                                            <?php else: ?>

                                            <span class="badge badge-out">

                                                <i class="ti ti-clock"></i>

                                                Tiada Tindakan

                                            </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>


                                    <!-- Tamat loop rekod -->
                                    <?php endwhile; ?>


                                    <!-- Tamat condition tiada rekod -->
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