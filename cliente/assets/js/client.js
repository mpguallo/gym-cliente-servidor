/**
 * NODO 1 - CLIENTE
 *
 * Se ejecuta en el navegador. No tiene acceso a la base de datos: cada pantalla
 * se pide por HTTP al NODO 2 (SERVIDOR), que procesa en PHP/PostgreSQL y devuelve
 * el HTML del contenido. Este script lo muestra y reenvía clics y formularios
 * al servidor.
 */
(function () {
    'use strict';

    var SERVER_URL = ((window.APP_CONFIG && window.APP_CONFIG.serverUrl) || 'http://localhost:8000').replace(/\/$/, '');
    var MAX_LOG_ROWS = 15;

    var content = document.getElementById('content');
    var logBody = document.getElementById('comm-log-body');
    var stateEl = document.getElementById('node-state');

    document.getElementById('client-origin').textContent = window.location.origin;
    document.getElementById('server-origin').textContent = SERVER_URL;

    // Selector de color de acento (Esmeralda / Volt Lima)
    function applyAccent(accent) {
        if (accent === 'lime') {
            document.documentElement.setAttribute('data-accent', 'lime');
        } else {
            document.documentElement.removeAttribute('data-accent');
            accent = 'emerald';
        }
        try { localStorage.setItem('fitlife_accent', accent); } catch (e) {}
        document.querySelectorAll('[data-set-accent]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-set-accent') === accent);
        });
    }
    var savedAccent = 'emerald';
    try { savedAccent = localStorage.getItem('fitlife_accent') || 'emerald'; } catch (e) {}
    applyAccent(savedAccent);
    document.querySelectorAll('[data-set-accent]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyAccent(btn.getAttribute('data-set-accent'));
        });
    });

    var clockTimer = null;

    /** Muestra si el servidor responde. */
    function setState(ok, text) {
        stateEl.textContent = text;
        stateEl.className = 'node-state ' + (ok ? 'ok' : 'fail');
    }

    /** Agrega una fila al registro de comunicación (solo textContent: sin HTML). */
    function addLog(method, url, status, ms, servedBy) {
        var row = document.createElement('tr');
        var cells = [
            new Date().toLocaleTimeString(),
            method,
            url,
            String(status),
            ms + ' ms',
            servedBy
        ];
        cells.forEach(function (text, i) {
            var td = document.createElement('td');
            td.textContent = text;
            if (i === 3) {
                td.className = (status >= 200 && status < 400) ? 'st-ok' : 'st-fail';
            }
            row.appendChild(td);
        });
        logBody.insertBefore(row, logBody.firstChild);
        while (logBody.children.length > MAX_LOG_ROWS) {
            logBody.removeChild(logBody.lastChild);
        }
    }

    /** Extrae "controller=...&action=..." de un enlace/acción del HTML del servidor. */
    function queryOf(href) {
        if (!href) { return null; }
        var u;
        try { u = new URL(href, SERVER_URL + '/'); } catch (e) { return null; }
        if (!u.searchParams.get('controller')) { return null; }
        return u.search.slice(1);
    }

    /** CLIENTE → SERVIDOR: envía la petición HTTP y devuelve el HTML recibido. */
    async function requestToServer(query, method, body) {
        var url = SERVER_URL + '/index.php?' + query;
        var init = {
            method: method,
            mode: 'cors',
            credentials: 'omit',
            headers: { 'X-Requested-With': 'ClienteGimnasio' }
        };
        if (body) {
            init.body = body.toString();
            init.headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }

        var started = performance.now();
        try {
            var res = await fetch(url, init);
            var html = await res.text();
            var servedBy = res.headers.get('X-Served-By') || '(sin cabecera)';
            addLog(method, res.url.replace(SERVER_URL, ''), res.status, Math.round(performance.now() - started), servedBy);
            setState(res.ok, res.ok ? 'Conectado: ' + servedBy : 'El servidor respondió HTTP ' + res.status);
            return { html: html, finalQuery: new URL(res.url).search.slice(1) };
        } catch (err) {
            addLog(method, '/index.php?' + query, 'ERROR', Math.round(performance.now() - started), 'sin respuesta');
            setState(false, 'No se puede conectar con el NODO 2');
            return {
                html: '<div class="alert alert-error">No se pudo conectar con el servidor (' +
                      SERVER_URL.replace(/[<>&"]/g, '') + '). ¿Está encendido el Nodo 2?</div>',
                finalQuery: query
            };
        }
    }

    /** Muestra la respuesta del servidor en la página. */
    function render(result) {
        content.innerHTML = result.html;
        window.scrollTo(0, 0);

        var controller = new URLSearchParams(result.finalQuery).get('controller');
        document.querySelectorAll('#nav .nav-link').forEach(function (link) {
            link.classList.toggle('active', link.dataset.controller === controller);
        });
        document.querySelectorAll('#mobile-dock a[data-controller]').forEach(function (link) {
            link.classList.toggle('is-active', !link.classList.contains('dock-fab') && link.dataset.controller === controller);
        });
        if (result.finalQuery) {
            history.replaceState(null, '', '#' + result.finalQuery);
        }

        // Solo los mensajes de éxito desaparecen solos; los errores se quedan visibles
        content.querySelectorAll('.alert-success').forEach(function (alertEl) {
            setTimeout(function () { alertEl.remove(); }, 5000);
        });

        // Reloj en vivo y saludo dinámico
        if (clockTimer) { clearInterval(clockTimer); clockTimer = null; }
        var clockEl = content.querySelector('[data-live-clock]');
        var greetEl = content.querySelector('[data-dynamic-greeting]');
        if (clockEl || greetEl) {
            var tickClock = function () {
                var now = new Date();
                if (clockEl) {
                    clockEl.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
                }
                if (greetEl) {
                    var h = now.getHours();
                    greetEl.textContent = h < 12 ? '¡Buenos días, Recepción! 💪' : (h < 19 ? '¡Buenas tardes, Recepción! 💪' : '¡Buenas noches, Recepción! 💪');
                }
            };
            tickClock();
            clockTimer = setInterval(tickClock, 15000);
        }

        // Carrusel interactivo del Hero en Dashboard
        var heroCard = content.querySelector('[data-hero-slides]');
        if (heroCard) {
            var slides = [];
            try { slides = JSON.parse(heroCard.getAttribute('data-hero-slides') || '[]'); } catch (e) { slides = []; }
            var titleEl = heroCard.querySelector('[data-hero-title]');
            var descEl = heroCard.querySelector('[data-hero-desc]');
            var timeEl = heroCard.querySelector('[data-hero-time]');
            var capEl = heroCard.querySelector('[data-hero-capacity]');
            var instEl = heroCard.querySelector('[data-hero-instructor]');
            var daysEl = heroCard.querySelector('[data-hero-days]');
            var chipCapEl = heroCard.querySelector('[data-hero-chip-cap]');
            var dots = heroCard.querySelectorAll('[data-hero-dot]');

            dots.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.getAttribute('data-hero-dot'), 10) || 0;
                    var s = slides[idx];
                    if (!s) { return; }
                    heroCard.style.backgroundImage = "url('" + s.img + "')";
                    if (titleEl) { titleEl.textContent = s.name; }
                    if (descEl) { descEl.textContent = s.desc; }
                    if (timeEl) { timeEl.textContent = s.time; }
                    if (capEl) { capEl.textContent = s.capacity; }
                    if (instEl) { instEl.textContent = s.instructor; }
                    if (daysEl) { daysEl.textContent = s.days; }
                    if (chipCapEl) { chipCapEl.textContent = s.capacity; }
                    dots.forEach(function (d, i) { d.classList.toggle('is-active', i === idx); });
                });
            });
        }

        // Switcher del Entrenador Destacado (Spotlight)
        var spotlight = content.querySelector('[data-trainers]');
        if (spotlight) {
            var trainers = [];
            try { trainers = JSON.parse(spotlight.getAttribute('data-trainers') || '[]'); } catch (e) { trainers = []; }
            var tName = spotlight.querySelector('[data-trainer-name]');
            var tSpec = spotlight.querySelector('[data-trainer-spec]');
            var tLink = spotlight.querySelector('[data-trainer-link]');
            var tabs = spotlight.querySelectorAll('[data-trainer-tab]');

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    var idx = parseInt(tab.getAttribute('data-trainer-tab'), 10) || 0;
                    var t = trainers[idx];
                    if (!t) { return; }
                    if (t.img) { spotlight.style.backgroundImage = "url('" + t.img + "')"; }
                    if (tName) { tName.textContent = t.name; }
                    if (tSpec) { tSpec.textContent = t.spec; }
                    if (tLink) {
                        tLink.setAttribute('href', t.id > 0 ? '/index.php?controller=instructor&action=edit&id=' + t.id : '/index.php?controller=instructor&action=index');
                    }
                    tabs.forEach(function (b, i) { b.classList.toggle('is-active', i === idx); });
                });
            });
        }

        // Buscador rápido en dashboard
        var quickForm = content.querySelector('[data-quick-jump]');
        if (quickForm) {
            var quickInput = quickForm.querySelector('[data-dashboard-search]');
            var routes = [
                ['miembro', 'member'], ['socio', 'member'],
                ['instructor', 'instructor'], ['coach', 'instructor'], ['entrenador', 'instructor'],
                ['clase', 'class'], ['yoga', 'class'], ['cross', 'class'], ['pilates', 'class'], ['box', 'class'], ['spin', 'class'], ['zumba', 'class'],
                ['rutina', 'routine'], ['ejercicio', 'routine'],
                ['dieta', 'diet'], ['nutri', 'diet'], ['comida', 'diet'],
                ['acceso', 'access'], ['entrada', 'access'], ['salida', 'access'],
                ['pago', 'payment'], ['membres', 'payment'], ['cobro', 'payment'],
                ['servicio', 'service'],
                ['producto', 'product'], ['stock', 'product'], ['prote', 'product'],
                ['casillero', 'locker'], ['locker', 'locker']
            ];
            quickForm.addEventListener('submit', function (e) {
                e.preventDefault();
                var q = (quickInput ? quickInput.value : '').trim().toLowerCase();
                var target = 'member';
                for (var i = 0; i < routes.length; i++) {
                    if (q.indexOf(routes[i][0]) !== -1) { target = routes[i][1]; break; }
                }
                go('controller=' + encodeURIComponent(target) + '&action=index');
            });
        }

        // Filtrado instantáneo de tablas en el cliente
        var searchInput = content.querySelector('[data-table-search]');
        var table = content.querySelector('[data-searchable-table]');
        if (searchInput && table) {
            searchInput.addEventListener('input', function () {
                var term = searchInput.value.trim().toLowerCase();
                table.querySelectorAll('tbody tr').forEach(function (tr) {
                    if (tr.querySelector('.text-center')) { return; }
                    var text = tr.textContent.toLowerCase();
                    tr.style.display = text.indexOf(term) !== -1 ? '' : 'none';
                });
            });
        }

        // Autocompletar monto según membresía en formulario de pagos
        var membershipSelect = content.querySelector('#membership_type_id');
        var amountInput = content.querySelector('#amount');
        if (membershipSelect && amountInput) {
            membershipSelect.addEventListener('change', function () {
                var opt = this.options[this.selectedIndex];
                var price = opt && opt.getAttribute('data-price');
                if (price && !amountInput.value) {
                    amountInput.value = parseFloat(price).toFixed(2);
                }
            });
        }
    }

    // Cada navegación recibe un número; si el usuario hace clic en otra opción antes de que
    // llegue la respuesta anterior, esa respuesta tardía se descarta y no pisa la pantalla nueva.
    var latestNavigation = 0;

    async function go(query, method, body) {
        var mine = ++latestNavigation;
        content.innerHTML = '<div class="loading-state"><span class="loading-spinner" aria-hidden="true"></span>Cargando desde el servidor...</div>';
        var result = await requestToServer(query, method || 'GET', body);
        if (mine !== latestNavigation) { return; }
        render(result);
    }

    // Menú principal y dock móvil
    function handleNavClick(e) {
        var link = e.target.closest('a[data-controller]');
        if (!link) { return; }
        e.preventDefault();
        var action = link.dataset.action || 'index';
        go('controller=' + encodeURIComponent(link.dataset.controller) + '&action=' + encodeURIComponent(action));
    }
    document.querySelector('.sidebar').addEventListener('click', handleNavClick);
    var mobileDock = document.getElementById('mobile-dock');
    if (mobileDock) {
        mobileDock.addEventListener('click', handleNavClick);
    }

    // Enlaces dentro del contenido que envió el servidor (Nuevo, Editar, Cancelar...)
    content.addEventListener('click', function (e) {
        var link = e.target.closest('a[href]');
        if (!link || e.defaultPrevented) { return; }
        var query = queryOf(link.getAttribute('href'));
        if (!query) { return; }
        e.preventDefault();
        go(query);
    });

    // Formularios del contenido: se envían al servidor con fetch (POST)
    content.addEventListener('submit', function (e) {
        if (e.defaultPrevented) { return; } // el usuario canceló el confirm() de "Eliminar"
        var form = e.target;
        var query = queryOf(form.getAttribute('action'));
        if (!query) { return; }
        e.preventDefault();
        var method = (form.getAttribute('method') || 'GET').toUpperCase();
        go(query, method, method === 'POST' ? new URLSearchParams(new FormData(form)) : null);
    });

    // Pantalla inicial (o la que indique el hash al recargar)
    var initial = window.location.hash.slice(1);
    go(queryOf('/index.php?' + initial) ? initial : 'controller=dashboard&action=index');
})();
