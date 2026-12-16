<?php
/**
 * Vista: Inicio de sesión · FitLife Obsidian Split-Stage Portal
 *
 * CLIENTE: formulario que envía correo y contraseña al SERVIDOR por POST.
 * La contraseña nunca se guarda en el navegador; el SERVIDOR la valida contra su hash.
 */
require_once __DIR__ . '/../layouts/header.php';
$success = $_GET['success'] ?? '';
?>

<section class="auth-portal" data-auth-portal aria-label="Portal de acceso FitLife">
    <!-- Lado Izquierdo: Escenario Atmosférico FitLife -->
    <div class="auth-stage">
        <div class="auth-stage-top">
            <div class="auth-stage-brand">
                <img src="/assets/img/logo.svg" alt="FitLife" width="38" height="38">
                <div>
                    <span class="brand-name">FitLife</span>
                    <span class="brand-sub">Entrena · Cuida · Logra más</span>
                </div>
            </div>
            <span class="auth-live-pill"><i aria-hidden="true"></i> FitLife OS · En línea</span>
        </div>

        <div class="auth-stage-bottom">
            <h1 class="auth-stage-headline">Tu gimnasio, <span>bajo control total</span></h1>
            <p class="auth-stage-copy">Administra socios, rutinas biomecánicas, clases en vivo, tesorería, servicios y casilleros desde una sola plataforma inteligente.</p>

            <div class="auth-stage-chips">
                <div class="auth-mini-chip">
                    <strong>⚡ Tiempo Real</strong>
                    <span>Arquitectura 2 Nodos</span>
                </div>
                <div class="auth-mini-chip">
                    <strong>🛡️ Roles RBAC</strong>
                    <span>Admin & Recepción</span>
                </div>
                <div class="auth-mini-chip">
                    <strong>📊 PostgreSQL</strong>
                    <span>Datos 100% en vivo</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Lado Derecho: Panel de Autenticación Glass -->
    <div class="auth-panel">
        <span class="auth-kicker">Acceso seguro</span>
        <h2>Bienvenido de vuelta</h2>
        <p class="auth-panel-sub">Ingresa tus credenciales para acceder al panel de gestión.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-inline-error" role="alert">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="/index.php?controller=auth&action=login" class="auth-form" autocomplete="on">
            <div class="auth-field">
                <label for="email">Correo electrónico</label>
                <div class="auth-input-wrap">
                    <span class="auth-input-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 7l9 6 9-6"/></svg>
                    </span>
                    <input type="email" id="email" name="email" required maxlength="100" autofocus
                           autocomplete="username" placeholder="nombre@gimnasio.com"
                           value="<?php echo htmlspecialchars($email); ?>">
                </div>
            </div>

            <div class="auth-field">
                <label for="password">Contraseña</label>
                <div class="auth-input-wrap">
                    <span class="auth-input-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    </span>
                    <input type="password" id="password" name="password" required maxlength="200"
                           autocomplete="current-password" placeholder="••••••••">
                    <button type="button" class="auth-pass-toggle" data-toggle-pass aria-label="Mostrar u ocultar contraseña" title="Mostrar contraseña">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="auth-cta">
                Iniciar Sesión
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>

        <div class="auth-divider">Acceso rápido de demostración</div>

        <div class="auth-quick-roles" role="group" aria-label="Autocompletar credenciales de demostración">
            <button type="button" class="auth-role-card" data-fill-email="admin@gimnasio.com" data-fill-pass="Admin123!">
                <span class="auth-rc-top">
                    <span class="auth-rc-name">Administrador</span>
                    <span class="auth-rc-badge is-admin">Full CRUD</span>
                </span>
                <span class="auth-rc-mail">admin@gimnasio.com</span>
                <span class="auth-rc-hint">Control total de módulos</span>
            </button>

            <button type="button" class="auth-role-card" data-fill-email="recepcion@gimnasio.com" data-fill-pass="Recepcion123!">
                <span class="auth-rc-top">
                    <span class="auth-rc-name">Recepcionista</span>
                    <span class="auth-rc-badge is-rec">Operación</span>
                </span>
                <span class="auth-rc-mail">recepcion@gimnasio.com</span>
                <span class="auth-rc-hint">Socios, pagos, accesos y lockers</span>
            </button>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
