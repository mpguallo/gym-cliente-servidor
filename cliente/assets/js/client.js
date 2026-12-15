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

    /** Filtra las filas y tarjetas por texto y por estado (solo en el navegador). */
    function applyTableFilters(root) {
        var table = root.querySelector('[data-searchable-table]');
        var cards = root.querySelectorAll('[data-member-item]');
        if (!table && !cards.length) { return; }
        var input = root.querySelector('[data-table-search]');
        var term = input ? input.value.trim().toLowerCase() : '';
        var active = root.querySelector('[data-status-filter].is-active');
        var status = active ? active.getAttribute('data-status-filter') : 'all';
        var shown = 0;

        if (table) {
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                if (tr.classList.contains('no-results') || tr.querySelector('.text-center')) { return; }
                var okText = tr.textContent.toLowerCase().indexOf(term) !== -1;
                var okStatus = status === 'all' || tr.getAttribute('data-status') === status;
                tr.style.display = (okText && okStatus) ? '' : 'none';
                if (okText && okStatus) { shown++; }
            });
            var empty = table.querySelector('.no-results');
            if (empty) { empty.hidden = shown !== 0; }
        }

        if (cards.length) {
            var shownCards = 0;
            cards.forEach(function (card) {
                var blob = (card.getAttribute('data-search') || card.textContent).toLowerCase();
                var okText = blob.indexOf(term) !== -1;
                var okStatus = status === 'all' || card.getAttribute('data-status') === status;
                card.style.display = (okText && okStatus) ? '' : 'none';
                if (okText && okStatus) { shownCards++; }
            });
            var cardsEmpty = root.querySelector('[data-cards-empty]');
            if (cardsEmpty) { cardsEmpty.hidden = shownCards !== 0; }
            shown = shownCards;
        }

        var countEl = root.querySelector('[data-visible-count]');
        if (countEl) { countEl.textContent = String(shown); }
    }

    /** Recibo en vivo del formulario de pagos (solo en el navegador). */
    function initReceiptPreview(root) {
        var wrap = root.querySelector('[data-receipt-form]');
        if (!wrap) { return; }
        var memberSel = wrap.querySelector('#member_id');
        var typeSel = wrap.querySelector('#membership_type_id');
        var amountIn = wrap.querySelector('#amount');
        var dateIn = wrap.querySelector('#payment_date');
        var methodSel = wrap.querySelector('#payment_method');
        var out = {
            amount: wrap.querySelector('[data-rc-amount]'),
            member: wrap.querySelector('[data-rc-member]'),
            type: wrap.querySelector('[data-rc-type]'),
            date: wrap.querySelector('[data-rc-date]'),
            method: wrap.querySelector('[data-rc-method]')
        };
        var monthsEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        function money(v) {
            var n = parseFloat(v);
            if (isNaN(n)) { n = 0; }
            var parts = n.toFixed(2).split('.');
            return '$' + parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + parts[1];
        }
        function pickedText(sel, empty) {
            var opt = sel && sel.options[sel.selectedIndex];
            return opt && opt.value ? (opt.getAttribute('data-name') || opt.textContent.trim()) : empty;
        }
        function sync() {
            if (out.amount) { out.amount.textContent = money(amountIn ? amountIn.value : 0); }
            if (out.member) { out.member.textContent = pickedText(memberSel, 'Sin seleccionar'); }
            if (out.type) { out.type.textContent = pickedText(typeSel, 'Sin seleccionar'); }
            if (out.method && methodSel) { out.method.textContent = methodSel.options[methodSel.selectedIndex].textContent.trim(); }
            if (out.date && dateIn) {
                var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateIn.value || '');
                out.date.textContent = m ? parseInt(m[3], 10) + ' ' + monthsEs[parseInt(m[2], 10) - 1] + ' ' + m[1] : '—';
            }
        }
        [memberSel, typeSel, amountIn, dateIn, methodSel].forEach(function (el) {
            if (!el) { return; }
            el.addEventListener('input', sync);
            // el autocompletado del monto se aplica justo después del cambio de membresía
            el.addEventListener('change', function () { sync(); setTimeout(sync, 0); });
        });
        sync();
    }

    /** Muestra la descripción del rol elegido en el formulario de usuarios. */
    function initRoleDescriptions(root) {
        var sel = root.querySelector('[data-role-select]');
        if (!sel) { return; }
        var sync = function () {
            root.querySelectorAll('[data-role-desc]').forEach(function (el) {
                el.hidden = el.getAttribute('data-role-desc') !== sel.value;
            });
        };
        sel.addEventListener('change', sync);
        sync();
    }

    function initMembersEnhancements(root) {
        var switchBtns = root.querySelectorAll('[data-view-switch]');
        var panels = root.querySelectorAll('[data-view-panel]');
        if (switchBtns.length && panels.length) {
            var setView = function (mode) {
                if (mode !== 'table' && mode !== 'cards') { mode = 'cards'; }
                try { localStorage.setItem('fitlife_members_view', mode); } catch (e) {}
                switchBtns.forEach(function (b) {
                    var on = b.getAttribute('data-view-switch') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-view-panel') !== mode;
                });
            };
            var savedView = 'cards';
            try { savedView = localStorage.getItem('fitlife_members_view') || 'cards'; } catch (e) {}
            setView(savedView);
            switchBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-view-switch'));
                });
            });
        }

        var passWrap = root.querySelector('[data-member-pass-form]');
        if (passWrap) {
            var nameIn = passWrap.querySelector('#name');
            var emailIn = passWrap.querySelector('#email');
            var phoneIn = passWrap.querySelector('#phone');
            var dateIn = passWrap.querySelector('#registration_date') || passWrap.querySelector('#hire_date');
            var specIn = passWrap.querySelector('#specialization');
            var pSpec = passWrap.querySelector('[data-pass-spec]');
            var monthsEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
            var fmtDate = function (v) {
                var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v || '');
                return m ? parseInt(m[3], 10) + ' ' + monthsEs[parseInt(m[2], 10) - 1] + ' ' + m[1] : '—';
            };
            var statusIn = passWrap.querySelector('#status');
            var pAvatar = passWrap.querySelector('[data-pass-avatar]');
            var pName = passWrap.querySelector('[data-pass-name]');
            var pEmail = passWrap.querySelector('[data-pass-email]');
            var pPhone = passWrap.querySelector('[data-pass-phone]');
            var pDate = passWrap.querySelector('[data-pass-date]');
            var pBadge = passWrap.querySelector('[data-pass-badge]');
            var statusMap = {
                active: ['Activo', 'badge-success'],
                inactive: ['Inactivo', 'badge-inactive'],
                suspended: ['Suspendido', 'badge-suspended']
            };

            var syncPass = function () {
                var n = nameIn ? nameIn.value.trim() : '';
                if (pName) { pName.textContent = n || pName.getAttribute('data-default') || 'Nuevo Socio'; }
                if (pAvatar) {
                    var parts = n ? n.split(/\s+/) : [];
                    var ini = parts.slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('');
                    pAvatar.textContent = ini || pAvatar.getAttribute('data-default') || 'NM';
                }
                if (pEmail && emailIn) { pEmail.textContent = emailIn.value.trim() || pEmail.getAttribute('data-default') || 'socio@email.com'; }
                if (pPhone && phoneIn) { pPhone.textContent = phoneIn.value.trim() || '—'; }
                if (pDate && dateIn) { pDate.textContent = fmtDate(dateIn.value); }
                if (pSpec && specIn) {
                    var sv = specIn.value.trim();
                    pSpec.textContent = sv || pSpec.getAttribute('data-pass-spec-empty') || '';
                    pSpec.classList.toggle('is-empty', !sv);
                }
                if (pBadge && statusIn) {
                    var meta = statusMap[statusIn.value] || statusMap.active;
                    pBadge.textContent = meta[0];
                    pBadge.className = 'badge ' + meta[1];
                }
            };
            [nameIn, emailIn, phoneIn, dateIn, statusIn, specIn].forEach(function (el) {
                if (el) {
                    el.addEventListener('input', syncPass);
                    el.addEventListener('change', syncPass);
                }
            });
            syncPass();
        }
    }

    // Sesión: el SERVIDOR entrega un token en la cabecera X-Session-Token y el cliente lo reenvía
    // en cada petición (sessionStorage: se borra al cerrar la pestaña). No se usan cookies porque
    // el servidor está en otro origen. Los permisos los decide siempre el SERVIDOR.
    var TOKEN_KEY = 'gym_session_token';
    function getToken() {
        try { return sessionStorage.getItem(TOKEN_KEY) || ''; } catch (e) { return ''; }
    }
    function setToken(t) {
        try { if (t) { sessionStorage.setItem(TOKEN_KEY, t); } } catch (e) {}
    }

    var ROLE_LABELS = { admin: 'Administrador', receptionist: 'Recepcionista' };

    /** Muestra el usuario en el menú, o la pantalla de acceso si no hay sesión. */
    function applyUser(user) {
        document.body.classList.toggle('is-guest', !user);
        // El menú de administración solo se muestra al administrador (el servidor igual lo exige)
        document.querySelectorAll('[data-admin-only]').forEach(function (el) {
            el.hidden = !(user && user.role === 'admin');
        });
        if (!user) { return; }
        var nameEl = document.getElementById('user-name');
        var roleEl = document.getElementById('user-role');
        var avatarEl = document.getElementById('user-avatar');
        if (nameEl) { nameEl.textContent = user.name; }
        if (roleEl) { roleEl.textContent = ROLE_LABELS[user.role] || user.role; }
        if (avatarEl) { avatarEl.textContent = user.name.slice(0, 2).toUpperCase(); }
    }

    // Modo demostración: la barra de nodos y el registro de comunicación son evidencia para
    // mostrar la arquitectura, no parte de la interfaz de uso. Se activan con ?demo=1 en la URL
    // (y se desactivan con ?demo=0); la elección se recuerda en este navegador.
    var DEMO_KEY = 'fitlife_demo';
    var demoParam = new URLSearchParams(window.location.search).get('demo');
    try {
        if (demoParam === '1') { localStorage.setItem(DEMO_KEY, '1'); }
        if (demoParam === '0') { localStorage.removeItem(DEMO_KEY); }
        document.body.classList.toggle('demo-mode', localStorage.getItem(DEMO_KEY) === '1');
    } catch (e) {
        document.body.classList.toggle('demo-mode', demoParam === '1');
    }

    // En modo demostración el registro de comunicación se muestra solo si se pide
    var toggleComm = document.getElementById('toggle-comm');
    function setCommVisible(on) {
        document.body.classList.toggle('show-comm', on);
        if (toggleComm) {
            toggleComm.setAttribute('aria-expanded', on ? 'true' : 'false');
            toggleComm.textContent = on ? 'Ocultar tráfico entre nodos' : 'Ver tráfico entre nodos';
        }
        try { localStorage.setItem('fitlife_show_comm', on ? '1' : '0'); } catch (e) {}
    }
    var savedComm = false;
    try { savedComm = localStorage.getItem('fitlife_show_comm') === '1'; } catch (e) {}
    setCommVisible(savedComm);
    if (toggleComm) {
        toggleComm.addEventListener('click', function () {
            setCommVisible(!document.body.classList.contains('show-comm'));
            if (document.body.classList.contains('show-comm')) {
                document.getElementById('comm-log').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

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

        var token = getToken();
        if (token) { init.headers['X-Session-Token'] = token; }

        var started = performance.now();
        try {
            var res = await fetch(url, init);
            var html = await res.text();
            var servedBy = res.headers.get('X-Served-By') || '(sin cabecera)';
            setToken(res.headers.get('X-Session-Token'));
            var userName = res.headers.get('X-User-Name');
            var user = userName ? { name: decodeURIComponent(userName), role: res.headers.get('X-User-Role') || '' } : null;
            addLog(method, res.url.replace(SERVER_URL, ''), res.status, Math.round(performance.now() - started), servedBy);
            setState(res.status < 500, res.status < 500 ? 'Conectado: ' + servedBy : 'El servidor respondió HTTP ' + res.status);
            return { html: html, finalQuery: new URL(res.url).search.slice(1), user: user };
        } catch (err) {
            addLog(method, '/index.php?' + query, 'ERROR', Math.round(performance.now() - started), 'sin respuesta');
            setState(false, 'No se puede conectar con el NODO 2');
            return {
                html: '<div class="alert alert-error">No se pudo conectar con el servidor (' +
                      SERVER_URL.replace(/[<>&"]/g, '') + '). ¿Está encendido el Nodo 2?</div>',
                finalQuery: query,
                user: undefined
            };
        }
    }

    /** Muestra la respuesta del servidor en la página. */
    function render(result) {
        content.innerHTML = result.html;
        window.scrollTo(0, 0);
        if (result.user !== undefined) { applyUser(result.user); }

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

        // Filtrado instantáneo de tablas en el cliente (búsqueda + filtro por estado)
        var searchInput = content.querySelector('[data-table-search]');
        if (searchInput) {
            searchInput.addEventListener('input', function () { applyTableFilters(content); });
        }
        content.querySelectorAll('[data-status-filter]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                content.querySelectorAll('[data-status-filter]').forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyTableFilters(content);
            });
        });
        initMembersEnhancements(content);
        initReceiptPreview(content);
        initRoleDescriptions(content);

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

    // Cerrar sesión (POST al servidor, que destruye la sesión)
    var logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function () {
            go('controller=auth&action=logout', 'POST', new URLSearchParams());
        });
    }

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
