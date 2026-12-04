<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'config/db.php';
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Masuk — SOP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
    .auth-page {
        padding: 0;
        display: flex;
        place-items: unset;
        align-items: stretch;
        overflow-x: hidden;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    .auth-page::before,
    .auth-page::after {
        display: none;
    }

    .auth-panel-form {
        width: 55%;
        min-height: 100vh;
        min-height: 100dvh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 48px 40px;
        background: var(--white);
        position: relative;
        z-index: 1;
    }

    .auth-inner {
        width: 100%;
        max-width: 400px;
        animation: fadeUp .4s ease;
    }

    .auth-panel-deco {
        width: 45%;
        min-height: 100vh;
        min-height: 100dvh;
        background: var(--ink);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 48px 40px;
        position: relative;
        overflow: hidden;
    }

    .auth-panel-deco::before {
        content: '';
        position: absolute;
        top: -120px;
        left: -120px;
        width: 420px;
        height: 420px;
        background: radial-gradient(circle, rgba(5, 150, 105, .22) 0%, transparent 70%);
        pointer-events: none;
    }

    .auth-panel-deco::after {
        content: '';
        position: absolute;
        bottom: -80px;
        right: -80px;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(52, 211, 153, .1) 0%, transparent 70%);
        pointer-events: none;
    }

    .deco-icon {
        width: 90px;
        height: 90px;
        background: rgba(5, 150, 105, .15);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.8rem;
        color: var(--emerald-mid);
        margin-bottom: 28px;
        position: relative;
        z-index: 1;
        box-shadow: 0 0 0 16px rgba(5, 150, 105, .06);
    }

    .deco-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--white);
        text-align: center;
        margin-bottom: 10px;
        position: relative;
        z-index: 1;
        letter-spacing: -.02em;
    }

    .deco-sub {
        font-size: .82rem;
        color: rgba(255, 255, 255, .45);
        text-align: center;
        line-height: 1.7;
        max-width: 260px;
        position: relative;
        z-index: 1;
    }

    .deco-dots {
        display: flex;
        gap: 8px;
        margin-top: 32px;
        position: relative;
        z-index: 1;
    }

    .deco-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .15);
    }

    .deco-dot.active {
        background: var(--emerald);
        width: 24px;
        border-radius: 4px;
    }

    .toggle-eye {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        cursor: pointer;
        font-size: .9rem;
        padding: 4px;
    }

    .btn-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255, 255, 255, .35);
        border-top-color: white;
        border-radius: 50%;
        animation: spin .7s linear infinite;
        flex-shrink: 0;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .shake {
        animation: shake .4s ease;
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-6px);
        }

        75% {
            transform: translateX(6px);
        }
    }

    @media (max-width: 768px) {
        .auth-page {
            flex-direction: column;
        }

        .auth-panel-form {
            width: 100%;
            min-height: 0;
            flex: 0 0 auto;
            align-items: flex-start;
            padding: max(32px, env(safe-area-inset-top)) 24px 32px;
        }

        .auth-panel-deco {
            width: 100%;
            min-height: 0;
            flex: 1 0 auto;
            padding: 36px 24px max(36px, env(safe-area-inset-bottom));
        }

        .deco-icon {
            width: 64px;
            height: 64px;
            font-size: 2rem;
            margin-bottom: 16px;
            box-shadow: 0 0 0 10px rgba(5, 150, 105, .06);
        }

        .deco-title {
            font-size: 1.1rem;
        }

        .deco-dots {
            margin-top: 20px;
        }
    }

    @media (max-width: 360px) {
        .auth-panel-form {
            padding: 24px 16px;
        }

        .auth-logo {
            margin-bottom: 20px;
        }
    }

    /* Telefon landskap / skrin pendek: kekalkan dua panel, boleh skrol */
    @media (max-height: 520px) and (orientation: landscape) {
        .auth-panel-form,
        .auth-panel-deco {
            padding-top: 24px;
            padding-bottom: 24px;
        }

        .auth-logo {
            margin-bottom: 16px;
        }

        .auth-sub {
            margin-bottom: 14px;
        }
    }
    </style>
