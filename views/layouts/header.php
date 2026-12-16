<?php
$partial = defined('PARTIAL_RESPONSE') && PARTIAL_RESPONSE;
$guest = !Auth::check();
$authUser = Auth::user();
$userInitials = $authUser ? strtoupper(function_exists('mb_substr') ? mb_substr($authUser['name'], 0, 2) : substr($authUser['name'], 0, 2)) : '';
?>
<?php if (!$partial): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitLife · Panel de Gimnasio</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/logo.svg">
    <link rel="stylesheet" href="/assets/css/style.css?v=39">
</head>
<body class="<?php echo trim(($guest ? 'is-guest ' : '') . (!empty($isLandingBody) ? 'is-landing' : '')); ?>">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <!-- CLIENTE: Esta es la interfaz que el usuario ve en su navegador -->
    <div class="shell">
        <?php if (!$guest): ?>
        <aside class="sidebar">
            <div class="sidebar-top">
                <a class="brand" href="/index.php?controller=dashboard&action=index" title="FitLife">
                    <img src="/assets/img/logo.svg" alt="" width="36" height="36">
                    <span class="brand-text"><span class="brand-name">FitLife</span><span class="brand-sub">Entrena · Cuida · Logra más</span></span>
                </a>
                <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Contraer o expandir menú" title="Contraer menú">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
            </div>
            <?php require __DIR__ . '/nav.php'; ?>
            <div class="sidebar-footer">
                <div class="theme-switcher" aria-label="Color de acento">
                    <span>Tema</span>
                    <div class="theme-dots">
                        <button type="button" class="theme-dot is-emerald is-active" data-set-accent="emerald" title="Verde Esmeralda (FitLife)" aria-label="Tema Esmeralda"></button>
                        <button type="button" class="theme-dot is-lime" data-set-accent="lime" title="Verde Volt Lima" aria-label="Tema Volt Lima"></button>
                    </div>
                </div>
                <div class="reception-chip" title="<?php echo htmlspecialchars($authUser['name']); ?>">
                    <span class="reception-avatar" aria-hidden="true"><?php echo htmlspecialchars($userInitials); ?></span>
                    <span class="reception-info">
                        <span class="reception-name"><?php echo htmlspecialchars($authUser['name']); ?></span>
                        <span class="reception-role"><span class="status-dot" aria-hidden="true"></span><?php echo htmlspecialchars(Auth::$roleLabels[$authUser['role']] ?? ''); ?></span>
                    </span>
                </div>
                <form method="POST" action="/index.php?controller=auth&action=logout" class="logout-form">
                    <button type="submit" class="logout-btn" title="Cerrar sesión">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        <span class="logout-label">Cerrar sesión</span>
                    </button>
                </form>
            </div>
        </aside>
        <?php endif; ?>
        <main class="main" id="contenido"><div class="main-inner">
<?php endif; ?>
        <!-- Notificaciones Toast flotantes del SERVIDOR al CLIENTE -->
        <?php if (isset($_GET['success'])): ?>
            <?php
            $successKey = (string) $_GET['success'];
            $toastMap = [
                'login'   => ['¡Bienvenido a FitLife!', 'Sesión iniciada correctamente', 'is-success'],
                'logout'  => ['Sesión cerrada', 'Saliste de tu cuenta de forma segura', 'is-info'],
                'created' => ['Registro creado', 'Los datos se guardaron correctamente', 'is-success'],
                'updated' => ['Cambios guardados', 'Registro actualizado exitosamente', 'is-success'],
                'deleted' => ['Registro eliminado', 'Se removió correctamente de la base', 'is-info'],
            ];
            [$tTitle, $tSub, $tTone] = $toastMap[$successKey] ?? ['Operación exitosa', 'Acción completada correctamente', 'is-success'];
            ?>
            <div class="fit-toast <?php echo $tTone; ?>" data-fit-toast role="status" aria-live="polite">
                <span class="fit-toast-ico" aria-hidden="true">
                    <?php if ($successKey === 'logout'): ?>
                        <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
                    <?php endif; ?>
                </span>
                <div class="fit-toast-body">
                    <strong class="fit-toast-title"><?php echo htmlspecialchars($tTitle); ?></strong>
                    <span class="fit-toast-sub"><?php echo htmlspecialchars($tSub); ?></span>
                </div>
                <button type="button" class="fit-toast-close" data-toast-close aria-label="Cerrar notificación">✕</button>
                <span class="fit-toast-bar" aria-hidden="true"></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <?php
            $errKey = (string) $_GET['error'];
            $errMessages = [
                'not_found'     => 'Registro no encontrado',
                'delete_failed' => 'Error al eliminar el registro',
                'self_delete'   => 'No puedes eliminar tu propia cuenta',
                'last_admin'    => 'Debe quedar al menos un administrador activo',
            ];
            $errText = $errMessages[$errKey] ?? 'Ha ocurrido un error inesperado';
            ?>
            <div class="fit-toast is-error" data-fit-toast role="alert">
                <span class="fit-toast-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg>
                </span>
                <div class="fit-toast-body">
                    <strong class="fit-toast-title">No se pudo completar</strong>
                    <span class="fit-toast-sub"><?php echo htmlspecialchars($errText); ?></span>
                </div>
                <button type="button" class="fit-toast-close" data-toast-close aria-label="Cerrar notificación">✕</button>
                <span class="fit-toast-bar" aria-hidden="true"></span>
            </div>
        <?php endif; ?>
