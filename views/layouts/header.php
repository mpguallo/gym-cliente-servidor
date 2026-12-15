<?php $partial = defined('PARTIAL_RESPONSE') && PARTIAL_RESPONSE; ?>
<?php if (!$partial): ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Gimnasio</title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/logo.svg">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    <!-- CLIENTE: Esta es la interfaz que el usuario ve en su navegador -->
    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="/index.php?controller=dashboard&action=index">
                <img src="/assets/img/logo.svg" alt="" width="44" height="44">
                <span><span class="brand-name">Gimnasio</span><span class="brand-sub">Panel de recepción</span></span>
            </a>
            <?php require __DIR__ . '/nav.php'; ?>
        </aside>
        <main class="main" id="contenido"><div class="main-inner">
<?php endif; ?>
        <!-- Mensajes de éxito/error del SERVIDOR al CLIENTE -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                $messages = [
                    'created' => 'Registro creado exitosamente',
                    'updated' => 'Registro actualizado exitosamente',
                    'deleted' => 'Registro eliminado exitosamente'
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
                    'delete_failed' => 'Error al eliminar el registro'
                ];
                echo $messages[$_GET['error']] ?? 'Ha ocurrido un error';
                ?>
            </div>
        <?php endif; ?>