</head>

<body class="auth-page">

    <!-- PANEL KIRI: FORM -->
    <div class="auth-panel-form">
        <div class="auth-inner">

            <div class="auth-logo">
                <div class="auth-logo-icon">
                    <i class="ti ti-qrcode"></i>
                </div>
                <div>
                    <div class="auth-logo-name">SOP</div>
                    <div class="auth-logo-sub">Sistem Outing Pelajar</div>
                </div>
            </div>

            <h1 class="auth-title">Selamat Datang</h1>
            <p class="auth-sub">Log masuk untuk meneruskan ke sistem.</p>

            <div id="loginMessage"></div>

            <form id="loginForm">
                <input type="hidden" name="action" value="login">

                <div class="form-group">
                    <label class="form-label">No. IC / Username Admin</label>
                    <div class="input-wrap">
                        <i class="ti ti-id-badge input-icon"></i>
                        <input type="text" name="username" id="username" class="form-input mono"
                            placeholder="Masukkan No. IC atau username" required autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Kata Laluan</label>
                    <div class="input-wrap">
                        <i class="ti ti-lock input-icon"></i>
                        <input type="password" name="password" id="password" class="form-input"
                            placeholder="Masukkan kata laluan" required autocomplete="current-password">
                        <i class="ti ti-eye toggle-eye" id="toggleEye" onclick="togglePassword()"></i>
                    </div>
                </div>

                <button type="submit" class="btn btn-emerald btn-block mt-2" id="loginBtn"
                    style="font-size:.9rem; font-weight:600; padding:13px;">
                    <i class="ti ti-login"></i>
                    Log Masuk
                </button>

            </form>

            <div class="auth-footer">
                &copy; <?= date('Y') ?> Sistem Outing Pelajar &nbsp;&middot;&nbsp;
                <span class="mono t-xs">v2.0</span>
            </div>

        </div>
    </div>

    <!-- PANEL KANAN: DECO -->
    <div class="auth-panel-deco">
        <div class="deco-icon">
            <i class="ti ti-door-exit"></i>
        </div>
        <div class="deco-title">Sistem Outing Pelajar</div>
        <div class="deco-sub">Urus rekod keluar masuk pelajar dengan mudah, cepat dan selamat.</div>
        <div class="deco-dots">
            <div class="deco-dot active"></div>
            <div class="deco-dot"></div>
            <div class="deco-dot"></div>
        </div>
    </div>

</body>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('toggleEye');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('ti-eye', 'ti-eye-off');
    } else {
        input.type = 'password';
        icon.classList.replace('ti-eye-off', 'ti-eye');
    }
}

document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn = document.getElementById('loginBtn');
    const msg = document.getElementById('loginMessage');
    const form = this;

    btn.disabled = true;
    btn.innerHTML = '<div class="btn-spinner"></div> Memproses...';
    msg.innerHTML = '';

    try {
        const res = await fetch('process_login.php', {
            method: 'POST',
            body: new FormData(form)
        });
        const result = await res.json();

        if (result.status === 'success') {
            msg.innerHTML =
                `<div class="alert alert-ok"><i class="ti ti-circle-check"></i> ${result.message}</div>`;
            setTimeout(() => {
                window.location.href = result.redirect;
            }, 1200);
        } else {
            msg.innerHTML =
                `<div class="alert alert-err"><i class="ti ti-alert-circle"></i> ${result.message}</div>`;
            form.classList.add('shake');
            setTimeout(() => form.classList.remove('shake'), 500);
            btn.disabled = false;
            btn.innerHTML = '<i class="ti ti-login"></i> Log Masuk';
        }

    } catch (err) {
        msg.innerHTML =
            `<div class="alert alert-err"><i class="ti ti-wifi-off"></i> Ralat sambungan. Sila cuba lagi.</div>`;
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-login"></i> Log Masuk';
    }
});
</script>

</html>