<?php
$lastUpdate = '15 de noviembre de 2026';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Términos y Condiciones · Plataforma WhatsApp</title>
    <meta name="description" content="Términos y Condiciones de uso de la Plataforma WhatsApp desarrollada por David Ortiz Agencia sobre la API oficial de Meta.">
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
            <a href="terminos.php" class="is-active">Términos</a>
            <a href="privacidad.php">Privacidad</a>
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
            <h1>Términos y Condiciones</h1>
            <p class="lead">
                Estas son las reglas para usar la Plataforma WhatsApp. Léelas con atención antes de
                ingresar y operar la plataforma.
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
        <a href="#s1">1. Objeto y aceptación</a>
        <a href="#s2">2. Cuenta, credenciales y roles</a>
        <a href="#s3">3. Uso permitido y prohibiciones</a>
        <a href="#s4">4. Condiciones de los envíos</a>
        <a href="#s5">5. Planes, pagos y cancelaciones</a>
        <a href="#s6">6. Disponibilidad del servicio</a>
        <a href="#s7">7. Automatizaciones y robots</a>
        <a href="#s8">8. Propiedad intelectual</a>
        <a href="#s9">9. Datos personales y privacidad</a>
        <a href="#s10">10. Limitación de responsabilidad</a>
        <a href="#s11">11. Suspensión y terminación</a>
        <a href="#s12">12. Cambios en los términos</a>
        <a href="#s13">13. Legislación aplicable</a>
        <a href="#s14">14. Contacto</a>

        <div class="toc-card">
            Consulta también nuestra
            <a href="privacidad.php">Política de Privacidad</a>.
        </div>
    </aside>

    <article class="doc">
        <section class="doc-section" id="s1">
            <h2><span class="num">1</span> Objeto y aceptación</h2>
            <p>
                Estos Términos y Condiciones regulan el acceso y uso de la <strong>Plataforma WhatsApp</strong>,
                operada por <strong>David Ortiz Agencia</strong>, que centraliza conversaciones, contactos,
                plantillas, campañas, robots de respuesta y reportes sobre la API oficial de WhatsApp de Meta.
            </p>
            <p>
                Al ingresar, registrarte o utilizar la plataforma aceptas estos términos y nuestra
                <a class="inline-link" href="privacidad.php">Política de Privacidad</a>. Si no estás de acuerdo,
                debes abstenerte de usar el servicio.
            </p>
        </section>

        <section class="doc-section" id="s2">
            <h2><span class="num">2</span> Cuenta, credenciales y roles</h2>
            <p>
                El acceso se realiza con usuario y contraseña. Cada persona debe usar su propia cuenta:
                las credenciales son personales e intransferibles.
            </p>
            <ul>
                <li>El administrador define qué módulos puede ver cada integrante del equipo.</li>
                <li>El titular de la cuenta es responsable de la actividad realizada con sus credenciales.</li>
                <li>Debes notificar de inmediato cualquier uso no autorizado o sospecha de compromiso.</li>
            </ul>
        </section>

        <section class="doc-section" id="s3">
            <h2><span class="num">3</span> Uso permitido y prohibiciones</h2>
            <p>
                La plataforma debe usarse conforme a la ley, a las políticas de Meta/WhatsApp y a estos
                términos. Está prohibido:
            </p>
            <ul>
                <li>Enviar mensajes no solicitados (spam) o campañas a contactos sin consentimiento.</li>
                <li>Usar el servicio para actividades fraudulentas, engañosas o ilegales.</li>
                <li>Difundir contenido violento, discriminatorio o que vulnere derechos de terceros.</li>
                <li>Manipular la API de WhatsApp, los webhooks o cualquier sistema conectado.</li>
                <li>Tratar datos sensibles sin cumplir la normativa aplicable.</li>
                <li>Intentar acceder a cuentas, datos o módulos para los que no tienes permisos.</li>
            </ul>
            <p>
                El incumplimiento puede ocasionar la suspensión inmediata del acceso y, cuando corresponda,
                la terminación del servicio.
            </p>
        </section>

        <section class="doc-section" id="s4">
            <h2><span class="num">4</span> Condiciones de los envíos</h2>
            <p>
                Los mensajes se envían por el canal oficial de WhatsApp, por lo que aplican las reglas de Meta:
            </p>
            <ul>
                <li>Las campañas masivas requieren <strong>plantillas aprobadas</strong> por Meta.</li>
                <li>El contacto debe haber otorgado su consentimiento para recibir mensajes.</li>
                <li>Las conversaciones iniciadas por la empresa están sujetas a las ventanas de atención definidas por Meta.</li>
                <li>Meta puede limitar, pausar o rechazar plantillas y números según sus propias políticas.</li>
            </ul>
            <p>
                La plataforma registra estados de envío, entrega, lectura y fallos, pero no controla las
                decisiones ni la disponibilidad de Meta.
            </p>
        </section>

        <section class="doc-section" id="s5">
            <h2><span class="num">5</span> Planes, pagos y cancelaciones</h2>
            <p>
                Cuando el acceso se otorgue mediante un plan contratado, aplican las siguientes reglas:
            </p>
            <ul>
                <li>El plan puede ser mensual o anual y se renueva según lo acordado con el cliente.</li>
                <li>El cliente es responsable de mantener vigente su método de pago y sus datos de facturación.</li>
                <li>La cancelación puede solicitarse en cualquier momento; el acceso se mantiene hasta el final del período pagado.</li>
                <li>Los valores, alcances y condiciones comerciales se informan en la propuesta o contrato respectivo.</li>
            </ul>
        </section>

        <section class="doc-section" id="s6">
            <h2><span class="num">6</span> Disponibilidad del servicio</h2>
            <p>
                La plataforma depende de la <strong>API oficial de WhatsApp Business</strong> y de servicios de
                infraestructura de terceros. Por eso:
            </p>
            <ul>
                <li>Procuramos la máxima disponibilidad, pero no garantizamos un funcionamiento ininterrumpido.</li>
                <li>Interrupciones de Meta, del proveedor de hosting o de la red pueden afectar temporalmente el servicio.</li>
                <li>No se otorgan compensaciones por fallas originadas fuera de nuestro control.</li>
            </ul>
        </section>

        <section class="doc-section" id="s7">
            <h2><span class="num">7</span> Automatizaciones y robots</h2>
            <p>
                La plataforma permite configurar flujos automáticos y respuestas con contenido multimedia.
                El cliente reconoce que:
            </p>
            <ul>
                <li>Las automatizaciones <strong>no sustituyen la supervisión humana</strong>.</li>
                <li>Es responsable del contenido, los horarios y las opciones que configure en cada flujo.</li>
                <li>Debe revisar el historial y el entrenamiento del robot para mantener respuestas correctas.</li>
            </ul>
        </section>

        <section class="doc-section" id="s8">
            <h2><span class="num">8</span> Propiedad intelectual</h2>
            <p>
                El software, la identidad visual, los textos y los elementos de la plataforma pertenecen a
                <strong>David Ortiz Agencia</strong> o se usan con autorización. No se permite copiar,
                redistribuir, revender ni realizar ingeniería inversa sin autorización escrita.
            </p>
            <p>
                El cliente conserva la titularidad de sus contactos, plantillas, contenidos y bases de datos.
            </p>
        </section>

        <section class="doc-section" id="s9">
            <h2><span class="num">9</span> Datos personales y privacidad</h2>
            <p>
                El tratamiento de datos se rige por nuestra
                <a class="inline-link" href="privacidad.php">Política de Privacidad</a>. El cliente actúa como
                responsable de los datos de sus contactos y la agencia como encargada del tratamiento.
            </p>
            <p>
                El cliente debe contar con autorización de sus titulares y atender sus solicitudes de consulta,
                actualización o eliminación.
            </p>
        </section>

        <section class="doc-section" id="s10">
            <h2><span class="num">10</span> Limitación de responsabilidad</h2>
            <p>
                El servicio se ofrece <strong>“como está” y según disponibilidad</strong>. No respondemos por
                daños indirectos, incidentales o consecuentes, incluida la pérdida de datos, ingresos o
                reputación, derivados del uso o de la imposibilidad de uso de la plataforma.
            </p>
            <p>
                Tampoco respondemos por sanciones, bloqueos o limitaciones impuestas por Meta al número o a las
                plantillas del cliente cuando se deban al incumplimiento de sus políticas.
            </p>
        </section>

        <section class="doc-section" id="s11">
            <h2><span class="num">11</span> Suspensión y terminación</h2>
            <p>
                Podemos suspender o cancelar el acceso cuando se violen estos términos, la ley o las políticas
                de Meta/WhatsApp, o cuando exista un uso que ponga en riesgo la seguridad del servicio o de
                otros usuarios.
            </p>
            <p>
                También podemos finalizar el servicio por decisión operativa, con aviso razonable, sin perjuicio
                del período ya pagado cuando aplique.
            </p>
        </section>

        <section class="doc-section" id="s12">
            <h2><span class="num">12</span> Cambios en los términos</h2>
            <p>
                Podemos actualizar estos términos para reflejar cambios legales, técnicos u operativos.
                Cuando el cambio sea sustancial —precios, alcance del servicio o derechos del usuario—
                lo comunicaremos por correo electrónico o dentro de la plataforma con al menos
                <strong>15 días de antelación</strong>.
            </p>
            <p>
                El uso continuado del servicio después de la entrada en vigor implica la aceptación de los
                nuevos términos.
            </p>
        </section>

        <section class="doc-section" id="s13">
            <h2><span class="num">13</span> Legislación aplicable y resolución de conflictos</h2>
            <p>
                Estos términos se rigen por las leyes de la <strong>República de Colombia</strong>. Cualquier
                controversia se intentará resolver primero de forma directa y amistosa; si no es posible,
                se someterá a los jueces competentes en Colombia.
            </p>
            <p>
                Si alguna cláusula resulta inválida, las demás continuarán vigentes. La falta de ejercicio de
                un derecho no implica su renuncia.
            </p>
        </section>

        <section class="doc-section" id="s14">
            <h2><span class="num">14</span> Contacto</h2>
            <p>
                Para consultas sobre estos términos, escríbenos a través del <strong>módulo de Chat</strong> de la
                plataforma o del canal de soporte que tu empresa tenga habilitado.
            </p>
            <p>
                Responsable del servicio: <strong>David Ortiz Agencia</strong> · Plataforma WhatsApp.
            </p>
        </section>

        <div class="doc-note">
            <i class="fas fa-circle-info"></i>
            <span>
                Este documento resume las condiciones de uso del servicio. Si tu empresa firmó un contrato
                específico, prevalecen las condiciones particulares acordadas por escrito.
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

    /* Índice activo según la sección visible */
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
