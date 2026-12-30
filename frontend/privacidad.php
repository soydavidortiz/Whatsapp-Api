<?php
$lastUpdate = '15 de noviembre de 2026';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Política de Privacidad · Plataforma WhatsApp</title>
    <meta name="description" content="Política de Privacidad de la Plataforma WhatsApp: qué datos tratamos, con qué finalidad y cómo ejercer tus derechos.">
    <meta name="robots" content="index, follow">
    <link rel="icon" href="assets/img/logo_circulo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="assets/css/legal.css?v=1">
</head>
<body>

<header class="topbar" id="topbar">
    <div class="topbar-inner">
        <a class="brand" href="../" aria-label="Volver a la página principal">
            <img src="assets/img/logo_circulo.png" alt="David Ortiz Agencia">
            <span class="brand-divider" aria-hidden="true"></span>
            <span>
                <strong>Plataforma WhatsApp</strong>
                <small>Cloud API oficial</small>
            </span>
        </a>

        <nav class="toplinks" aria-label="Navegación legal">
            <a href="../">Inicio</a>
            <a href="../#modulos">Módulos</a>
            <a href="../#preguntas">Preguntas</a>
            <a href="terminos.php">Términos</a>
            <a href="privacidad.php" class="is-active">Privacidad</a>
        </nav>

        <a class="btn-login" href="login.php">
            <span>Iniciar sesión</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</header>

<section class="legal-hero">
    <div class="wrap">
        <div class="hero-card">
            <a class="back-link" href="../"><i class="fas fa-arrow-left"></i> Volver al inicio</a>
            <span class="eyebrow">Legal</span>
            <h1>Política de Privacidad</h1>
            <p class="lead">
                Protegemos la información de tu empresa y de tus contactos. Esta política explica qué datos
                tratamos, para qué los usamos y cómo puedes ejercer tus derechos.
            </p>
            <div class="hero-meta">
                <span><i class="far fa-calendar"></i> Última actualización: <?= $lastUpdate ?></span>
                <span><i class="fas fa-shield-halved"></i> API oficial de Meta</span>
                <span><i class="fas fa-location-dot"></i> Colombia</span>
            </div>
        </div>
    </div>
</section>

