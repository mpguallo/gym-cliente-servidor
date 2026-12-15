<?php
/**
 * Vista: acceso denegado (HTTP 403). El rol del usuario no permite la acción pedida.
 */
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Acceso restringido</h2>
        <p class="page-subtitle">Tu rol (<?php echo htmlspecialchars(Auth::$roleLabels[Auth::role()] ?? ''); ?>) no tiene permiso para esta acción.</p>
    </div>
</div>

<div class="cards-empty">
    Si necesitas hacer este cambio, pídeselo a un administrador.<br><br>
    <a href="/index.php?controller=dashboard&action=index" class="btn btn-secondary">Volver al dashboard</a>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
