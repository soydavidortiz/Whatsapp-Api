/* ============================================================
   Landing pública · Plataforma WhatsApp · David Ortiz Agencia
   Interacciones: nav, reveal, contadores y demo animada.
   ============================================================ */

(function () {
    'use strict';

    var nav = document.getElementById('nav');
    var progress = document.getElementById('scrollProgress');
    var backTop = document.getElementById('backTop');
    var toggle = document.getElementById('navToggle');
    var mobileMenu = document.getElementById('mobileMenu');

    /* ---------- Scroll: nav, progreso, botón arriba ---------- */
    function onScroll() {
        var y = window.scrollY || document.documentElement.scrollTop;
        var max = document.documentElement.scrollHeight - window.innerHeight;

        nav.classList.toggle('scrolled', y > 12);
        progress.style.width = (max > 0 ? (y / max) * 100 : 0) + '%';
        backTop.classList.toggle('show', y > 520);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    backTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    /* ---------- Menú móvil ---------- */
    function closeMenu() {
        mobileMenu.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.innerHTML = '<i class="fas fa-bars"></i>';
    }

    toggle.addEventListener('click', function () {
        var open = mobileMenu.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.innerHTML = open ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });

    mobileMenu.querySelectorAll('a').forEach(function (a) {
        a.addEventListener('click', closeMenu);
    });

    document.addEventListener('click', function (e) {
        if (mobileMenu.classList.contains('open') &&
            !mobileMenu.contains(e.target) &&
            !toggle.contains(e.target)) {
            closeMenu();
        }
    });

    /* ---------- Reveal al hacer scroll ---------- */
    var reveals = Array.prototype.slice.call(document.querySelectorAll('.reveal'));

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });

        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('in'); });
    }

    /* ---------- Contadores ---------- */
    var counters = Array.prototype.slice.call(document.querySelectorAll('.counter'));

    function animateCounter(el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        var duration = 1200;
        var start = null;

        function step(ts) {
            if (!start) start = ts;
            var p = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased);
            if (p < 1) requestAnimationFrame(step);
        }

        requestAnimationFrame(step);
    }

    if ('IntersectionObserver' in window) {
        var cio = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    cio.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        counters.forEach(function (el) { cio.observe(el); });
    } else {
        counters.forEach(function (el) { el.textContent = el.getAttribute('data-count'); });
    }

    /* ---------- Demo animada del hero: chat, campaña y reportes ---------- */
    var demoMain = document.querySelector('.demo-main');

    if (demoMain) {
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var demoScenes = Array.prototype.slice.call(demoMain.querySelectorAll('.demo-scene'));
        var demoNav = Array.prototype.slice.call(document.querySelectorAll('.app-nav .item[data-nav]'));

        var chatBubbles = {
            in1: document.getElementById('chatIn1'),
            typing: document.getElementById('chatTyping'),
            out1: document.getElementById('chatOut1'),
            tpl: document.getElementById('chatTpl'),
            in2: document.getElementById('chatIn2')
        };

        var campBar = document.getElementById('campBar');
        var campPct = document.getElementById('campPct');
        var campSent = document.getElementById('campSent');
        var campDelivered = document.getElementById('campDelivered');
        var campRead = document.getElementById('campRead');
        var campDone = document.getElementById('campDone');
        var campStatus = document.getElementById('campStatusText');
        var repBars = document.getElementById('repBars');

        var CAMP_TOTAL = 1248;
        var CAMP_DELIVERED = 1231;
        var CAMP_READ = 1082;

        var demoTimers = [];
        var campRaf = null;

        function demoAfter(ms, fn) {
            demoTimers.push(setTimeout(fn, ms));
        }

        function demoClearTimers() {
            demoTimers.forEach(clearTimeout);
            demoTimers = [];
            if (campRaf) {
                cancelAnimationFrame(campRaf);
                campRaf = null;
            }
        }

        function setActiveScene(name) {
            demoScenes.forEach(function (scene) {
                scene.classList.toggle('is-active', scene.getAttribute('data-scene') === name);
            });

            demoNav.forEach(function (item) {
                item.classList.toggle('active', item.getAttribute('data-nav') === name);
            });
        }

        function resetChat() {
            Object.keys(chatBubbles).forEach(function (key) {
                if (chatBubbles[key]) chatBubbles[key].classList.remove('show');
            });
        }

        function runChat() {
            resetChat();

            demoAfter(220, function () { chatBubbles.in1.classList.add('show'); });
            demoAfter(1050, function () { chatBubbles.typing.classList.add('show'); });
            demoAfter(2150, function () {
                chatBubbles.typing.classList.remove('show');
                chatBubbles.out1.classList.add('show');
            });
            demoAfter(3150, function () { chatBubbles.tpl.classList.add('show'); });
            demoAfter(4550, function () { chatBubbles.in2.classList.add('show'); });
        }

        function runCampaign() {
            if (campBar) campBar.style.width = '0%';
            if (campPct) campPct.textContent = '0%';
            if (campSent) campSent.textContent = '0';
            if (campDelivered) campDelivered.textContent = '0';
            if (campRead) campRead.textContent = '0';
            if (campDone) campDone.classList.remove('show');
            if (campStatus) campStatus.textContent = 'Enviando campaña...';

            var duration = 3400;
            var start = null;

            function frame(ts) {
                if (start === null) start = ts;
                var raw = Math.min((ts - start) / duration, 1);
                var eased = 1 - Math.pow(1 - raw, 3);

                if (campBar) campBar.style.width = (eased * 100).toFixed(1) + '%';
                if (campPct) campPct.textContent = Math.round(eased * 100) + '%';
                if (campSent) campSent.textContent = Math.round(eased * CAMP_TOTAL).toLocaleString('es-CO');
                if (campDelivered) campDelivered.textContent = Math.round(eased * CAMP_DELIVERED).toLocaleString('es-CO');
                if (campRead) campRead.textContent = Math.round(eased * CAMP_READ).toLocaleString('es-CO');

                if (raw < 1) {
                    campRaf = requestAnimationFrame(frame);
                } else {
                    campRaf = null;
                    if (campStatus) campStatus.textContent = 'Campaña finalizada';
                    if (campDone) campDone.classList.add('show');
                }
            }

            campRaf = requestAnimationFrame(frame);
        }

        function runReports() {
            if (!repBars) return;
            repBars.classList.remove('in');
            demoAfter(220, function () { repBars.classList.add('in'); });
        }

        var demoOrder = ['chat', 'campaign', 'reports'];
        var demoIndex = 0;

        function playScene(name) {
            demoClearTimers();
            setActiveScene(name);

            if (name === 'chat') {
                runChat();
                demoAfter(7600, playNext);
            } else if (name === 'campaign') {
                runCampaign();
                demoAfter(5600, playNext);
            } else {
                runReports();
                demoAfter(4800, playNext);
            }
        }

        function playNext() {
            demoIndex = (demoIndex + 1) % demoOrder.length;
            playScene(demoOrder[demoIndex]);
        }

        if (reduceMotion) {
            // Sin animación: dejar visibles todos los estados finales.
            setActiveScene('chat');
            Object.keys(chatBubbles).forEach(function (key) {
                if (chatBubbles[key]) chatBubbles[key].classList.add('show');
            });
            if (campBar) campBar.style.width = '100%';
            if (campPct) campPct.textContent = '100%';
            if (campSent) campSent.textContent = CAMP_TOTAL.toLocaleString('es-CO');
            if (campDelivered) campDelivered.textContent = CAMP_DELIVERED.toLocaleString('es-CO');
            if (campRead) campRead.textContent = CAMP_READ.toLocaleString('es-CO');
            if (campStatus) campStatus.textContent = 'Campaña finalizada';
            if (campDone) campDone.classList.add('show');
            if (repBars) repBars.classList.add('in');
        } else {
            playScene('chat');

            // Reinicia el ciclo al volver a la pestaña.
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    playScene('chat');
                }
            });
        }
    }

    /* ---------- Marquee: duplicar contenido para bucle continuo ---------- */
    var track = document.getElementById('stripTrack');
    if (track) {
        track.innerHTML += track.innerHTML;
    }
})();
