<?php
/**
 * Vista: Usuarios del sistema (solo administrador)
 *
 * CLIENTE: Muestra las cuentas recibidas del SERVIDOR. Nunca se muestran contraseñas ni hashes.
 */
require_once __DIR__ . '/../layouts/header.php';

$roleText = Auth::$roleLabels;
$total = count($users);
$byRole = ['admin' => 0, 'receptionist' => 0];
foreach ($users as $u) {
    if (isset($byRole[$u['role']])) { $byRole[$u['role']]++; }
}
$months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $pick = function ($w) {
        if ($w === '') { return ''; }
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1)) : strtoupper(substr($w, 0, 1));
    };
    $res = $pick($parts[0] ?? '') . $pick(count($parts) > 1 ? $parts[count($parts) - 1] : '');
    return $res !== '' ? $res : 'U';
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Usuarios <span class="count-pill" data-visible-count><?php echo $total; ?></span></h2>
        <p class="page-subtitle">Cuentas con acceso al sistema y su rol</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar usuario..." data-table-search aria-label="Filtrar usuarios">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
        </label>
        <a href="/index.php?controller=user&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nuevo Usuario
        </a>
    </div>
</div>

<div class="member-stats member-stats-3" role="group" aria-label="Filtrar usuarios por rol">
    <button type="button" class="member-stat is-active" data-status-filter="all" aria-pressed="true">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-members"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $total; ?></span>
            <span class="member-stat-label">Todas las cuentas</span>
        </span>
    </button>
    <button type="button" class="member-stat stat-success" data-status-filter="admin" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-shield"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $byRole['admin']; ?></span>
            <span class="member-stat-label">Administradores</span>
        </span>
    </button>
    <button type="button" class="member-stat stat-inactive" data-status-filter="receptionist" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-access"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $byRole['receptionist']; ?></span>
            <span class="member-stat-label">Recepcionistas</span>
        </span>
    </button>
</div>

<div class="table-card"><div class="table-scroll">
<table class="table member-table" data-searchable-table>
    <thead>
        <tr>
            <th>Usuario</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Creado</th>
            <th><span class="sr-only">Acciones</span></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <?php $ts = strtotime((string) $u['created_at']); $isSelf = (int) $u['id'] === (int) $currentId; ?>
            <tr data-status="<?php echo htmlspecialchars($u['role']); ?>">
                <td>
                    <div class="member-cell">
                        <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($u['name'])); ?></span>
                        <span class="member-id">
                            <span class="member-name"><?php echo htmlspecialchars($u['name']); ?><?php if ($isSelf): ?> <span class="self-tag">Tú</span><?php endif; ?></span>
                            <span class="member-email"><?php echo htmlspecialchars($u['email']); ?></span>
                        </span>
                    </div>
                </td>
                <td><span class="spec-tag role-<?php echo htmlspecialchars($u['role']); ?>"><?php echo htmlspecialchars($roleText[$u['role']] ?? $u['role']); ?></span></td>
                <td><span class="badge badge-<?php echo $u['status'] === 'active' ? 'success' : 'inactive'; ?>"><?php echo $u['status'] === 'active' ? 'Activo' : 'Inactivo'; ?></span></td>
                <td class="member-date"><?php echo $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—'; ?></td>
                <td class="actions-cell">
                    <a href="/index.php?controller=user&action=edit&id=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-secondary" aria-label="Editar a <?php echo htmlspecialchars($u['name']); ?>">Editar</a>
                    <?php if (!$isSelf): ?>
                        <form method="POST" action="/index.php?controller=user&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Eliminar la cuenta de este usuario? Ya no podrá iniciar sesión.')">
                            <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="Eliminar a <?php echo htmlspecialchars($u['name']); ?>">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr class="no-results" hidden>
            <td colspan="5" class="text-center">Ningún usuario coincide con los filtros actuales.</td>
        </tr>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