<main class="wrap legal-layout">
    <aside class="toc" aria-label="Contenido del documento">
        <p class="toc-title">Contenido</p>
        <a href="#s1">1. Responsable y encargado</a>
        <a href="#s2">2. Datos que recopilamos</a>
        <a href="#s3">3. Finalidades y bases legales</a>
        <a href="#s4">4. Conversaciones y usuarios finales</a>
        <a href="#s5">5. Conservación de los datos</a>
        <a href="#s6">6. Derechos de los titulares</a>
        <a href="#s7">7. Transferencias y terceros</a>
        <a href="#s8">8. Seguridad de la información</a>
        <a href="#s9">9. Responsabilidad del cliente</a>
        <a href="#s10">10. Comunicaciones comerciales</a>
        <a href="#s11">11. Cookies y tecnologías similares</a>
        <a href="#s12">12. Automatizaciones e IA</a>
        <a href="#s13">13. Cambios a esta política</a>
        <a href="#s14">14. Contacto</a>

        <div class="toc-card">
            Consulta también nuestros
            <a href="terminos.php">Términos y Condiciones</a>.
        </div>
    </aside>

    <article class="doc">
        <section class="doc-section" id="s1">
            <h2><span class="num">1</span> Responsable y encargado del tratamiento</h2>
            <p>
                La <strong>Plataforma WhatsApp</strong> es operada por <strong>David Ortiz Agencia</strong>,
                que actúa como proveedor tecnológico y <strong>encargado del tratamiento</strong> de los datos
                que gestiona en nombre de sus clientes.
            </p>
            <p>
                La <strong>empresa usuaria</strong> (el cliente que contrata la plataforma) es la
                <strong>responsable</strong> frente a sus propios contactos y usuarios finales, y define las
                finalidades de sus comunicaciones.
            </p>
        </section>

        <section class="doc-section" id="s2">
            <h2><span class="num">2</span> Datos que recopilamos</h2>
            <ul>
                <li><strong>Datos de cuenta:</strong> nombre, correo, usuario, rol, permisos y datos de facturación cuando apliquen.</li>
                <li><strong>Datos operativos:</strong> contactos, etiquetas, conversaciones, estados de envío, plantillas y campañas.</li>
                <li><strong>Archivos:</strong> imágenes, videos, documentos y audios enviados o recibidos por el canal de WhatsApp.</li>
                <li><strong>Datos técnicos:</strong> dirección IP, fecha y hora de acceso, navegador, dispositivo y registros de seguridad.</li>
                <li><strong>Integraciones:</strong> información intercambiada con Meta/WhatsApp Cloud API y otros sistemas que el cliente conecte.</li>
            </ul>
            <p>No vendemos datos personales ni los usamos para publicidad de terceros.</p>
        </section>

        <section class="doc-section" id="s3">
            <h2><span class="num">3</span> Finalidades y bases legales</h2>
            <p>Tratamos la información para las siguientes finalidades:</p>
            <ul>
                <li><strong>Ejecutar el servicio:</strong> autenticar usuarios, enviar y recibir mensajes, gestionar contactos y campañas.</li>
                <li><strong>Generar reportes:</strong> medir envíos, entregas, lecturas, clics y fallos por campaña.</li>
                <li><strong>Seguridad:</strong> prevenir accesos no autorizados, fraudes y abusos de la plataforma.</li>
                <li><strong>Cumplimiento legal:</strong> atender requerimientos de autoridades competentes.</li>
                <li><strong>Comunicaciones:</strong> enviar avisos operativos y, con autorización, información comercial.</li>
            </ul>
        </section>

        <section class="doc-section" id="s4">
            <h2><span class="num">4</span> Conversaciones y datos de usuarios finales</h2>
            <p>
                Las conversaciones se almacenan para que el equipo del cliente pueda atender, dar seguimiento y
                consultar el historial. Incluyen el número de teléfono, el contenido de los mensajes, archivos
                adjuntos, etiquetas y estados de entrega.
            </p>
            <p>
                El cliente debe informar a sus contactos sobre el uso de la plataforma como canal de atención y
                contar con la autorización correspondiente para enviarles mensajes.
            </p>
        </section>

        <section class="doc-section" id="s5">
            <h2><span class="num">5</span> Conservación de los datos</h2>
            <p>
                Conservamos la información mientras la cuenta esté activa y durante el tiempo necesario para
                prestar el servicio, atender obligaciones legales o resolver disputas.
            </p>
            <p>
                El cliente puede solicitar la eliminación de su cuenta y de los datos asociados. También podemos
                eliminar o anonimizar información que deje de ser necesaria, salvo que exista una obligación
                legal de conservarla.
            </p>
        </section>

        <section class="doc-section" id="s6">
            <h2><span class="num">6</span> Derechos de los titulares</h2>
            <p>
                De acuerdo con la <strong>Ley 1581 de 2012</strong> y el <strong>Decreto 1377 de 2013</strong>
                de Colombia —y con el GDPR cuando aplique— los titulares pueden:
            </p>
            <ul>
                <li>Conocer, actualizar y rectificar sus datos.</li>
                <li>Solicitar prueba de la autorización otorgada.</li>
                <li>Ser informados sobre el uso de sus datos.</li>
                <li>Presentar quejas ante la autoridad de protección de datos.</li>
                <li>Solicitar la supresión de sus datos o revocar la autorización.</li>
                <li>Acceder de forma gratuita a sus datos.</li>
            </ul>
            <p>
                Las solicitudes se atienden a través del responsable (la empresa usuaria) y, cuando corresponda,
                con apoyo del encargado.
            </p>
        </section>

        <section class="doc-section" id="s7">
            <h2><span class="num">7</span> Transferencias internacionales y terceros</h2>
            <p>
                Para operar el servicio usamos proveedores tecnológicos que pueden procesar datos fuera de
                Colombia, entre ellos:
            </p>
            <ul>
                <li><strong>Meta / WhatsApp Cloud API:</strong> envío, recepción y estado de los mensajes.</li>
                <li><strong>Proveedor de hosting y base de datos:</strong> alojamiento de la plataforma y respaldos.</li>
                <li><strong>Servicios de correo o notificaciones:</strong> avisos operativos y de seguridad.</li>
            </ul>
            <p>
                Estos proveedores tratan la información solo para las finalidades descritas y bajo sus propias
                medidas de seguridad y marcos contractuales.
            </p>
        </section>

        <section class="doc-section" id="s8">
            <h2><span class="num">8</span> Seguridad de la información</h2>
            <ul>
                <li>Cifrado en tránsito mediante HTTPS/TLS.</li>
                <li>Acceso con usuario y contraseña, con permisos por rol.</li>
                <li>Registro de actividad y controles para detectar accesos no autorizados.</li>
                <li>Respaldos periódicos de la información operativa.</li>
            </ul>
            <p>
                Ningún sistema es completamente infalible. Si detectamos un incidente relevante, lo comunicaremos
                a los clientes afectados y a las autoridades cuando corresponda.
            </p>
        </section>

        <section class="doc-section" id="s9">
            <h2><span class="num">9</span> Responsabilidad del cliente</h2>
            <p>La empresa usuaria se compromete a:</p>
            <ul>
                <li>Usar la plataforma conforme a la ley y a las políticas de Meta/WhatsApp.</li>
                <li>Informar a sus contactos sobre el tratamiento de sus datos.</li>
                <li>Configurar y supervisar los accesos de sus agentes.</li>
                <li>Atender las solicitudes de sus propios titulares de datos.</li>
            </ul>
        </section>

        <section class="doc-section" id="s10">
            <h2><span class="num">10</span> Comunicaciones comerciales</h2>
            <p>
                Solo enviamos comunicaciones comerciales cuando existe autorización. Puedes darte de baja en
                cualquier momento desde el enlace del correo recibido o solicitándolo por el canal de soporte.
                Los avisos operativos y de seguridad se envían aunque no exista consentimiento comercial.
            </p>
        </section>

        <section class="doc-section" id="s11">
            <h2><span class="num">11</span> Cookies y tecnologías similares</h2>
            <p>La plataforma puede usar cookies y almacenamiento local para:</p>
            <ul>
                <li>Mantener la sesión iniciada y recordar preferencias de la interfaz.</li>
                <li>Medir el uso del sitio y mejorar el rendimiento.</li>
                <li>Reforzar la seguridad y prevenir accesos no autorizados.</li>
            </ul>
            <p>
                Puedes configurar tu navegador para bloquear o eliminar cookies; algunas funciones podrían dejar
                de estar disponibles.
            </p>
        </section>

        <section class="doc-section" id="s12">
            <h2><span class="num">12</span> Automatizaciones e inteligencia artificial</h2>
            <p>
                Los robots y flujos automáticos responden con base en la configuración y el entrenamiento que
                define el cliente. Estas automatizaciones <strong>no sustituyen la supervisión humana</strong> y
                el cliente puede revisarlas, ajustarlas o desactivarlas en cualquier momento.
            </p>
            <p>
                El historial de preguntas y respuestas se guarda para mejorar la atención y permitir auditoría
                del flujo.
            </p>
        </section>

        <section class="doc-section" id="s13">
            <h2><span class="num">13</span> Cambios a esta política</h2>
            <p>
                Podemos actualizar esta política cuando cambien la normativa, los proveedores o el servicio.
                Los cambios relevantes se comunicarán por correo electrónico o dentro de la plataforma.
                La fecha de la última actualización aparece al inicio de este documento.
            </p>
        </section>

        <section class="doc-section" id="s14">
            <h2><span class="num">14</span> Contacto</h2>
            <p>
                Para ejercer tus derechos o resolver dudas sobre privacidad, escríbenos a través del
                <strong>módulo de Chat</strong> de la plataforma o del canal de soporte que tu empresa tenga
                habilitado.
            </p>
            <p>
                Responsable del servicio: <strong>David Ortiz Agencia</strong> · Plataforma WhatsApp · Colombia.
            </p>
        </section>

        <div class="doc-note">
            <i class="fas fa-circle-info"></i>
            <span>
                Esta política aplica a la plataforma y a sus módulos. Los sitios externos enlazados pueden tener
                sus propias políticas de privacidad.
            </span>
        </div>
    </article>
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            <div class="plate">
                <img src="assets/img/logo_horizontal.png" alt="David Ortiz Agencia">
            </div>
            <p>
                Plataforma de WhatsApp diseñada por David Ortiz Agencia: conversaciones, plantillas y
                campañas sobre la API oficial de Meta.
            </p>
        </div>

        <div class="footer-col">
            <h4>Plataforma</h4>
            <a href="../">Inicio</a>
            <a href="../#modulos">Módulos</a>
            <a href="../#como-funciona">Cómo funciona</a>
            <a href="../#preguntas">Preguntas</a>
        </div>

        <div class="footer-col">
            <h4>Legal</h4>
            <a href="terminos.php">Términos y condiciones</a>
            <a href="privacidad.php">Política de privacidad</a>
            <a href="login.php">Iniciar sesión</a>
        </div>
    </div>

    <div class="wrap footer-bottom">
        <span>&copy; <?= date('Y') ?> Plataforma WhatsApp · Diseñada por David Ortiz Agencia.</span>
        <span>Desarrollo por <i class="fas fa-code"></i> David Ortiz Agencia</span>
    </div>
</footer>

<button id="toTop" aria-label="Volver arriba"><i class="fas fa-arrow-up"></i></button>

<script>
(function () {
    'use strict';

    var topbar = document.getElementById('topbar');
    var toTop = document.getElementById('toTop');

    function onScroll() {
        var y = window.scrollY || document.documentElement.scrollTop;
        topbar.classList.toggle('scrolled', y > 8);
        toTop.classList.toggle('show', y > 480);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    toTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    var links = Array.prototype.slice.call(document.querySelectorAll('.toc a[href^="#"]'));
    var sections = links.map(function (link) {
        return document.querySelector(link.getAttribute('href'));
    }).filter(Boolean);

    if ('IntersectionObserver' in window && sections.length) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var id = '#' + entry.target.id;
                links.forEach(function (link) {
                    link.classList.toggle('active', link.getAttribute('href') === id);
                });
            });
        }, { rootMargin: '-20% 0px -70% 0px', threshold: 0 });

        sections.forEach(function (section) { observer.observe(section); });
    }
})();
</script>

</body>
</html>
