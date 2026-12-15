<?php
/**
 * Vista: Lista de Clases
 * 
 * CLIENTE: Muestra las clases recibidas del SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Clases <span class="count-pill"><?php echo count($classes); ?></span></h2>
        <p class="page-subtitle">Horarios grupales, instructores asignados y cupos</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
            <input type="search" class="search-input" placeholder="Buscar clase..." data-table-search aria-label="Filtrar clases">
        </label>
        <?php if (Auth::can('class', 'create')): ?>
<a href="/index.php?controller=class&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nueva Clase
        </a>
<?php endif; ?>
    </div>
</div>

<div class="table-card"><div class="table-scroll">
<table class="table" data-searchable-table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Instructor</th>
            <th>Horario</th>
            <th>Días</th>
            <th>Capacidad</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($classes)): ?>
            <tr>
                <td colspan="7" class="text-center">No hay clases registradas</td>
            </tr>
        <?php else: ?>
            <?php foreach ($classes as $class): ?>
                <tr>
                    <td><?php echo htmlspecialchars($class['id']); ?></td>
                    <td><?php echo htmlspecialchars($class['name']); ?></td>
                    <td><?php echo htmlspecialchars($class['instructor']); ?></td>
                    <td><?php echo htmlspecialchars(date('H:i', strtotime($class['schedule_time']))); ?></td>
                    <td><?php echo htmlspecialchars($class['schedule_days']); ?></td>
                    <td><?php echo htmlspecialchars($class['capacity']); ?></td>
                    <td class="actions-cell">
                        <?php if (Auth::can('class', 'edit')): ?>
<a href="/index.php?controller=class&action=edit&id=<?php echo $class['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
<?php endif; ?>
                        <?php if (Auth::can('class', 'delete')): ?>
<a href="/index.php?controller=class&action=delete&id=<?php echo $class['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirm('¿Está seguro de eliminar esta clase?')">Eliminar</a>
<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

