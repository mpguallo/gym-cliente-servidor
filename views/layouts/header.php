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
    <link rel="stylesheet" href="/assets/css/style.css?v=11">
</head>
<body class="<?php echo $guest ? 'is-guest' : ''; ?>">
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <!-- CLIENTE: Esta es la interfaz que el usuario ve en su navegador -->
    <div class="shell">
        <?php if (!$guest): ?>
        <aside class="sidebar">
            <a class="brand" href="/index.php?controller=dashboard&action=index">
                <img src="/assets/img/logo.svg" alt="" width="36" height="36">
                <span><span class="brand-name">FitLife</span><span class="brand-sub">Gestión de Gimnasio</span></span>
            </a>
            <?php require __DIR__ . '/nav.php'; ?>
            <div class="sidebar-footer">
                <div class="theme-switcher" aria-label="Color de acento">
                    <span>Tema</span>
                    <div class="theme-dots">
                        <button type="button" class="theme-dot is-emerald is-active" data-set-accent="emerald" title="Verde Esmeralda (FitLife)" aria-label="Tema Esmeralda"></button>
                        <button type="button" class="theme-dot is-lime" data-set-accent="lime" title="Verde Volt Lima" aria-label="Tema Volt Lima"></button>
                    </div>
                </div>
                <div class="reception-chip">
                    <span class="reception-avatar" aria-hidden="true"><?php echo htmlspecialchars($userInitials); ?></span>
                    <span class="reception-info">
                        <span class="reception-name"><?php echo htmlspecialchars($authUser['name']); ?></span>
                        <span class="reception-role"><span class="status-dot" aria-hidden="true"></span><?php echo htmlspecialchars(Auth::$roleLabels[$authUser['role']] ?? ''); ?></span>
                    </span>
                </div>
                <form method="POST" action="/index.php?controller=auth&action=logout" class="logout-form">
                    <button type="submit" class="logout-btn">Cerrar sesión</button>
                </form>
            </div>
        </aside>
        <?php endif; ?>
        <main class="main" id="contenido"><div class="main-inner">
<?php endif; ?>
        <!-- Mensajes de éxito/error del SERVIDOR al CLIENTE -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                $messages = [
                    'created' => 'Registro creado exitosamente',
                    'updated' => 'Registro actualizado exitosamente',
                    'deleted' => 'Registro eliminado exitosamente',
                    'login' => 'Sesión iniciada correctamente'
                ];
                echo $messages[$_GET['success']] ?? 'Operación exitosa';
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                $messages = [
                    'not_found' => 'Registro no encontrado',
                    'delete_failed' => 'Error al eliminar el registro',
                    'self_delete' => 'No puedes eliminar tu propia cuenta',
                    'last_admin' => 'Debe quedar al menos un administrador activo'
                ];
                echo $messages[$_GET['error']] ?? 'Ha ocurrido un error';
                ?>
            </div>
        <?php endif; ?>
