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

    // Colapsar / expandir Sidebar (Modo Mini-Rail)
    function applySidebarCollapsed(collapsed) {
        document.body.classList.toggle('sidebar-collapsed', !!collapsed);
        try { localStorage.setItem('fitlife_sidebar_collapsed', collapsed ? '1' : '0'); } catch (e) {}
        document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
            btn.setAttribute('title', collapsed ? 'Expandir menú' : 'Contraer menú');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    }
    var savedCollapsed = false;
    try { savedCollapsed = localStorage.getItem('fitlife_sidebar_collapsed') === '1'; } catch (e) {}
    applySidebarCollapsed(savedCollapsed);
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applySidebarCollapsed(!document.body.classList.contains('sidebar-collapsed'));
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
                var match = okText && okStatus;
                tr.setAttribute('data-filter-hidden', match ? '0' : '1');
                tr.style.display = match ? '' : 'none';
                if (match) { shown++; }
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
        applyPagination(root, 1);
    }

    function initLockersView(root) {
        var filterBtns = root.querySelectorAll('[data-locker-filter]');
        var viewBtns = root.querySelectorAll('[data-locker-view]');
        var panels = root.querySelectorAll('[data-locker-panel]');
        var searchIn = root.querySelector('[data-locker-search]');
        var items = root.querySelectorAll('[data-locker-item]');
        var rows = root.querySelectorAll('[data-locker-row]');
        if (!items.length && !rows.length && !viewBtns.length) { return; }

        var activeStatus = 'all';
        var countEl = root.querySelector('[data-visible-count]');
        var emptyMap = root.querySelector('[data-lockers-empty]');
        var emptyList = root.querySelector('[data-lockers-list-empty]');

        var applyLockerFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shown = 0;

            items.forEach(function (card) {
                var okStatus = activeStatus === 'all' || card.getAttribute('data-status') === activeStatus;
                var okText = !term || (card.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okStatus && okText;
                card.style.display = vis ? '' : 'none';
                if (vis) { shown++; }
            });

            root.querySelectorAll('[data-zone-card]').forEach(function (zone) {
                var anyVis = false;
                zone.querySelectorAll('[data-locker-item]').forEach(function (it) {
                    if (it.style.display !== 'none') { anyVis = true; }
                });
                zone.style.display = anyVis ? '' : 'none';
            });

            var shownRows = 0;
            rows.forEach(function (tr) {
                var okStatus = activeStatus === 'all' || tr.getAttribute('data-status') === activeStatus;
                var okText = !term || (tr.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okStatus && okText;
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownRows++; }
            });

            if (emptyMap) { emptyMap.hidden = shown > 0; }
            if (emptyList) { emptyList.hidden = shownRows > 0; }
            if (countEl) { countEl.textContent = String(items.length ? shown : shownRows); }
        };

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeStatus = btn.getAttribute('data-locker-filter') || 'all';
                filterBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyLockerFilters();
            });
        });

        if (searchIn) {
            searchIn.addEventListener('input', applyLockerFilters);
        }

        if (viewBtns.length && panels.length) {
            var setMode = function (mode) {
                if (mode !== 'list' && mode !== 'map') { mode = 'map'; }
                try { localStorage.setItem('fitlife_lockers_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-locker-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-locker-panel') !== mode;
                });
            };
            var saved = 'map';
            try { saved = localStorage.getItem('fitlife_lockers_view') || 'map'; } catch (e) {}
            setMode(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setMode(btn.getAttribute('data-locker-view'));
                });
            });
        }

        root.querySelectorAll('[data-zone-jump]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                var targetId = trigger.getAttribute('data-zone-jump');
                if (!targetId) { return; }
                root.querySelectorAll('[data-zone-card]').forEach(function (z) {
                    z.classList.toggle('is-highlighted', z.id === targetId);
                });
                root.querySelectorAll('.zone-jump-pill').forEach(function (p) {
                    p.classList.toggle('is-active', p.getAttribute('data-zone-jump') === targetId);
                });
                var el = document.getElementById(targetId);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        });
    }

    function initProductsView(root) {
        var catBtns = root.querySelectorAll('[data-cat-filter]');
        var viewBtns = root.querySelectorAll('[data-prod-view]');
        var panels = root.querySelectorAll('[data-prod-panel]');
        var searchIn = root.querySelector('[data-prod-search]');
        var cards = root.querySelectorAll('[data-prod-card]');
        var rows = root.querySelectorAll('[data-prod-row]');
        if (!cards.length && !rows.length && !viewBtns.length) { return; }

        var activeCat = 'all';
        var activeStock = 'all';
        var countEl = root.querySelector('[data-visible-count]');
        var emptyCatalog = root.querySelector('[data-prods-empty]');
        var emptyTable = root.querySelector('[data-prods-table-empty]');
        var shelves = root.querySelectorAll('[data-shelf-card]');
        var kpiBtns = root.querySelectorAll('[data-prod-kpi]');
        var jumpTriggers = root.querySelectorAll('[data-shelf-jump]');

        var applyProdFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shown = 0;
            cards.forEach(function (card) {
                var okCat = activeCat === 'all' || card.getAttribute('data-category') === activeCat;
                var okStock = activeStock === 'all' || card.getAttribute('data-stock-state') === activeStock;
                var okText = !term || (card.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okCat && okStock && okText;
                card.style.display = vis ? '' : 'none';
                if (vis) { shown++; }
            });
            shelves.forEach(function (sh) {
                var anyVis = false;
                sh.querySelectorAll('[data-prod-card]').forEach(function (c) {
                    if (c.style.display !== 'none') { anyVis = true; }
                });
                sh.style.display = anyVis ? '' : 'none';
            });
            var shownRows = 0;
            rows.forEach(function (tr) {
                var okCat = activeCat === 'all' || tr.getAttribute('data-category') === activeCat;
                var okStock = activeStock === 'all' || tr.getAttribute('data-stock-state') === activeStock;
                var okText = !term || (tr.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okCat && okStock && okText;
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownRows++; }
            });
            if (emptyCatalog) { emptyCatalog.hidden = shown > 0; }
            if (emptyTable) { emptyTable.hidden = shownRows > 0; }
            if (countEl) { countEl.textContent = String(cards.length ? shown : shownRows); }
        };

        var selectCat = function (cat) {
            activeCat = cat || 'all';
            catBtns.forEach(function (b) {
                var on = (b.getAttribute('data-cat-filter') || 'all') === activeCat;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            applyProdFilters();
        };

        catBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                selectCat(btn.getAttribute('data-cat-filter') || 'all');
            });
        });

        kpiBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeStock = btn.getAttribute('data-prod-kpi') || 'all';
                kpiBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                if (activeStock === 'all') {
                    selectCat('all');
                } else {
                    applyProdFilters();
                }
            });
        });

        jumpTriggers.forEach(function (el) {
            el.addEventListener('click', function () {
                var targetId = el.getAttribute('data-shelf-jump');
                if (!targetId) { return; }
                var cat = el.getAttribute('data-shelf-cat');
                if (activeCat !== 'all' && activeCat !== cat) {
                    selectCat('all');
                }
                if (activeStock !== 'all') {
                    activeStock = 'all';
                    kpiBtns.forEach(function (b) {
                        var on = b.getAttribute('data-prod-kpi') === 'all';
                        b.classList.toggle('is-active', on);
                        b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    });
                    applyProdFilters();
                }
                var target = root.querySelector('#' + targetId) || document.getElementById(targetId);
                if (!target) { return; }
                shelves.forEach(function (sh) { sh.classList.remove('is-highlighted'); });
                target.classList.add('is-highlighted');
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () { target.classList.remove('is-highlighted'); }, 2200);
            });
        });

        if (searchIn) {
            searchIn.addEventListener('input', applyProdFilters);
        }

        if (viewBtns.length && panels.length) {
            var setMode = function (mode) {
                if (mode !== 'table' && mode !== 'catalog') { mode = 'catalog'; }
                try { localStorage.setItem('fitlife_products_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-prod-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-prod-panel') !== mode;
                });
            };
            var saved = 'catalog';
            try { saved = localStorage.getItem('fitlife_products_view') || 'catalog'; } catch (e) {}
            setMode(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setMode(btn.getAttribute('data-prod-view'));
                });
            });
        }
    }

    function initRoutinesView(root) {
        var hub = root.querySelector('[data-rt-root]');
        if (!hub) { return; }

        var searchIn = hub.querySelector('[data-rt-search]');
        var bioZones = hub.querySelectorAll('.bio-zone[data-bio-zone]');
        var bioCallouts = hub.querySelectorAll('.bio-callout[data-bio-zone]');
        var muscleBtns = hub.querySelectorAll('[data-rt-muscle-filter]');
        var typeBtns = hub.querySelectorAll('[data-rt-type-filter]');
        var dayBtns = hub.querySelectorAll('[data-rt-day-toggle]');
        var dayCols = hub.querySelectorAll('[data-rt-day-col]');
        var resetBtn = hub.querySelector('[data-rt-reset]');
        var viewBtns = hub.querySelectorAll('[data-rt-view]');
        var panels = hub.querySelectorAll('[data-rt-panel]');

        var flowCards = hub.querySelectorAll('[data-rt-card]');
        var matrixCards = hub.querySelectorAll('[data-rt-matrix-card]');
        var listRows = hub.querySelectorAll('[data-rt-row]');

        var countEl = hub.querySelector('[data-rt-visible-count]');
        var statusEl = hub.querySelector('[data-rt-status-text]');
        var flowEmpty = hub.querySelector('[data-rt-flow-empty]');
        var matrixEmpty = hub.querySelector('[data-rt-matrix-empty]');
        var listEmpty = hub.querySelector('[data-rt-list-empty]');

        var activeZone = 'all';
        var activeMuscle = 'all';
        var activeType = 'all';
        var activeDay = 'all';

        var syncVisuals = function () {
            bioZones.forEach(function (z) {
                var id = z.getAttribute('data-bio-zone');
                z.classList.toggle('is-selected', activeZone === id);
                z.classList.toggle('is-dimmed', activeZone !== 'all' && activeZone !== id);
            });
            bioCallouts.forEach(function (c) {
                var id = c.getAttribute('data-bio-zone');
                c.classList.toggle('is-selected', activeZone === id);
            });
            muscleBtns.forEach(function (b) {
                var on = b.getAttribute('data-rt-muscle-filter') === activeMuscle;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            typeBtns.forEach(function (b) {
                var on = b.getAttribute('data-rt-type-filter') === activeType;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            dayBtns.forEach(function (b) {
                var on = b.getAttribute('data-rt-day-toggle') === activeDay;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        };

        var matches = function (el, term) {
            if (activeZone !== 'all' && el.getAttribute('data-zone') !== activeZone) { return false; }
            if (activeMuscle !== 'all' && el.getAttribute('data-muscle') !== activeMuscle) { return false; }
            if (activeType !== 'all' && el.getAttribute('data-type') !== activeType) { return false; }
            if (activeDay !== 'all' && el.getAttribute('data-day') !== activeDay) { return false; }
            if (term && (el.getAttribute('data-search') || '').indexOf(term) === -1) { return false; }
            return true;
        };

        var applyFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shown = 0;
            flowCards.forEach(function (c) {
                var vis = matches(c, term);
                c.style.display = vis ? '' : 'none';
                if (vis) { shown++; }
            });
            dayCols.forEach(function (col) {
                var any = false;
                col.querySelectorAll('[data-rt-card]').forEach(function (c) {
                    if (c.style.display !== 'none') { any = true; }
                });
                col.style.display = any ? '' : 'none';
            });
            var shownM = 0;
            matrixCards.forEach(function (c) {
                var vis = matches(c, term);
                c.style.display = vis ? '' : 'none';
                if (vis) { shownM++; }
            });
            var shownL = 0;
            listRows.forEach(function (tr) {
                var vis = matches(tr, term);
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownL++; }
            });
            if (flowEmpty) { flowEmpty.hidden = shown > 0; }
            if (matrixEmpty) { matrixEmpty.hidden = shownM > 0; }
            if (listEmpty) { listEmpty.hidden = shownL > 0; }
            if (countEl) { countEl.textContent = String(shown); }
            if (statusEl) {
                statusEl.textContent = 'Mostrando flujo de ' + shown + (shown === 1 ? ' registro activo' : ' registros activos');
            }
            syncVisuals();
        };

        var toggleZone = function (zone) {
            activeZone = activeZone === zone ? 'all' : zone;
            activeMuscle = 'all';
            applyFilters();
        };

        bioZones.forEach(function (z) {
            z.addEventListener('click', function () { toggleZone(z.getAttribute('data-bio-zone')); });
            z.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleZone(z.getAttribute('data-bio-zone')); }
            });
        });
        bioCallouts.forEach(function (c) {
            c.addEventListener('click', function () { toggleZone(c.getAttribute('data-bio-zone')); });
        });

        muscleBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var m = btn.getAttribute('data-rt-muscle-filter');
                activeMuscle = activeMuscle === m ? 'all' : m;
                activeZone = 'all';
                applyFilters();
            });
        });

        typeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var t = btn.getAttribute('data-rt-type-filter');
                activeType = activeType === t ? 'all' : t;
                applyFilters();
            });
        });

        dayBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = btn.getAttribute('data-rt-day-toggle');
                activeDay = activeDay === d ? 'all' : d;
                applyFilters();
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                activeZone = 'all';
                activeMuscle = 'all';
                activeType = 'all';
                activeDay = 'all';
                if (searchIn) { searchIn.value = ''; }
                applyFilters();
            });
        }

        if (searchIn) {
            searchIn.addEventListener('input', applyFilters);
        }

        if (viewBtns.length && panels.length) {
            var setView = function (mode) {
                if (mode !== 'flow' && mode !== 'matrix' && mode !== 'list') { mode = 'flow'; }
                try { localStorage.setItem('fitlife_routines_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-rt-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-rt-panel') !== mode;
                });
            };
            var savedView = 'flow';
            try { savedView = localStorage.getItem('fitlife_routines_view') || 'flow'; } catch (e) {}
            setView(savedView);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-rt-view'));
                });
            });
        }
    }

    function initCrudFormPreview(root) {
        var wrap = root.querySelector('[data-crud-preview-root]');
        if (!wrap) { return; }
        var route = wrap.getAttribute('data-crud-preview-root');

        if (route === 'locker') {
            var numIn = wrap.querySelector('#number');
            var locIn = wrap.querySelector('#location');
            var stIn = wrap.querySelector('#status');
            var memIn = wrap.querySelector('#member_id');
            var dtIn = wrap.querySelector('#assigned_date');
            var unit = wrap.querySelector('[data-lp-unit]');
            var badge = wrap.querySelector('[data-lp-badge]');
            var codeEl = wrap.querySelector('[data-lp-code]');
            var ledEl = wrap.querySelector('[data-lp-led-text]');
            var hazardEl = wrap.querySelector('[data-lp-hazard]');
            var ownerEl = wrap.querySelector('[data-lp-owner]');
            var locEl = wrap.querySelector('[data-lp-loc]');
            var kvLoc = wrap.querySelector('[data-lp-kv-loc]');
            var kvDate = wrap.querySelector('[data-lp-kv-date]');
            var stLabels = { available: 'Disponible', occupied: 'Ocupado', maintenance: 'Mantenimiento' };
            var ledLabels = { available: 'LIBRE', occupied: 'PIN', maintenance: 'MANT' };

            var syncLocker = function () {
                var st = (stIn && stIn.value) || 'available';
                var num = (numIn && numIn.value.trim()) || 'A-01';
                var loc = (locIn && locIn.value.trim()) || 'Sin ubicación';
                var memOpt = memIn && memIn.selectedIndex > 0 ? memIn.options[memIn.selectedIndex].textContent.trim() : '';
                var dt = dtIn && dtIn.value ? dtIn.value.split('-').reverse().join('/') : '—';

                if (unit) { unit.className = 'locker-unit locker-preview-unit is-' + st; }
                if (badge) {
                    badge.className = 'badge badge-' + st;
                    badge.textContent = stLabels[st] || st;
                }
                if (codeEl) { codeEl.textContent = num; }
                if (ledEl) { ledEl.textContent = ledLabels[st] || 'LIBRE'; }
                if (hazardEl) { hazardEl.hidden = st !== 'maintenance'; }
                if (ownerEl) {
                    ownerEl.textContent = memOpt || (st === 'maintenance' ? 'Fuera de servicio' : (st === 'available' ? 'Sin asignar' : 'Sin socio'));
                }
                if (locEl) { locEl.textContent = loc; }
                if (kvLoc) { kvLoc.textContent = loc; }
                if (kvDate) { kvDate.textContent = dt; }
            };

            [numIn, locIn, stIn, memIn, dtIn].forEach(function (el) {
                if (el) {
                    el.addEventListener('input', syncLocker);
                    el.addEventListener('change', syncLocker);
                }
            });
            syncLocker();
        } else if (route === 'diet') {
            var mealIn = wrap.querySelector('#meal_type');
            var dayIn = wrap.querySelector('#day_of_week');
            var mIn = wrap.querySelector('#member_id');
            var descIn = wrap.querySelector('#description');
            var calIn = wrap.querySelector('#calories');
            var pImg = wrap.querySelector('[data-dp-photo]');
            var pDay = wrap.querySelector('[data-dp-day]');
            var pMeal = wrap.querySelector('[data-dp-meal]');
            var pDesc = wrap.querySelector('[data-dp-desc]');
            var pMem = wrap.querySelector('[data-dp-member]');
            var pCal = wrap.querySelector('[data-dp-cal]');
            var photos = {
                breakfast: '/assets/img/meal-breakfast.jpg',
                snack_am: '/assets/img/meal-snack.jpg',
                lunch: '/assets/img/meal-lunch.jpg',
                snack_pm: '/assets/img/meal-snack.jpg',
                dinner: '/assets/img/meal-dinner.jpg'
            };

            var syncDiet = function () {
                if (pImg && mealIn) { pImg.src = photos[mealIn.value] || photos.breakfast; }
                if (pMeal && mealIn && mealIn.selectedIndex > 0) { pMeal.textContent = mealIn.options[mealIn.selectedIndex].textContent.trim(); }
                if (pDay && dayIn && dayIn.selectedIndex > 0) { pDay.textContent = dayIn.options[dayIn.selectedIndex].textContent.trim(); }
                if (pMem && mIn) { pMem.textContent = mIn.selectedIndex > 0 ? mIn.options[mIn.selectedIndex].textContent.trim() : 'Sin seleccionar'; }
                if (pDesc && descIn) { pDesc.textContent = descIn.value.trim() || 'Describe los ingredientes o porciones del menú...'; }
                if (pCal && calIn) { pCal.textContent = (calIn.value.trim() || '0') + ' kcal'; }
            };

            [mealIn, dayIn, mIn, descIn, calIn].forEach(function (el) {
                if (el) {
                    el.addEventListener('input', syncDiet);
                    el.addEventListener('change', syncDiet);
                }
            });
            syncDiet();
        }
    }

    function applyPagination(root, page) {
        var card = root.querySelector('[data-paginated-card]');
        if (!card) { return; }
        var pageSize = parseInt(card.getAttribute('data-page-size'), 10) || 8;
        var table = card.querySelector('table[data-searchable-table]');
        if (!table) { return; }
        var infoEl = card.querySelector('[data-pager-info]');
        var ctrlEl = card.querySelector('[data-pager-controls]');

        var matching = [];
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            if (tr.classList.contains('no-results') || tr.querySelector('.text-center')) { return; }
            if (tr.getAttribute('data-filter-hidden') === '1') {
                tr.style.display = 'none';
                return;
            }
            matching.push(tr);
        });

        var total = matching.length;
        var totalPages = Math.max(1, Math.ceil(total / pageSize));
        var cur = Math.min(Math.max(1, page || 1), totalPages);
        var start = (cur - 1) * pageSize;
        var end = Math.min(total, start + pageSize);

        matching.forEach(function (tr, i) {
            tr.style.display = (i >= start && i < end) ? '' : 'none';
        });

        if (infoEl) {
            infoEl.textContent = total > 0
                ? ('Mostrando ' + (start + 1) + ' - ' + end + ' de ' + total + ' registros')
                : 'Mostrando 0 registros';
        }
        if (ctrlEl) {
            ctrlEl.innerHTML = '';
            if (totalPages <= 1) { return; }
            var mkBtn = function (label, targetPage, active, disabled) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'pager-btn' + (active ? ' is-active' : '');
                b.textContent = label;
                b.disabled = !!disabled;
                b.addEventListener('click', function () { applyPagination(root, targetPage); });
                return b;
            };
            ctrlEl.appendChild(mkBtn('‹', cur - 1, false, cur <= 1));
            for (var p = 1; p <= totalPages; p++) {
                ctrlEl.appendChild(mkBtn(String(p), p, p === cur, false));
            }
            ctrlEl.appendChild(mkBtn('›', cur + 1, false, cur >= totalPages));
        }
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
        wrap.querySelectorAll('[data-pay-pick]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var v = btn.getAttribute('data-pay-pick');
                if (methodSel && v) {
                    methodSel.value = v;
                    methodSel.dispatchEvent(new Event('change'));
                }
                wrap.querySelectorAll('[data-pay-pick]').forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
            });
        });
        sync();
    }

    function initPaymentsView(root) {
        var hub = root.querySelector('[data-pay-root]');
        if (!hub) { return; }

        var searchIn = hub.querySelector('[data-pay-search]');
        var methodBtns = hub.querySelectorAll('[data-pay-method]');
        var viewBtns = hub.querySelectorAll('[data-pay-view]');
        var panels = hub.querySelectorAll('[data-pay-panel]');
        var rows = hub.querySelectorAll('[data-pay-row]');
        var cards = hub.querySelectorAll('[data-pay-card]');
        var countEl = hub.querySelector('[data-pay-visible-count]');
        var emptyLedger = hub.querySelector('[data-pay-ledger-empty]');
        var emptyCards = hub.querySelector('[data-pay-cards-empty]');
        var printBtn = hub.querySelector('[data-pay-print]');

        var tk = {
            code: hub.querySelector('[data-tk-code]'),
            amount: hub.querySelector('[data-tk-amount]'),
            member: hub.querySelector('[data-tk-member]'),
            email: hub.querySelector('[data-tk-email]'),
            plan: hub.querySelector('[data-tk-plan]'),
            date: hub.querySelector('[data-tk-date]'),
            method: hub.querySelector('[data-tk-method]'),
            note: hub.querySelector('[data-tk-note]')
        };

        var activeMethod = 'all';

        var selectTx = function (el) {
            if (!el) { return; }
            var id = el.getAttribute('data-pay-id');
            rows.forEach(function (r) { r.classList.toggle('is-selected', r.getAttribute('data-pay-id') === id); });
            cards.forEach(function (c) { c.classList.toggle('is-selected', c.getAttribute('data-pay-id') === id); });
            if (tk.code)   { tk.code.textContent = el.getAttribute('data-tx-code') || 'PAY-0000'; }
            if (tk.amount) { tk.amount.textContent = el.getAttribute('data-tx-amount') || '$0,00'; }
            if (tk.member) { tk.member.textContent = el.getAttribute('data-tx-member') || '—'; }
            if (tk.email)  { tk.email.textContent = el.getAttribute('data-tx-email') || '—'; }
            if (tk.plan)   { tk.plan.textContent = el.getAttribute('data-tx-plan') || '—'; }
            if (tk.date)   { tk.date.textContent = el.getAttribute('data-tx-date') || '—'; }
            if (tk.method) { tk.method.textContent = el.getAttribute('data-tx-method') || '—'; }
            if (tk.note) {
                var n = (el.getAttribute('data-tx-note') || '').trim();
                tk.note.textContent = n || 'Sin observaciones adicionales registradas.';
            }
        };

        rows.forEach(function (r) { r.addEventListener('click', function () { selectTx(r); }); });
        cards.forEach(function (c) { c.addEventListener('click', function () { selectTx(c); }); });

        var applyPayFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shownR = 0;
            var firstVis = null;
            rows.forEach(function (tr) {
                var okM = activeMethod === 'all' || tr.getAttribute('data-method') === activeMethod;
                var okT = !term || (tr.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okM && okT;
                tr.style.display = vis ? '' : 'none';
                if (vis) {
                    shownR++;
                    if (!firstVis) { firstVis = tr; }
                }
            });
            var shownC = 0;
            cards.forEach(function (c) {
                var okM = activeMethod === 'all' || c.getAttribute('data-method') === activeMethod;
                var okT = !term || (c.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okM && okT;
                c.style.display = vis ? '' : 'none';
                if (vis) { shownC++; }
            });
            if (emptyLedger) { emptyLedger.hidden = shownR > 0; }
            if (emptyCards)  { emptyCards.hidden = shownC > 0; }
            if (countEl)     { countEl.textContent = String(rows.length ? shownR : shownC); }
            if (firstVis)    { selectTx(firstVis); }
        };

        methodBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeMethod = btn.getAttribute('data-pay-method') || 'all';
                methodBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyPayFilters();
            });
        });

        if (searchIn) {
            searchIn.addEventListener('input', applyPayFilters);
        }

        if (viewBtns.length && panels.length) {
            var setView = function (mode) {
                if (mode !== 'ledger' && mode !== 'cards') { mode = 'ledger'; }
                try { localStorage.setItem('fitlife_payments_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-pay-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-pay-panel') !== mode;
                });
            };
            var saved = 'ledger';
            try { saved = localStorage.getItem('fitlife_payments_view') || 'ledger'; } catch (e) {}
            setView(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-pay-view'));
                });
            });
        }

        if (printBtn) {
            printBtn.addEventListener('click', function () {
                window.print();
            });
        }
    }

    function initServicesView(root) {
        var hub = root.querySelector('[data-srv-root]');
        if (!hub) { return; }

        var searchIn = hub.querySelector('[data-srv-search]');
        var laneBtns = hub.querySelectorAll('[data-srv-lane-filter]');
        var statusBtn = hub.querySelector('[data-srv-status-cycle]');
        var viewBtns = hub.querySelectorAll('[data-srv-view]');
        var panels = hub.querySelectorAll('[data-srv-panel]');
        var lanes = hub.querySelectorAll('[data-srv-lane]');
        var cards = hub.querySelectorAll('[data-srv-card]');
        var rows = hub.querySelectorAll('[data-srv-row]');
        var countEl = hub.querySelector('[data-srv-visible-count]');
        var emptyMap = hub.querySelector('[data-srv-map-empty]');
        var emptyCompact = hub.querySelector('[data-srv-compact-empty]');

        var activeLane = 'all';
        var statusCycle = ['all', 'active', 'inactive'];
        var statusLabels = { all: 'Estado: Todos', active: 'Estado: Activos', inactive: 'Estado: Inactivos' };
        var statusIdx = 0;

        var applySrvFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var activeStatus = statusCycle[statusIdx];
            var shown = 0;
            cards.forEach(function (c) {
                var okL = activeLane === 'all' || c.getAttribute('data-lane') === activeLane;
                var okS = activeStatus === 'all' || c.getAttribute('data-status') === activeStatus;
                var okT = !term || (c.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okL && okS && okT;
                c.style.display = vis ? '' : 'none';
                if (vis) { shown++; }
            });
            lanes.forEach(function (ln) {
                var laneKey = ln.getAttribute('data-srv-lane');
                var any = false;
                ln.querySelectorAll('[data-srv-card]').forEach(function (c) {
                    if (c.style.display !== 'none') { any = true; }
                });
                var showLane = (activeLane === 'all' || activeLane === laneKey) && (any || (!term && activeStatus === 'all'));
                ln.style.display = showLane ? '' : 'none';
            });
            var shownR = 0;
            rows.forEach(function (tr) {
                var okL = activeLane === 'all' || tr.getAttribute('data-lane') === activeLane;
                var okS = activeStatus === 'all' || tr.getAttribute('data-status') === activeStatus;
                var okT = !term || (tr.getAttribute('data-search') || '').indexOf(term) !== -1;
                var vis = okL && okS && okT;
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownR++; }
            });
            if (emptyMap) { emptyMap.hidden = shown > 0; }
            if (emptyCompact) { emptyCompact.hidden = shownR > 0; }
            if (countEl) { countEl.textContent = String(cards.length ? shown : shownR); }
        };

        laneBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeLane = btn.getAttribute('data-srv-lane-filter') || 'all';
                laneBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applySrvFilters();
            });
        });

        if (statusBtn) {
            statusBtn.addEventListener('click', function () {
                statusIdx = (statusIdx + 1) % statusCycle.length;
                var st = statusCycle[statusIdx];
                statusBtn.textContent = statusLabels[st];
                statusBtn.classList.toggle('is-active', st !== 'all');
                statusBtn.setAttribute('aria-pressed', st !== 'all' ? 'true' : 'false');
                applySrvFilters();
            });
        }

        if (searchIn) {
            searchIn.addEventListener('input', applySrvFilters);
        }

        if (viewBtns.length && panels.length) {
            var setView = function (mode) {
                if (mode !== 'map' && mode !== 'compact') { mode = 'map'; }
                try { localStorage.setItem('fitlife_services_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-srv-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-srv-panel') !== mode;
                });
            };
            var saved = 'map';
            try { saved = localStorage.getItem('fitlife_services_view') || 'map'; } catch (e) {}
            setView(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-srv-view'));
                });
            });
        }
    }

    function initClassesView(root) {
        var hub = root.querySelector('[data-cls-root]');
        if (!hub) { return; }

        var searchIn = hub.querySelector('[data-cls-search]');
        var dayBtns = hub.querySelectorAll('[data-cls-day]');
        var shiftBtns = hub.querySelectorAll('[data-cls-shift]');
        var viewBtns = hub.querySelectorAll('[data-cls-view]');
        var panels = hub.querySelectorAll('[data-cls-panel]');
        var blocks = hub.querySelectorAll('[data-cls-block]');
        var items = hub.querySelectorAll('[data-cls-item]');
        var cards = hub.querySelectorAll('[data-cls-card]');
        var rows = hub.querySelectorAll('[data-cls-row]');

        var countEl = hub.querySelector('[data-cls-visible-count]');
        var emptyAgenda = hub.querySelector('[data-cls-agenda-empty]');
        var emptyCards = hub.querySelector('[data-cls-cards-empty]');
        var emptyTable = hub.querySelector('[data-cls-table-empty]');

        var sp = {
            bg: hub.querySelector('[data-sp-bg]'),
            cat: hub.querySelector('[data-sp-cat-out]'),
            room: hub.querySelector('[data-sp-room-out]'),
            name: hub.querySelector('[data-sp-name-out]'),
            time: hub.querySelector('[data-sp-time-out]'),
            days: hub.querySelector('[data-sp-days-out]'),
            desc: hub.querySelector('[data-sp-desc-out]'),
            cap: hub.querySelector('[data-sp-cap-out]'),
            kcal: hub.querySelector('[data-sp-kcal-out]'),
            coach: hub.querySelector('[data-sp-coach-out]'),
            init: hub.querySelector('[data-sp-init-out]'),
            edit: hub.querySelector('[data-sp-edit-link]'),
            del: hub.querySelector('[data-sp-delete-link]')
        };

        var activeDay = 'all';
        var activeShift = 'all';

        var selectSpot = function (el) {
            if (!el) { return; }
            var id = el.getAttribute('data-cls-id');
            items.forEach(function (i) { i.classList.toggle('is-selected', i.getAttribute('data-cls-id') === id); });
            if (sp.bg)    { sp.bg.style.backgroundImage = "url('" + (el.getAttribute('data-sp-img') || '') + "')"; }
            if (sp.cat)   { sp.cat.textContent = el.getAttribute('data-sp-cat') || ''; }
            if (sp.room)  { sp.room.textContent = el.getAttribute('data-sp-room') || ''; }
            if (sp.name)  { sp.name.textContent = el.getAttribute('data-sp-name') || ''; }
            if (sp.time)  { sp.time.textContent = el.getAttribute('data-sp-time') || ''; }
            if (sp.days)  { sp.days.textContent = el.getAttribute('data-sp-days') || ''; }
            if (sp.desc)  { sp.desc.textContent = el.getAttribute('data-sp-desc') || ''; }
            if (sp.cap)   { sp.cap.textContent = el.getAttribute('data-sp-cap') || ''; }
            if (sp.kcal)  { sp.kcal.textContent = el.getAttribute('data-sp-kcal') || ''; }
            if (sp.coach) { sp.coach.textContent = el.getAttribute('data-sp-coach') || ''; }
            if (sp.init)  { sp.init.textContent = el.getAttribute('data-sp-initials') || 'IN'; }
            if (sp.edit)  { sp.edit.setAttribute('href', el.getAttribute('data-sp-edit') || '#'); }
            if (sp.del)   { sp.del.setAttribute('href', el.getAttribute('data-sp-delete') || '#'); }
        };

        items.forEach(function (it) {
            it.addEventListener('click', function () { selectSpot(it); });
        });

        var matches = function (el, term) {
            if (activeDay !== 'all') {
                var ds = (el.getAttribute('data-days') || '').split(',');
                if (ds.indexOf(activeDay) === -1) { return false; }
            }
            if (activeShift !== 'all' && el.getAttribute('data-shift') !== activeShift) { return false; }
            if (term && (el.getAttribute('data-search') || '').indexOf(term) === -1) { return false; }
            return true;
        };

        var applyClsFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shownA = 0;
            var firstVis = null;
            items.forEach(function (it) {
                var vis = matches(it, term);
                it.style.display = vis ? '' : 'none';
                if (vis) {
                    shownA++;
                    if (!firstVis) { firstVis = it; }
                }
            });
            blocks.forEach(function (blk) {
                var any = false;
                blk.querySelectorAll('[data-cls-item]').forEach(function (it) {
                    if (it.style.display !== 'none') { any = true; }
                });
                blk.style.display = any ? '' : 'none';
            });
            var shownC = 0;
            cards.forEach(function (c) {
                var vis = matches(c, term);
                c.style.display = vis ? '' : 'none';
                if (vis) { shownC++; }
            });
            var shownT = 0;
            rows.forEach(function (tr) {
                var vis = matches(tr, term);
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownT++; }
            });
            if (emptyAgenda) { emptyAgenda.hidden = shownA > 0; }
            if (emptyCards)  { emptyCards.hidden = shownC > 0; }
            if (emptyTable)  { emptyTable.hidden = shownT > 0; }
            if (countEl)     { countEl.textContent = String(items.length ? shownA : shownT); }
            if (firstVis)    { selectSpot(firstVis); }
        };

        dayBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeDay = btn.getAttribute('data-cls-day') || 'all';
                dayBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyClsFilters();
            });
        });

        shiftBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeShift = btn.getAttribute('data-cls-shift') || 'all';
                shiftBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyClsFilters();
            });
        });

        if (searchIn) {
            searchIn.addEventListener('input', applyClsFilters);
        }

        if (viewBtns.length && panels.length) {
            var setView = function (mode) {
                if (mode !== 'agenda' && mode !== 'cards' && mode !== 'table') { mode = 'agenda'; }
                try { localStorage.setItem('fitlife_classes_view', mode); } catch (e) {}
                viewBtns.forEach(function (b) {
                    var on = b.getAttribute('data-cls-view') === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-cls-panel') !== mode;
                });
            };
            var saved = 'agenda';
            try { saved = localStorage.getItem('fitlife_classes_view') || 'agenda'; } catch (e) {}
            setView(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-cls-view'));
                });
            });
        }
    }

    function initInstructorsView(root) {
        var hub = root.querySelector('[data-inst-root]');
        if (!hub) { return; }

        var searchIn = hub.querySelector('[data-inst-search]');
        var specBtns = hub.querySelectorAll('[data-inst-spec]');
        var statusBtns = hub.querySelectorAll('[data-inst-status]');
        var viewBtns = hub.querySelectorAll('[data-inst-view]');
        var panels = hub.querySelectorAll('[data-inst-panel]');
        var cards = hub.querySelectorAll('[data-inst-card]');
        var calSlots = hub.querySelectorAll('[data-inst-cal-slot]');
        var rows = hub.querySelectorAll('[data-inst-row]');
        var jumpBtns = hub.querySelectorAll('[data-inst-jump-cal]');

        var countEl = hub.querySelector('[data-inst-visible-count]');
        var emptyShifts = hub.querySelector('[data-inst-shifts-empty]');
        var emptyTable = hub.querySelector('[data-inst-table-empty]');

        var activeSpec = 'all';
        var activeStatus = 'all';

        var matches = function (el, term) {
            if (activeSpec !== 'all' && el.getAttribute('data-spec') !== activeSpec) { return false; }
            if (activeStatus !== 'all' && el.getAttribute('data-status') !== activeStatus) { return false; }
            if (term && (el.getAttribute('data-search') || '').indexOf(term) === -1) { return false; }
            return true;
        };

        var applyInstFilters = function () {
            var term = searchIn ? searchIn.value.trim().toLowerCase() : '';
            var shownC = 0;
            cards.forEach(function (c) {
                var vis = matches(c, term);
                c.style.display = vis ? '' : 'none';
                if (vis) { shownC++; }
            });
            calSlots.forEach(function (sl) {
                sl.style.display = matches(sl, term) ? '' : 'none';
            });
            var shownR = 0;
            rows.forEach(function (tr) {
                var vis = matches(tr, term);
                tr.style.display = vis ? '' : 'none';
                if (vis) { shownR++; }
            });
            if (emptyShifts) { emptyShifts.hidden = shownC > 0; }
            if (emptyTable)  { emptyTable.hidden = shownR > 0; }
            if (countEl)     { countEl.textContent = shownC + ' Coach'; }
        };

        var setView = function (mode) {
            if (mode !== 'shifts' && mode !== 'calendar' && mode !== 'table') { mode = 'shifts'; }
            try { localStorage.setItem('fitlife_instructors_view', mode); } catch (e) {}
            viewBtns.forEach(function (b) {
                var on = b.getAttribute('data-inst-view') === mode;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            panels.forEach(function (p) {
                p.hidden = p.getAttribute('data-inst-panel') !== mode;
            });
        };

        specBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeSpec = btn.getAttribute('data-inst-spec') || 'all';
                if (activeSpec === 'all') {
                    activeStatus = 'all';
                    statusBtns.forEach(function (s) { s.classList.remove('is-active'); s.setAttribute('aria-pressed', 'false'); });
                }
                specBtns.forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyInstFilters();
            });
        });

        statusBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var st = btn.getAttribute('data-inst-status');
                activeStatus = activeStatus === st ? 'all' : st;
                statusBtns.forEach(function (b) {
                    var on = b.getAttribute('data-inst-status') === activeStatus;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                applyInstFilters();
            });
        });

        jumpBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var q = btn.getAttribute('data-inst-jump-cal') || '';
                if (searchIn) { searchIn.value = q; }
                setView('calendar');
                applyInstFilters();
            });
        });

        if (searchIn) {
            searchIn.addEventListener('input', applyInstFilters);
        }

        if (viewBtns.length && panels.length) {
            var saved = 'shifts';
            try { saved = localStorage.getItem('fitlife_instructors_view') || 'shifts'; } catch (e) {}
            setView(saved);
            viewBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setView(btn.getAttribute('data-inst-view'));
                });
            });
        }
    }

    function initAuthPortal(root) {
        var portal = root.querySelector('[data-auth-portal]');
        if (!portal) { return; }

        var emailIn = portal.querySelector('#email');
        var passIn = portal.querySelector('#password');
        var toggleBtn = portal.querySelector('[data-toggle-pass]');
        var roleBtns = portal.querySelectorAll('[data-fill-email]');

        if (toggleBtn && passIn) {
            toggleBtn.addEventListener('click', function () {
                var show = passIn.type === 'password';
                passIn.type = show ? 'text' : 'password';
                toggleBtn.setAttribute('title', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        }

        roleBtns.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                if (btn.tagName === 'A') { e.preventDefault(); }
                if (emailIn) { emailIn.value = btn.getAttribute('data-fill-email') || ''; }
                if (passIn)  { passIn.value = btn.getAttribute('data-fill-pass') || ''; }
                roleBtns.forEach(function (b) { b.classList.toggle('is-picked', b === btn); });
                var submitBtn = portal.querySelector('.auth-submit-v2, .auth-cta');
                if (submitBtn) { submitBtn.focus(); }
            });
        });

        var slidesRaw = portal.getAttribute('data-auth-slides');
        if (slidesRaw) {
            var slides = [];
            try { slides = JSON.parse(slidesRaw) || []; } catch (e) { slides = []; }
            if (slides.length > 1) {
                var idx = 0;
                var stage = portal.querySelector('[data-auth-stage]');
                var vidEl = portal.querySelector('[data-auth-video]');
                var tEl = portal.querySelector('[data-auth-slide-title]');
                var cEl = portal.querySelector('[data-auth-slide-copy]');
                var nEl = portal.querySelector('[data-auth-slide-idx]');
                if (vidEl) {
                    vidEl.muted = true;
                    try { var p = vidEl.play(); if (p && p.catch) { p.catch(function () {}); } } catch (e) {}
                }
                var showSlide = function (next) {
                    idx = (next + slides.length) % slides.length;
                    var s = slides[idx];
                    if (stage && s.img) { stage.style.backgroundImage = "url('" + s.img + "')"; }
                    if (vidEl) {
                        vidEl.classList.toggle('is-hidden', !s.video);
                        if (s.video) {
                            try { var p2 = vidEl.play(); if (p2 && p2.catch) { p2.catch(function () {}); } } catch (e) {}
                        }
                    }
                    if (tEl) { tEl.textContent = s.title || ''; }
                    if (cEl) { cEl.textContent = s.copy || ''; }
                    if (nEl) { nEl.textContent = String(idx + 1).padStart(2, '0'); }
                };
                var prevBtn = portal.querySelector('[data-auth-prev]');
                var nextBtn = portal.querySelector('[data-auth-next]');
                if (prevBtn) { prevBtn.addEventListener('click', function () { showSlide(idx - 1); }); }
                if (nextBtn) { nextBtn.addEventListener('click', function () { showSlide(idx + 1); }); }
            }
        }
    }

    function initToasts(root) {
        root.querySelectorAll('[data-fit-toast]').forEach(function (toast) {
            var dismiss = function () {
                if (toast.classList.contains('is-leaving')) { return; }
                toast.classList.add('is-leaving');
                setTimeout(function () { if (toast.parentNode) { toast.remove(); } }, 300);
            };
            var closeBtn = toast.querySelector('[data-toast-close]');
            if (closeBtn) { closeBtn.addEventListener('click', dismiss); }
            setTimeout(dismiss, 4500);
        });
    }

    function initLandingPage(root) {
        var lp = root.querySelector('[data-landing-page]');
        document.body.classList.toggle('is-landing', !!lp);
        if (!lp) { return; }

        var vid = lp.querySelector('[data-lp-video]');
        if (vid) {
            vid.muted = true;
            try { var p = vid.play(); if (p && p.catch) { p.catch(function () {}); } } catch (e) {}
        }

        lp.querySelectorAll('[data-lp-scroll]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var href = a.getAttribute('href') || '';
                if (href.charAt(0) === '#') {
                    var target = lp.querySelector(href) || document.querySelector(href);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            });
        });

        // Visor interactivo de clases en el dock inferior del Hero
        var hcRaw = lp.getAttribute('data-lp-hero-classes');
        if (hcRaw) {
            var hcList = [];
            try { hcList = JSON.parse(hcRaw) || []; } catch (e) { hcList = []; }
            if (hcList.length > 1) {
                var hcIdx = 0;
                var hcName = lp.querySelector('[data-lp-hc-name]');
                var hcTime = lp.querySelector('[data-lp-hc-time]');
                var hcMeta = lp.querySelector('[data-lp-hc-meta]');
                var showHc = function (next) {
                    hcIdx = (next + hcList.length) % hcList.length;
                    var item = hcList[hcIdx];
                    if (hcName) { hcName.textContent = item.name || ''; }
                    if (hcTime) { hcTime.textContent = item.time || ''; }
                    if (hcMeta) { hcMeta.textContent = 'Coach ' + (item.instructor || '') + ' · ' + (item.days || ''); }
                };
                var prevHc = lp.querySelector('[data-lp-hc-prev]');
                var nextHc = lp.querySelector('[data-lp-hc-next]');
                if (prevHc) { prevHc.addEventListener('click', function () { showHc(hcIdx - 1); }); }
                if (nextHc) { nextHc.addEventListener('click', function () { showHc(hcIdx + 1); }); }
            }
        }

        // Selector interactivo de Experiencia FitLife (4 zonas)
        var expTabs = lp.querySelectorAll('[data-lp-exp-tab]');
        var expPanels = lp.querySelectorAll('[data-lp-exp-panel]');
        expTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var id = tab.getAttribute('data-lp-exp-tab');
                expTabs.forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                expPanels.forEach(function (panel) {
                    var on = panel.getAttribute('data-lp-exp-panel') === id;
                    panel.hidden = !on;
                    panel.classList.toggle('is-active', on);
                });
            });
        });

        // Filtro interactivo de Disciplinas por día de la semana
        var dayPills = lp.querySelectorAll('[data-lp-day]');
        var classCards = lp.querySelectorAll('[data-lp-class-days]');
        var emptyMsg = lp.querySelector('[data-lp-classes-empty]');
        dayPills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                var day = pill.getAttribute('data-lp-day') || 'all';
                dayPills.forEach(function (b) { b.classList.toggle('is-active', b === pill); });
                var visible = 0;
                classCards.forEach(function (card) {
                    var days = (card.getAttribute('data-lp-class-days') || '').split(',');
                    var show = day === 'all' || days.indexOf(day) !== -1;
                    card.hidden = !show;
                    if (show) { visible++; }
                });
                if (emptyMsg) { emptyMsg.hidden = visible > 0; }
            });
        });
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
    function render(result, opts) {
        opts = opts || {};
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
            var nextHash = '#' + result.finalQuery;
            if (opts.replaceHistory || opts.fromHistory) {
                history.replaceState({ query: result.finalQuery }, '', nextHash);
            } else if (window.location.hash !== nextHash) {
                history.pushState({ query: result.finalQuery }, '', nextHash);
            }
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
                    var who = greetEl.getAttribute('data-greeting-name');
                    var sfx = who ? ', ' + who : '';
                    greetEl.textContent = (h < 12 ? '¡Buenos días' : (h < 19 ? '¡Buenas tardes' : '¡Buenas noches')) + sfx + '! 💪';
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
        initLockersView(content);
        initProductsView(content);
        initRoutinesView(content);
        initPaymentsView(content);
        initServicesView(content);
        initClassesView(content);
        initInstructorsView(content);
        initAuthPortal(content);
        initLandingPage(content);
        initToasts(content);
        initCrudFormPreview(content);
        applyPagination(content, 1);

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

    async function go(query, method, body, opts) {
        var mine = ++latestNavigation;
        content.innerHTML = '<div class="loading-state"><span class="loading-spinner" aria-hidden="true"></span>Cargando desde el servidor...</div>';
        var result = await requestToServer(query, method || 'GET', body);
        if (mine !== latestNavigation) { return; }
        render(result, opts);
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

    // Botón Atrás / Adelante del navegador (historial SPA real entre Landing, Login y módulos)
    window.addEventListener('popstate', function (e) {
        var q = (e.state && e.state.query) || window.location.hash.slice(1);
        var target = queryOf('/index.php?' + q) ? q : 'controller=home&action=index';
        go(target, 'GET', null, { fromHistory: true });
    });

    // Pantalla inicial (o la que indique el hash al recargar)
    var initial = window.location.hash.slice(1);
    go(queryOf('/index.php?' + initial) ? initial : 'controller=home&action=index', 'GET', null, { replaceHistory: true });
})();
