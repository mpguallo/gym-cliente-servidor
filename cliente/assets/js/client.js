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
        if (result.finalQuery) {
            history.replaceState(null, '', '#' + result.finalQuery);
        }

        // Solo los mensajes de éxito desaparecen solos; los errores se quedan visibles
        content.querySelectorAll('.alert-success').forEach(function (alertEl) {
            setTimeout(function () { alertEl.remove(); }, 5000);
        });
    }

    // Cada navegación recibe un número; si el usuario hace clic en otra opción antes de que
    // llegue la respuesta anterior, esa respuesta tardía se descarta y no pisa la pantalla nueva.
    var latestNavigation = 0;

    async function go(query, method, body) {
        var mine = ++latestNavigation;
        content.innerHTML = '<p>Cargando desde el servidor...</p>';
        var result = await requestToServer(query, method || 'GET', body);
        if (mine !== latestNavigation) { return; }
        render(result);
    }

    // Menú principal
    document.querySelector('.sidebar').addEventListener('click', function (e) {
        var link = e.target.closest('a[data-controller]');
        if (!link) { return; }
        e.preventDefault();
        go('controller=' + encodeURIComponent(link.dataset.controller) + '&action=index');
    });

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
