/**
 * JavaScript - CLIENTE (FitLife × Bento)
 *
 * Interactividad en el navegador:
 * - Selector de color de acento (Esmeralda / Volt Lima) con persistencia
 * - Reloj en vivo y saludo dinámico según hora
 * - Carrusel de clase destacada (Hero) + selector de Entrenador Destacado
 * - Buscador rápido y filtrado instantáneo en tablas
 * - Autocompletado de monto de membresía y validación previa
 */

(function() {
    'use strict';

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
        // Switcher Tarjetas / Tabla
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

        // Vista previa en vivo del Pase Digital FitLife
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

    // Aplicar acento guardado antes de pintar
    function applyAccent(accent) {
        if (accent === 'lime') {
            document.documentElement.setAttribute('data-accent', 'lime');
        } else {
            document.documentElement.removeAttribute('data-accent');
            accent = 'emerald';
        }
        try { localStorage.setItem('fitlife_accent', accent); } catch (e) {}
        document.querySelectorAll('[data-set-accent]').forEach(function(btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-set-accent') === accent);
        });
    }

    var savedAccent = 'emerald';
    try { savedAccent = localStorage.getItem('fitlife_accent') || 'emerald'; } catch (e) {}
    applyAccent(savedAccent);

    document.addEventListener('DOMContentLoaded', function() {
        applyAccent(savedAccent);

        // 0. Selector de tema en sidebar
        document.querySelectorAll('[data-set-accent]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                applyAccent(btn.getAttribute('data-set-accent'));
            });
        });

        // 1. Reloj en vivo y saludo dinámico
        var clockEl = document.querySelector('[data-live-clock]');
        var greetEl = document.querySelector('[data-dynamic-greeting]');
        function updateClock() {
            var now = new Date();
            if (clockEl) {
                var hh = String(now.getHours()).padStart(2, '0');
                var mm = String(now.getMinutes()).padStart(2, '0');
                clockEl.textContent = hh + ':' + mm;
            }
            if (greetEl) {
                var h = now.getHours();
                var text = h < 12 ? '¡Buenos días, Recepción! 💪' : (h < 19 ? '¡Buenas tardes, Recepción! 💪' : '¡Buenas noches, Recepción! 💪');
                greetEl.textContent = text;
            }
        }
        if (clockEl || greetEl) {
            updateClock();
            setInterval(updateClock, 15000);
        }

        // 2. Carrusel del banner Hero
        var heroCard = document.querySelector('[data-hero-slides]');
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

            dots.forEach(function(btn) {
                btn.addEventListener('click', function() {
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
                    dots.forEach(function(d, i) { d.classList.toggle('is-active', i === idx); });
                });
            });
        }

        // 3. Switcher del Entrenador Destacado (Spotlight)
        var spotlight = document.querySelector('[data-trainers]');
        if (spotlight) {
            var trainers = [];
            try { trainers = JSON.parse(spotlight.getAttribute('data-trainers') || '[]'); } catch (e) { trainers = []; }
            var nameEl = spotlight.querySelector('[data-trainer-name]');
            var specEl = spotlight.querySelector('[data-trainer-spec]');
            var linkEl = spotlight.querySelector('[data-trainer-link]');
            var tabs = spotlight.querySelectorAll('[data-trainer-tab]');

            tabs.forEach(function(tab) {
                tab.addEventListener('click', function() {
                    var idx = parseInt(tab.getAttribute('data-trainer-tab'), 10) || 0;
                    var t = trainers[idx];
                    if (!t) { return; }
                    if (t.img) { spotlight.style.backgroundImage = "url('" + t.img + "')"; }
                    if (nameEl) { nameEl.textContent = t.name; }
                    if (specEl) { specEl.textContent = t.spec; }
                    if (linkEl) {
                        linkEl.setAttribute('href', t.id > 0 ? '/index.php?controller=instructor&action=edit&id=' + t.id : '/index.php?controller=instructor&action=index');
                    }
                    tabs.forEach(function(b, i) { b.classList.toggle('is-active', i === idx); });
                });
            });
        }

        // 4. Buscador rápido de módulos en el dashboard
        var quickForm = document.querySelector('[data-quick-jump]');
        if (quickForm) {
            var input = quickForm.querySelector('[data-dashboard-search]');
            var controllerField = quickForm.querySelector('input[name="controller"]');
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
            quickForm.addEventListener('submit', function() {
                var q = (input ? input.value : '').trim().toLowerCase();
                var target = 'member';
                for (var i = 0; i < routes.length; i++) {
                    if (q.indexOf(routes[i][0]) !== -1) {
                        target = routes[i][1];
                        break;
                    }
                }
                if (controllerField) {
                    controllerField.value = target;
                }
            });
        }

        // 5. Filtrado instantáneo en tablas (búsqueda + filtro por estado)
        var searchInput = document.querySelector('[data-table-search]');
        if (searchInput) {
            searchInput.addEventListener('input', function() { applyTableFilters(document); });
        }
        document.querySelectorAll('[data-status-filter]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('[data-status-filter]').forEach(function(b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyTableFilters(document);
            });
        });
        initMembersEnhancements(document);
        initReceiptPreview(document);
        initRoleDescriptions(document);

        // 6. Autocompletar monto según membresía
        var membershipTypeSelect = document.getElementById('membership_type_id');
        var amountInput = document.getElementById('amount');
        if (membershipTypeSelect && amountInput) {
            membershipTypeSelect.addEventListener('change', function() {
                var selectedOption = this.options[this.selectedIndex];
                var price = selectedOption.getAttribute('data-price');
                if (price && !amountInput.value) {
                    amountInput.value = parseFloat(price).toFixed(2);
                }
            });
        }

        // 7. Auto-ocultar mensajes de éxito después de 5 segundos
        document.querySelectorAll('.alert-success').forEach(function(alertEl) {
            setTimeout(function() {
                alertEl.style.transition = 'opacity 0.5s';
                alertEl.style.opacity = '0';
                setTimeout(function() { alertEl.remove(); }, 500);
            }, 5000);
        });

        // 8. Validación básica en cliente antes de enviar
        document.querySelectorAll('form.form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                var requiredFields = form.querySelectorAll('[required]');
                var isValid = true;
                requiredFields.forEach(function(field) {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('error');
                    } else {
                        field.classList.remove('error');
                    }
                });
                if (!isValid) {
                    e.preventDefault();
                    alert('Por favor, complete todos los campos requeridos');
                }
            });
        });
    });
})();
