<?php
/**
 * Vista: Lista de Instructores
 *
 * CLIENTE: Esta vista se renderiza en el navegador del usuario.
 * Muestra los datos que el SERVIDOR envió después de procesar la petición.
 */

require_once __DIR__ . '/../layouts/header.php';

$statusLabels = ['active' => 'Activo', 'inactive' => 'Inactivo'];
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Instructores <span class="count-pill"><?php echo count($instructors); ?></span></h2>
        <p class="page-subtitle">Equipo de entrenadores, especialidades y estado</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
            <input type="search" class="search-input" placeholder="Buscar instructor..." data-table-search aria-label="Filtrar instructores">
        </label>
        <a href="/index.php?controller=instructor&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nuevo Instructor
        </a>
    </div>
</div>

<div class="table-card"><div class="table-scroll">
<table class="table" data-searchable-table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Email</th>
            <th>Teléfono</th>
            <th>Especialidad</th>
            <th>Fecha Contratación</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($instructors)): ?>
            <tr>
                <td colspan="8" class="text-center">No hay instructores registrados</td>
            </tr>
        <?php else: ?>
            <?php foreach ($instructors as $instructor): ?>
                <tr>
                    <td><?php echo htmlspecialchars($instructor['id']); ?></td>
                    <td><?php echo htmlspecialchars($instructor['name']); ?></td>
                    <td><?php echo htmlspecialchars($instructor['email']); ?></td>
                    <td><?php echo htmlspecialchars($instructor['phone'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($instructor['specialization'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($instructor['hire_date']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo $instructor['status'] === 'active' ? 'success' : 'inactive'; ?>">
                            <?php echo htmlspecialchars($statusLabels[$instructor['status']] ?? $instructor['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=instructor&action=edit&id=<?php echo (int) $instructor['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <!-- Eliminar usa POST: el SERVIDOR rechaza borrados por GET -->
                        <form method="POST" action="/index.php?controller=instructor&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este instructor?')">
                            <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
