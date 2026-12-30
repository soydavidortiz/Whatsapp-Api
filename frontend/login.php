<?php
session_start();
$login_error_message = '';
if (isset($_SESSION['login_error'])) {
    $login_error_message = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión · Plataforma WhatsApp</title>
    <meta name="description" content="Acceso al panel administrativo de la Plataforma WhatsApp diseñada por David Ortiz Agencia.">
    <link rel="icon" href="assets/img/logo_circulo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        :root {
            --navy: #172033;
            --navy-2: #1f2a44;
            --navy-3: #0d1524;
            --green: #22c55e;
            --green-dark: #16a34a;
            --green-soft: #ecfdf3;
            --bg: #f6f8fc;
            --white: #fff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e6ebf2;
            --radius: 18px;
            --ease: cubic-bezier(.2, .7, .2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Exo 2', 'Segoe UI', system-ui, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.6;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; cursor: pointer; }
        ::selection { background: rgba(34, 197, 94, .22); }

        .auth-shell {
            display: grid;
            grid-template-columns: 1.02fr .98fr;
            min-height: 100vh;
        }

        /* ============================================================
           Panel de marca
           ============================================================ */
        .auth-brand {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 40px 52px;
            color: #fff;
            background:
                radial-gradient(620px 380px at 10% 0%, rgba(34, 197, 94, .24), transparent 62%),
                radial-gradient(560px 320px at 100% 100%, rgba(14, 116, 144, .30), transparent 62%),
                linear-gradient(155deg, #1a2740 0%, #101a2c 58%, #0b1220 100%);
        }

        .auth-brand::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .045) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .045) 1px, transparent 1px);
            background-size: 46px 46px;
            mask-image: radial-gradient(circle at 30% 20%, #000, transparent 72%);
            -webkit-mask-image: radial-gradient(circle at 30% 20%, #000, transparent 72%);
            pointer-events: none;
        }

        .auth-brand::after {
            content: "";
            position: absolute;
            width: 460px;
            height: 460px;
            border-radius: 50%;
            border: 1px solid rgba(74, 222, 128, .14);
            right: -180px;
            bottom: -200px;
            box-shadow: 0 0 0 56px rgba(74, 222, 128, .045), 0 0 0 112px rgba(74, 222, 128, .03);
            pointer-events: none;
        }

        .glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(70px);
            opacity: .55;
            pointer-events: none;
            animation: drift 15s ease-in-out infinite alternate;
        }

        .glow.g1 { width: 300px; height: 300px; background: rgba(34, 197, 94, .30); top: -90px; left: -70px; }
        .glow.g2 { width: 260px; height: 260px; background: rgba(59, 130, 246, .22); bottom: -50px; right: -40px; animation-delay: -6s; }

        @keyframes drift {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to   { transform: translate3d(24px, -18px, 0) scale(1.08); }
        }

        .brand-top,
        .brand-copy,
        .brand-foot { position: relative; z-index: 1; }

        .brand-top { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }

        .brand-iso {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: block;
            flex-shrink: 0;
            filter: drop-shadow(0 12px 26px rgba(0, 0, 0, .38));
        }

        .brand-top-divider {
            width: 1px;
            height: 36px;
            background: rgba(255, 255, 255, .18);
            flex-shrink: 0;
        }

        .brand-top-text strong {
            display: block;
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: -.01em;
            line-height: 1.2;
            color: #fff;
        }

        .brand-top-text span {
            display: block;
            font-size: .62rem;
            font-weight: 600;
            letter-spacing: .19em;
            text-transform: uppercase;
            color: #94a3b8;
            margin-top: 3px;
        }

        .brand-copy { max-width: 520px; margin: 34px 0; }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #4ade80;
            margin-bottom: 14px;
        }

        .eyebrow::before { content: ""; width: 24px; height: 2px; border-radius: 2px; background: #4ade80; }

        .brand-copy h1 {
            font-size: clamp(1.9rem, 3.1vw, 2.65rem);
            line-height: 1.14;
            font-weight: 800;
            letter-spacing: -.03em;
            margin-bottom: 14px;
        }

        .brand-copy h1 .grad {
            background: linear-gradient(100deg, #4ade80, #22d3ee);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .brand-copy > p { color: #a9b6c9; font-size: .92rem; max-width: 440px; }

        .brand-points { list-style: none; display: grid; gap: 11px; margin-top: 26px; }

        .brand-points li {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: .82rem;
            color: #cbd5e1;
        }

        .brand-points i {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: rgba(34, 197, 94, .16);
            color: #4ade80;
            display: grid;
            place-items: center;
            font-size: .56rem;
            flex-shrink: 0;
        }

        .brand-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, .08);
            font-size: .72rem;
            color: #7d8da2;
        }

        .brand-foot strong { color: #e2e8f0; font-weight: 600; }
        .brand-foot .secure { display: inline-flex; align-items: center; gap: 7px; color: #8fa1b7; }
        .brand-foot .secure i { color: #4ade80; }

        /* ============================================================
           Panel del formulario
           ============================================================ */
        .auth-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 44px 32px;
            background:
                radial-gradient(640px 360px at 100% 0%, rgba(34, 197, 94, .10), transparent 60%),
                linear-gradient(180deg, #ffffff 0%, var(--bg) 100%);
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
            background: rgba(255, 255, 255, .92);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 34px 32px 30px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, .10);
            backdrop-filter: blur(8px);
            animation: cardIn .6s var(--ease) both;
        }

        @keyframes cardIn {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: none; }
        }

        .auth-head {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 26px;
        }

        .auth-head .mini-logo {
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            flex-shrink: 0;
            background: transparent;
        }

        .auth-head .mini-logo img { height: 38px; width: auto; max-width: 190px; object-fit: contain; display: block; }

        .auth-head h2 { font-size: 1.28rem; font-weight: 800; letter-spacing: -.02em; color: var(--navy); line-height: 1.2; }
        .auth-head p { font-size: .78rem; color: var(--muted); margin-top: 2px; }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            border-radius: 11px;
            padding: 11px 13px;
            font-size: .8rem;
            margin-bottom: 18px;
            border: 1px solid;
            animation: cardIn .25s var(--ease) both;
        }

        .alert i { margin-top: 2px; flex-shrink: 0; }
        .alert.error { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .alert.success { background: var(--green-soft); border-color: #bbf7d0; color: #15803d; }

        .field { margin-bottom: 17px; }

        .field label {
            display: block;
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .13em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 7px;
        }

        .control { position: relative; }

        .control > i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: .85rem;
            pointer-events: none;
            transition: color .2s ease;
        }

        .control input {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 0 46px 0 43px;
            font-family: inherit;
            font-size: .88rem;
            color: var(--ink);
            outline: none;
            transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
        }

        .control input::placeholder { color: #a7b4c5; }

        .control input:focus {
            border-color: #86efac;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, .13);
        }

        .control input:focus ~ i,
        .control input:focus + i { color: var(--green-dark); }

        .toggle-pass {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 9px;
            background: transparent;
            color: #94a3b8;
            display: grid;
            place-items: center;
            font-size: .85rem;
            transition: background .2s ease, color .2s ease;
        }

        .toggle-pass:hover { background: #f1f5f9; color: var(--navy); }

        .btn-submit {
            width: 100%;
            height: 50px;
            border: 1px solid rgba(22, 163, 74, .4);
            border-radius: 12px;
            background: linear-gradient(145deg, var(--green), var(--green-dark));
            color: #fff;
            font-size: .9rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            margin-top: 4px;
            box-shadow: 0 12px 26px rgba(34, 197, 94, .28);
            transition: transform .2s var(--ease), box-shadow .2s ease, opacity .2s ease;
        }

        .btn-submit:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 16px 32px rgba(34, 197, 94, .36); }
        .btn-submit:disabled { opacity: .7; cursor: not-allowed; }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 22px 0 16px;
            font-size: .7rem;
            color: #94a3b8;
        }

        .divider::before,
        .divider::after { content: ""; height: 1px; flex: 1; background: #e9eef5; }

        .btn-register {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            border: 1px solid #dde5ef;
            background: #fff;
            color: #475569;
            font-size: .84rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            transition: border-color .2s ease, color .2s ease, box-shadow .2s ease, transform .2s var(--ease);
        }

        .btn-register:hover {
            border-color: #86efac;
            color: var(--green-dark);
            box-shadow: 0 10px 22px rgba(15, 23, 42, .07);
            transform: translateY(-1px);
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 20px;
            font-size: .76rem;
            font-weight: 500;
            color: #94a3b8;
            transition: color .2s ease;
        }

        .back-home:hover { color: var(--navy); }
        .back-home i { font-size: .7rem; }

        .auth-legal {
            margin-top: 26px;
            font-size: .7rem;
            color: #94a3b8;
            text-align: center;
        }

        .auth-legal strong { color: #64748b; font-weight: 600; }

        .auth-legal-links {
            margin-top: 8px;
            font-size: .7rem;
            color: #94a3b8;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .auth-legal-links a {
            color: #64748b;
            font-weight: 600;
            transition: color .2s ease;
        }

        .auth-legal-links a:hover { color: var(--green-dark); }

        @media (max-width: 980px) {
            .auth-shell { grid-template-columns: 1fr; }
            .auth-brand { padding: 26px 24px 30px; }
            .brand-copy { margin: 22px 0 0; }
            .brand-copy > p { max-width: 100%; }
            .brand-points { display: none; }
            .brand-foot { margin-top: 24px; }
            .auth-panel { padding: 34px 20px 40px; }
        }

        @media (max-width: 560px) {
            .brand-copy h1 { font-size: 1.6rem; }
            .brand-top { gap: 10px; }
            .brand-iso { width: 42px; height: 42px; }
            .brand-top-divider { height: 30px; }
            .brand-top-text strong { font-size: .9rem; }
            .brand-top-text span { font-size: .55rem; letter-spacing: .16em; }
            .auth-head .mini-logo img { height: 28px; max-width: 130px; }
            .auth-card { padding: 26px 20px 24px; border-radius: 18px; }
            .auth-head h2 { font-size: 1.15rem; }
            .brand-foot { justify-content: center; text-align: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .001ms !important;
            }
        }
    </style>
</head>
<body>

<div class="auth-shell">
    <!-- ============ Marca ============ -->
    <section class="auth-brand">
        <span class="glow g1" aria-hidden="true"></span>
        <span class="glow g2" aria-hidden="true"></span>

        <div class="brand-top">
            <img class="brand-iso" src="assets/img/logo_circulo.png" alt="David Ortiz Agencia">
            <span class="brand-top-divider" aria-hidden="true"></span>
            <span class="brand-top-text">
                <strong>Plataforma WhatsApp</strong>
                <span>Cloud API oficial</span>
            </span>
        </div>

        <div class="brand-copy">
            <span class="eyebrow">Acceso al panel</span>
            <h1>Tu operación de WhatsApp, <span class="grad">en un solo lugar</span>.</h1>
            <p>Conversaciones, contactos, plantillas y campañas conectadas a la API oficial de Meta.</p>

            <ul class="brand-points">
                <li><i class="fas fa-check"></i> Chat en vivo con texto, audio, imagen y documentos</li>
                <li><i class="fas fa-check"></i> Plantillas y envíos masivos con seguimiento</li>
                <li><i class="fas fa-check"></i> Reportes de entrega, lectura y campañas</li>
                <li><i class="fas fa-check"></i> Permisos por rol para todo el equipo</li>
            </ul>
        </div>

        <div class="brand-foot">
            <span>Diseñada por <strong>David Ortiz Agencia</strong></span>
            <span class="secure"><i class="fas fa-shield-halved"></i> Conexión segura</span>
        </div>
    </section>

    <!-- ============ Formulario ============ -->
    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-head">
                <span class="mini-logo">
                    <img src="assets/img/logo_horizontal.png" alt="David Ortiz Agencia">
                </span>
                <div>
                    <h2>Iniciar sesión</h2>
                    <p>Ingresa con tu usuario corporativo</p>
                </div>
            </div>

            <div id="message-container">
                <?php if (!empty($login_error_message)): ?>
                    <div class="alert error">
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($login_error_message); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <form id="loginForm" novalidate>
                <div class="field">
                    <label for="username">Usuario o correo</label>
                    <div class="control">
                        <i class="fas fa-user"></i>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            required
                            autocomplete="username"
                            placeholder="usuario@empresa.com"
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="control">
                        <i class="fas fa-lock"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••••"
                        >
                        <button type="button" id="togglePassword" class="toggle-pass" aria-label="Mostrar u ocultar contraseña">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="loginButton" class="btn-submit">
                    <span id="loginButtonText"><i class="fas fa-right-to-bracket"></i> Ingresar</span>
                </button>
            </form>

            <div class="divider">¿Nuevo usuario?</div>

            <a href="register.php" class="btn-register">
                <i class="fas fa-user-plus"></i>
                Registrar consultor
            </a>

            <a href="../" class="back-home">
                <i class="fas fa-arrow-left"></i>
                Volver a la página principal
            </a>
        </div>

        <p class="auth-legal">&copy; <?= date('Y') ?> Plataforma WhatsApp · <strong>David Ortiz Agencia</strong></p>
        <p class="auth-legal-links">
            <a href="terminos.php">Términos y condiciones</a>
            <span aria-hidden="true">·</span>
            <a href="privacidad.php">Privacidad</a>
        </p>
    </section>
</div>

<script>
(function () {
    'use strict';

    var loginForm = document.getElementById('loginForm');
    var messageContainer = document.getElementById('message-container');
    var loginButton = document.getElementById('loginButton');
    var loginButtonText = document.getElementById('loginButtonText');
    var passwordInput = document.getElementById('password');
    var togglePassword = document.getElementById('togglePassword');

    togglePassword.addEventListener('click', function () {
        var isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        this.innerHTML = isPassword ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        this.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });

    function showAlert(type, message) {
        var icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
        messageContainer.innerHTML =
            '<div class="alert ' + type + '"><i class="fas ' + icon + '"></i><span>' +
            String(message).replace(/</g, '&lt;').replace(/>/g, '&gt;') +
            '</span></div>';
    }

    loginForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        var username = document.getElementById('username').value.trim();
        var password = passwordInput.value;

        if (!username || !password) {
            showAlert('error', 'Completa tu usuario y contraseña para continuar.');
            return;
        }

        messageContainer.innerHTML = '';
        loginButton.disabled = true;
        loginButtonText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ingresando...';

        var formData = new FormData();
        formData.append('action', 'login');
        formData.append('username', username);
        formData.append('password', password);

        try {
            var response = await fetch('auth_process.php', {
                method: 'POST',
                body: formData
            });

            var responseText = await response.text();
            var result;

            try {
                result = JSON.parse(responseText);
            } catch (jsonError) {
                showAlert('error', 'Error en el formato de la respuesta del servidor.');
                return;
            }

            if (!response.ok) {
                showAlert('error', result.error || result.message || ('Error HTTP ' + response.status));
                return;
            }

            if (result.success) {
                showAlert('success', result.message || 'Acceso correcto. Redirigiendo...');
                window.location.href = 'dashboard.php';
            } else {
                showAlert('error', result.error || result.message || 'Credenciales inválidas.');
            }
        } catch (error) {
            showAlert('error', 'Ocurrió un error inesperado al procesar tu solicitud.');
        } finally {
            loginButton.disabled = false;
            loginButtonText.innerHTML = '<i class="fas fa-right-to-bracket"></i> Ingresar';
        }
    });
})();
</script>

</body>
</html>
