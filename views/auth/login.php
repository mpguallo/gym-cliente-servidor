<?php
/**
 * Vista: Inicio de sesión
 *
 * CLIENTE: formulario que envía correo y contraseña al SERVIDOR por POST.
 * La contraseña nunca se guarda en el navegador; el SERVIDOR la compara con su hash.
 */
require_once __DIR__ . '/../layouts/header.php';
$success = $_GET['success'] ?? '';
?>

<div class="auth-card">
    <div class="auth-brand">
        <img src="/assets/img/logo.svg" alt="" width="44" height="44">
        <div>
            <span class="brand-name">FitLife</span>
            <span class="brand-sub">Gestión de Gimnasio</span>
        </div>
    </div>

    <h2>Iniciar sesión</h2>
    <p class="page-subtitle">Ingresa con tu cuenta para continuar.</p>

    <?php if ($success === 'logout'): ?>
        <div class="alert alert-success">Sesión cerrada correctamente.</div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="/index.php?controller=auth&action=login" class="auth-form" autocomplete="on">
        <div class="form-group">
            <label for="email">Correo electrónico</label>
            <input type="email" id="email" name="email" required maxlength="100" autofocus
                   autocomplete="username" placeholder="tu@correo.com"
                   value="<?php echo htmlspecialchars($email); ?>">
        </div>
        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required maxlength="200"
                   autocomplete="current-password" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary auth-submit">Entrar</button>
    </form>

    <details class="auth-demo">
        <summary>Cuentas de demostración</summary>
        <dl>
            <dt>Administrador</dt><dd>admin@gimnasio.com · Admin123!</dd>
            <dt>Recepcionista</dt><dd>recepcion@gimnasio.com · Recepcion123!</dd>
        </dl>
        <p>El administrador puede todo. El recepcionista opera miembros, pagos, accesos y casilleros, y solo consulta el resto.</p>
    </details>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
