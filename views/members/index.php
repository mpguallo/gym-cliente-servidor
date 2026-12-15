<?php
/**
 * Vista: Lista de Miembros
 * 
 * CLIENTE: Esta vista se renderiza en el navegador del usuario.
 * Muestra los datos que el SERVIDOR envió después de procesar la petición.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Miembros <span class="count-pill"><?php echo count($members); ?></span></h2>
        <p class="page-subtitle">Control de socios, contacto y estado de membresía</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
            <input type="search" class="search-input" placeholder="Buscar miembro..." data-table-search aria-label="Filtrar miembros">
        </label>
        <!-- CLIENTE: Botón que envía petición GET al SERVIDOR -->
        <a href="/index.php?controller=member&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nuevo Miembro
        </a>
    </div>
</div>

<!-- CLIENTE: Tabla que muestra datos recibidos del SERVIDOR -->
<div class="table-card"><div class="table-scroll">
<table class="table" data-searchable-table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Email</th>
            <th>Teléfono</th>
            <th>Fecha Inscripción</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($members)): ?>
            <tr>
                <td colspan="7" class="text-center">No hay miembros registrados</td>
            </tr>
        <?php else: ?>
            <?php foreach ($members as $member): ?>
                <tr>
                    <td><?php echo htmlspecialchars($member['id']); ?></td>
                    <td><?php echo htmlspecialchars($member['name']); ?></td>
                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                    <td><?php echo htmlspecialchars($member['phone'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($member['registration_date']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo ['active' => 'success', 'suspended' => 'suspended'][$member['status']] ?? 'inactive'; ?>">
                            <?php echo htmlspecialchars(['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'][$member['status']] ?? $member['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <!-- CLIENTE: Enlaces que envían peticiones al SERVIDOR -->
                        <a href="/index.php?controller=member&action=edit&id=<?php echo $member['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=member&action=delete&id=<?php echo $member['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirm('¿Está seguro de eliminar este miembro?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>




