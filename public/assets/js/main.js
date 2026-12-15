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

        // 5. Filtrado instantáneo en tablas
        var searchInput = document.querySelector('[data-table-search]');
        var table = document.querySelector('[data-searchable-table]');
        if (searchInput && table) {
            searchInput.addEventListener('input', function() {
                var term = searchInput.value.trim().toLowerCase();
                table.querySelectorAll('tbody tr').forEach(function(tr) {
                    if (tr.querySelector('.text-center')) { return; }
                    var text = tr.textContent.toLowerCase();
                    tr.style.display = text.indexOf(term) !== -1 ? '' : 'none';
                });
            });
        }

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
