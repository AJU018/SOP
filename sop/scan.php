<?php
session_start();
require_once __DIR__ . '/config/auth.php';
if (!has_role(['guard','warden','admin'])) {
    header("Location: login.php");
    exit();
}
include 'config/db.php';
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <style>
    #qr-reader {
        border: none !important;
        padding: 0 !important;
        width: 100% !important;
    }

    #qr-reader video {
        border-radius: 12px !important;
        width: 100% !important;
        object-fit: cover;
    }

    #qr-reader__scan_region {
        border-radius: 12px;
        overflow: hidden;
        background: #000;
    }

    #qr-reader__scan_region img {
        display: none !important;
    }

    #qr-reader__dashboard {
        display: none !important;
    }

    #qr-reader__status_span {
        display: none !important;
    }

    #qr-reader__header_message {
        display: none !important;
    }

    .cam-error {
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 40px 24px;
        text-align: center;
        min-height: 220px;
        color: rgba(255, 255, 255, 0.5);
    }

    .cam-error i {
        font-size: 2.5rem;
        opacity: 0.4;
    }

    .cam-error p {
        font-size: 0.8125rem;
        line-height: 1.5;
    }

    .cam-error .err-code {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.7rem;
        background: rgba(255, 255, 255, 0.08);
        padding: 4px 10px;
        border-radius: 6px;
        color: rgba(255, 255, 255, 0.35);
    }

    .cam-retry-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        background: rgba(5, 150, 105, 0.2);
        color: #34d399;
        border: 1px solid rgba(5, 150, 105, 0.3);
        font-size: 0.8125rem;
        font-family: 'Sora', sans-serif;
        font-weight: 500;
        cursor: pointer;
        transition: all .15s;
        margin-top: 4px;
    }

    .cam-retry-btn:hover {
        background: rgba(5, 150, 105, 0.35);
    }

    .cam-loading {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 40px 24px;
        min-height: 220px;
        color: rgba(255, 255, 255, 0.4);
        font-size: 0.8125rem;
    }

    .cam-spinner {
        width: 32px;
        height: 32px;
        border: 2px solid rgba(255, 255, 255, 0.1);
        border-top-color: #34d399;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .scan-overlay {
        position: relative;
        width: 100%;
        max-width: 360px;
        margin: 0 auto;
    }

    .scan-overlay::before,
    .scan-overlay::after {
        content: '';
        position: absolute;
        width: 24px;
        height: 24px;
        z-index: 10;
        pointer-events: none;
    }

    .cam-status-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px;
        background: rgba(255, 255, 255, 0.04);
        border-top: 1px solid rgba(255, 255, 255, 0.06);
    }

    .cam-status-bar .status-text {
        font-size: 0.6875rem;
        color: rgba(255, 255, 255, 0.35);
        font-family: 'JetBrains Mono', monospace;
    }

    .cam-status-bar .status-live {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.6875rem;
        color: #34d399;
        font-weight: 600;
    }

    .cam-status-bar .status-dot {
        width: 5px;
        height: 5px;
        background: #34d399;
        border-radius: 50%;
        animation: pulse 1.8s ease-in-out infinite;
    }

    .cam-status-bar .status-dot.inactive {
        background: rgba(255, 255, 255, 0.2);
        animation: none;
    }

    .scan-result {
        padding: 16px 20px;
        border-radius: var(--r-lg);
        text-align: center;
        font-size: 1rem;
        font-weight: 600;
        display: none;
        margin-bottom: 16px;
    }

    .scan-result.show {
        display: block;
        animation: fadeUp .25s ease;
    }

    .scan-result.ok {
        background: #d1fae5;
        color: #064e3b;
    }

    .scan-result.err {
        background: var(--red-light);
        color: #991b1b;
    }

    .scan-result.late {
        background: #fef3c7;
        color: #78350f;
        border: 2px solid #fcd34d;
    }

    .scan-result.violation {
        background: var(--red-light);
        color: #991b1b;
        border: 2px solid #fca5a5;
    }

    .week-pill {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 99px;
        font-size: .7rem;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .wp-balik {
        background: #fef3c7;
        color: #92400e;
    }

    .wp-outing {
        background: #d1fae5;
        color: #065f46;
    }
    </style>
</head>

<body>
    <div class="shell">

        <?php include 'layout/sidebar.php'; ?>

        <div class="main">

            <div class="topbar">
                <div class="topbar-left">
                    <div class="breadcrumb">
                        <a href="index.php">Dashboard</a>
                        <i class="ti ti-chevron-right"></i>
                        <span>Scan QR</span>
                    </div>
                </div>
                <div class="topbar-right" id="live-status">
                    <div class="live-pill" id="live-pill">
                        <span class="live-dot" id="live-dot"></span>
                        <span id="live-text">Memulakan kamera...</span>
                    </div>
                    <button type="button" id="sound-btn" onclick="Sound.toggle()"
                        style="border:1px solid var(--border);background:var(--white);border-radius:99px;padding:5px 12px;font-size:.75rem;cursor:pointer;display:flex;align-items:center;gap:6px;">
                        <i class="ti ti-volume" id="sound-icon"></i> <span id="sound-text">Bunyi: Hidup</span>
                    </button>
                </div>
            </div>

            <div class="content">
                <div class="scan-wrap">

                    <div class="section-header fade-up">
                        <div>
                            <div class="section-title">Imbas Kad Pelajar</div>
                            <div class="section-sub">Arahkan kamera ke QR Kod pelajar</div>
                        </div>
                    </div>

                    <div id="scan-result" class="scan-result"></div>

                    <div class="card fade-up delay-1 mb-4" style="overflow:hidden;">
                        <div style="background:var(--ink); padding:20px 20px 0;">

                            <div class="cam-loading" id="cam-loading">
                                <div class="cam-spinner"></div>
                                <p>Meminta akses kamera...</p>
                            </div>

                            <div class="cam-error" id="cam-error">
                                <i class="ti ti-camera-off"></i>
                                <p id="cam-error-msg">Kamera tidak dapat diakses</p>
                                <span class="err-code" id="cam-error-code"></span>
                                <button class="cam-retry-btn" onclick="retryCamera()">
                                    <i class="ti ti-refresh"></i> Cuba Semula
                                </button>
                            </div>

                            <div class="scan-overlay" id="scan-container" style="display:none;">
                                <div id="qr-reader"></div>
                            </div>

                        </div>

                        <div class="cam-status-bar">
                            <span class="status-text" id="status-text">Menunggu...</span>
                            <span class="status-live" id="status-live">
                                <span class="status-dot inactive" id="status-dot"></span>
                                <span id="status-live-text">—</span>
                            </span>
                        </div>

                        <div class="card-body text-center" style="padding:12px 18px;">
                            <p class="t-sm muted">Pastikan QR Kod dalam kawasan imbasan dan tidak terlindung.</p>
                        </div>
                    </div>

                    <div class="card fade-up delay-2">
                        <div class="card-header">
                            <div class="card-title">Rekod Imbasan Sesi Ini</div>
                            <span class="badge badge-info" id="scan-count">0 imbasan</span>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Masa</th>
                                        <th>ID Pelajar</th>
                                        <th>Nama Pelajar</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody id="scan-log">
                                    <tr>
                                        <td colspan="4" class="td-empty">
                                            <i class="ti ti-scan"></i>
                                            Belum ada imbasan dalam sesi ini
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
    let scannerInstance = null;
    let cooldown = false;
    let scanCount = 0;
    let cameraActive = false;

    // ── Bunyi amaran (Web Audio, tiada fail audio diperlukan) ──
    const Sound = {
        ctx: null,
        master: null,
        enabled: true,
        MASTER_VOL: 6,   // <-- KUATKAN / PERLAHANKAN di sini (1 = asal, 6 = sangat kuat, 10 = maksimum)
        unlock() {
            if (!this.ctx) {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (!AC) return;
                this.ctx = new AC();
                // Master gain + compressor: boleh kuatkan bunyi tanpa pecah/herot
                this.master = this.ctx.createGain();
                this.master.gain.value = this.MASTER_VOL;
                const comp = this.ctx.createDynamicsCompressor();
                comp.threshold.value = -30;
                comp.knee.value = 10;
                comp.ratio.value = 20;
                comp.attack.value = 0.003;
                comp.release.value = 0.1;
                this.master.connect(comp);
                comp.connect(this.ctx.destination);
            }
            if (this.ctx.state === 'suspended') this.ctx.resume();
        },
        tone(freq, start, dur, type, vol) {
            const t0 = this.ctx.currentTime + start;
            // 2 lapisan (nada asal + sedikit tersasar) => lebih tebal & kuat
            [freq, freq * 1.01].forEach(f => {
                const o = this.ctx.createOscillator();
                const g = this.ctx.createGain();
                o.type = type; o.frequency.value = f;
                g.gain.setValueAtTime(vol, t0);
                g.gain.setValueAtTime(vol, t0 + dur * 0.85);
                g.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
                o.connect(g); g.connect(this.master);
                o.start(t0);
                o.stop(t0 + dur + 0.02);
            });
        },
        play(status) {
            if (!this.enabled) return;
            this.unlock();
            if (!this.ctx) return;
            if (status === 'in' || status === 'out') {                 // OK: beep jelas 2 nada
                this.tone(2200, 0,    0.2,  'square', 0.9);
                this.tone(3000, 0.22, 0.35, 'square', 0.9);
                if (navigator.vibrate) navigator.vibrate(120);
            } else if (status === 'late' || status === 'violation') {  // amaran: 3 bip
                this.tone(1500, 0,    0.3, 'square', 1.0);
                this.tone(1500, 0.38, 0.3, 'square', 1.0);
                this.tone(1500, 0.76, 0.3, 'square', 1.0);
                if (navigator.vibrate) navigator.vibrate([200, 100, 200, 100, 200]);
            } else {                                                   // ralat / QR palsu
                this.tone(300, 0, 1.0, 'sawtooth', 1.0);
                if (navigator.vibrate) navigator.vibrate(500);
            }
        },
        toggle() {
            this.enabled = !this.enabled;
            document.getElementById('sound-text').textContent = this.enabled ? 'Bunyi: Hidup' : 'Bunyi: Senyap';
            document.getElementById('sound-icon').className = this.enabled ? 'ti ti-volume' : 'ti ti-volume-off';
            if (this.enabled) { this.unlock(); this.play('in'); }
        }
    };
    // Pelayar hanya benarkan bunyi selepas sentuhan pertama
    ['pointerdown', 'keydown'].forEach(ev =>
        document.addEventListener(ev, () => Sound.unlock(), { once: true }));

    // ── Tangkap gambar daripada video kamera semasa imbasan ──
    function capturePhoto() {
        try {
            const v = document.querySelector('#qr-reader video');
            if (!v || !v.videoWidth) return '';
            const w = Math.min(480, v.videoWidth);
            const h = Math.round(v.videoHeight * (w / v.videoWidth));
            const c = document.createElement('canvas');
            c.width = w; c.height = h;
            c.getContext('2d').drawImage(v, 0, 0, w, h);
            return c.toDataURL('image/jpeg', 0.7);
        } catch (e) { return ''; }
    }

    function showLoading() {
        document.getElementById('cam-loading').style.display = 'flex';
        document.getElementById('cam-error').style.display = 'none';
        document.getElementById('scan-container').style.display = 'none';
        setStatusBar('Meminta akses kamera...', false);
    }

    function showError(message, code) {
        document.getElementById('cam-loading').style.display = 'none';
        document.getElementById('cam-error').style.display = 'flex';
        document.getElementById('scan-container').style.display = 'none';
        document.getElementById('cam-error-msg').textContent = message;
        document.getElementById('cam-error-code').textContent = code || '';

        const pill = document.getElementById('live-pill');
        pill.style.background = 'var(--red-light)';
        pill.style.color = 'var(--red)';
        document.getElementById('live-dot').style.background = 'var(--red)';
        document.getElementById('live-dot').style.animation = 'none';
        document.getElementById('live-text').textContent = 'Kamera tidak aktif';

        setStatusBar('Ralat kamera', false);
    }

    function showScanner() {
        document.getElementById('cam-loading').style.display = 'none';
        document.getElementById('cam-error').style.display = 'none';
        document.getElementById('scan-container').style.display = 'block';
        cameraActive = true;

        const pill = document.getElementById('live-pill');
        pill.style.background = '';
        pill.style.color = '';
        document.getElementById('live-dot').style.background = '';
        document.getElementById('live-dot').style.animation = '';
        document.getElementById('live-text').textContent = 'Kamera aktif';

        setStatusBar('Sedia untuk imbasan', true);
    }

    function setStatusBar(text, active) {
        document.getElementById('status-text').textContent = text;
        const dot = document.getElementById('status-dot');
        const liveText = document.getElementById('status-live-text');
        if (active) {
            dot.classList.remove('inactive');
            liveText.textContent = 'LIVE';
        } else {
            dot.classList.add('inactive');
            liveText.textContent = '—';
        }
    }

    function onScanSuccess(decodedText) {
        if (cooldown) return;
        cooldown = true;

        const resultEl = document.getElementById('scan-result');
        const photo = capturePhoto();   // ambil gambar TERUS semasa imbasan
        setStatusBar('Memproses...', true);

        fetch("process_scan.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "token=" + encodeURIComponent(decodedText) +
                      "&photo=" + encodeURIComponent(photo)
            })
            .then(res => res.json())
            .then(data => {
                // Bina kandungan result
                let weekPill = '';
                if (data.week_type && data.week_type !== 'BIASA') {
                    const wpClass = data.week_type === 'BALIK' ? 'wp-balik' : 'wp-outing';
                    const wpLabel = data.week_type === 'BALIK' ? '🏠 Minggu Balik' : '🚶 Minggu Outing';
                    weekPill = '<div><span class="week-pill ' + wpClass + '">' + wpLabel + '</span></div>';
                }
                // Info jantina + bilik
                let infoRow = '';
                if (data.jantina) {
                    const isP = data.jantina === 'P';
                    const jLbl = isP ? '\u2640 Perempuan' : '\u2642 Lelaki';
                    const jClr = isP ? '#be185d' : '#2563eb';
                    const bilik = data.no_bilik ? ' &nbsp;&middot;&nbsp; Bilik <strong>' + data.no_bilik +
                        '</strong>' : '';
                    infoRow = '<div style="font-size:.75rem;margin-top:4px;opacity:.85;"><span style="color:' +
                        jClr + ';font-weight:600;">' + jLbl + '</span>' + bilik + '</div>';
                }
                let photo = data.avatar ? '<img src="' + data.avatar + '" style="width:120px;height:120px;border-radius:50%;object-fit:cover;margin-bottom:8px;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.2);">' : '';
                let nm = data.name ? '<div style="font-weight:700;">' + data.name + '</div>' : '';
                resultEl.innerHTML = photo + nm + weekPill + '<div>' + data.message + '</div>' + infoRow;

                // Tentukan CSS class
                let resClass = 'ok';
                if (data.status === 'late') resClass = 'late';
                if (data.status === 'violation') resClass = 'violation';
                if (data.status === 'error') resClass = 'err';
                resultEl.className = 'scan-result show ' + resClass;
                Sound.play(data.status);

                // Hantar nama sekali
                addToLog(String(decodedText).split('.')[0], data.status, data.name || '—');   // papar ID pelajar sahaja, bukan token penuh
                setStatusBar('Sedia untuk imbasan', true);

                setTimeout(() => {
                    resultEl.className = 'scan-result';
                    cooldown = false;
                }, 3000);
            })
            .catch(err => {
                resultEl.textContent = 'Ralat sambungan. Cuba lagi.';
                resultEl.className = 'scan-result show err';
                Sound.play('error');
                setStatusBar('Ralat sambungan', true);
                console.error('Scan fetch error:', err);

                setTimeout(() => {
                    resultEl.className = 'scan-result';
                    cooldown = false;
                    setStatusBar('Sedia untuk imbasan', true);
                }, 3000);
            });
    }

    function addToLog(studentId, status, studentName) {
        scanCount++;
        document.getElementById('scan-count').textContent = scanCount + ' imbasan';

        const tbody = document.getElementById('scan-log');
        const emptyRow = tbody.querySelector('.td-empty');
        if (emptyRow) emptyRow.closest('tr').remove();

        const now = new Date();
        const time = now.toTimeString().slice(0, 5);

        const tr = document.createElement('tr');

        // Masa
        const tdTime = document.createElement('td');
        const timeSpan = document.createElement('span');
        timeSpan.className = 'mono t-xs';
        timeSpan.textContent = time;
        tdTime.appendChild(timeSpan);

        // ID Pelajar
        const tdId = document.createElement('td');
        const idSpan = document.createElement('span');
        idSpan.className = 'mono';
        idSpan.textContent = studentId;
        tdId.appendChild(idSpan);

        // Nama Pelajar
        const tdName = document.createElement('td');
        const nameSpan = document.createElement('span');
        nameSpan.className = 'fw-5';
        nameSpan.textContent = studentName;
        tdName.appendChild(nameSpan);

        // Badge
        const tdBadge = document.createElement('td');
        const badge = document.createElement('span');

        if (status === 'in') {
            badge.className = 'badge badge-in';
            badge.innerHTML = '<i class="ti ti-check"></i> Masuk';
        } else if (status === 'out') {
            badge.className = 'badge badge-out';
            badge.innerHTML = '<i class="ti ti-arrow-right"></i> Keluar';
        } else {
            badge.className = 'badge';
            badge.style.cssText = 'background:var(--red-light);color:var(--red);';
            badge.textContent = 'Ralat';
        }

        tdBadge.appendChild(badge);
        tr.appendChild(tdTime);
        tr.appendChild(tdId);
        tr.appendChild(tdName);
        tr.appendChild(tdBadge);

        tbody.insertBefore(tr, tbody.firstChild);
    }

    function startCamera() {
        showLoading();

        if (scannerInstance) {
            scannerInstance.stop().catch(() => {});
            scannerInstance = null;
        }

        scannerInstance = new Html5Qrcode("qr-reader");

        const config = {
            fps: 10,
            qrbox: {
                width: 250,
                height: 250
            },
            aspectRatio: 1.0,
            disableFlip: false,
        };

        Html5Qrcode.getCameras()
            .then(cameras => {
                if (!cameras || cameras.length === 0) {
                    throw {
                        name: 'NotFoundError',
                        message: 'Tiada kamera dikesan pada peranti ini.'
                    };
                }

                const backCamera = cameras.find(c =>
                    c.label.toLowerCase().includes('back') ||
                    c.label.toLowerCase().includes('environment') ||
                    c.label.toLowerCase().includes('rear')
                );
                const selectedCamera = backCamera || cameras[0];

                return scannerInstance.start(
                    selectedCamera.id,
                    config,
                    onScanSuccess,
                    () => {}
                );
            })
            .then(() => {
                showScanner();
            })
            .catch(err => {
                console.error('Camera error:', err);
                let userMsg = 'Kamera tidak dapat diakses.';
                let errCode = err.name || 'UnknownError';

                if (err.name === 'NotAllowedError' || (err.message && err.message.includes('Permission'))) {
                    userMsg = 'Kebenaran kamera ditolak. Sila benarkan akses kamera dalam tetapan pelayar.';
                    errCode = 'NotAllowedError';
                } else if (err.name === 'NotFoundError' || (err.message && err.message.includes('Tiada kamera'))) {
                    userMsg = 'Tiada kamera dikesan pada peranti ini.';
                    errCode = 'NotFoundError';
                } else if (err.name === 'NotReadableError') {
                    userMsg = 'Kamera sedang digunakan oleh aplikasi lain.';
                    errCode = 'NotReadableError';
                } else if (err.name === 'OverconstrainedError') {
                    userMsg = 'Kamera tidak menyokong tetapan yang diperlukan.';
                    errCode = 'OverconstrainedError';
                }

                showError(userMsg, errCode);
            });
    }

    function retryCamera() {
        startCamera();
    }

    window.addEventListener('load', () => {
        if (typeof Html5Qrcode === 'undefined') {
            showError(
                'Library pengimbas tidak berjaya dimuatkan. Semak sambungan internet anda.',
                'LibraryLoadError'
            );
            return;
        }
        startCamera();
    });

    window.addEventListener('beforeunload', () => {
        if (scannerInstance) {
            scannerInstance.stop().catch(() => {});
        }
    });
    </script>

</body>

</html>