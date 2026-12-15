<?php
/**
 * Vista: Lista de Miembros (FitLife Bento Cards + Tabla)
 *
 * CLIENTE: Muestra los socios recibidos del SERVIDOR en formato Tarjetas Bento
 * o Tabla, con filtro rápido por estado y búsqueda instantánea.
 */

require_once __DIR__ . '/../layouts/header.php';

$total = count($members);
$counts = ['active' => 0, 'inactive' => 0, 'suspended' => 0];
foreach ($members as $m) {
    if (isset($counts[$m['status']])) {
        $counts[$m['status']]++;
    }
}
$pct = function ($n) use ($total) {
    return $total > 0 ? (int) round(($n / $total) * 100) : 0;
};

$statusText = ['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'];
$statusClass = ['active' => 'success', 'inactive' => 'inactive', 'suspended' => 'suspended'];
$months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    $pick = function ($w) {
        if ($w === '') { return ''; }
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1)) : strtoupper(substr($w, 0, 1));
    };
    $res = $pick($first) . $pick($last);
    return $res !== '' ? $res : 'M';
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Miembros <span class="count-pill" data-visible-count><?php echo $total; ?></span></h2>
        <p class="page-subtitle">Directorio de socios, contacto y estado de membresía</p>
    </div>
    <div class="page-toolbar">
        <div class="view-toggle" role="group" aria-label="Cambiar vista">
            <button type="button" class="view-toggle-btn is-active" data-view-switch="cards" aria-pressed="true">Tarjetas</button>
            <button type="button" class="view-toggle-btn" data-view-switch="table" aria-pressed="false">Tabla</button>
        </div>

        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar socio..." data-table-search aria-label="Filtrar miembros">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
        </label>

        <?php if (Auth::can('member', 'create')): ?>
<a href="/index.php?controller=member&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nuevo Miembro
        </a>
<?php endif; ?>
    </div>
</div>

<!-- Tarjetas KPI de filtro rápido por estado -->
<div class="member-stats" role="group" aria-label="Filtrar miembros por estado">
    <button type="button" class="member-stat is-active" data-status-filter="all" aria-pressed="true">
        <span class="member-stat-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg#i-members"/></svg>
        </span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $total; ?></span>
            <span class="member-stat-label">Todos los socios</span>
        </span>
        <span class="member-stat-pct">100%</span>
    </button>

    <button type="button" class="member-stat stat-success" data-status-filter="active" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg#i-pulse"/></svg>
        </span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $counts['active']; ?></span>
            <span class="member-stat-label">Activos</span>
        </span>
        <span class="member-stat-pct"><?php echo $pct($counts['active']); ?>%</span>
    </button>

    <button type="button" class="member-stat stat-inactive" data-status-filter="inactive" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg#i-clock"/></svg>
        </span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $counts['inactive']; ?></span>
            <span class="member-stat-label">Inactivos</span>
        </span>
        <span class="member-stat-pct"><?php echo $pct($counts['inactive']); ?>%</span>
    </button>

    <button type="button" class="member-stat stat-suspended" data-status-filter="suspended" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg#i-flame"/></svg>
        </span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $counts['suspended']; ?></span>
            <span class="member-stat-label">Suspendidos</span>
        </span>
        <span class="member-stat-pct"><?php echo $pct($counts['suspended']); ?>%</span>
    </button>
</div>

<!-- Vista 1: Tarjetas Bento (por defecto) -->
<section class="member-cards-grid" data-view-panel="cards" aria-label="Tarjetas de miembros">
    <?php if (empty($members)): ?>
        <div class="cards-empty">Todavía no hay miembros registrados. Crea el primero con «Nuevo Miembro».</div>
    <?php else: ?>
        <?php foreach ($members as $member): ?>
            <?php
            $ts = strtotime($member['registration_date']);
            $dateText = $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—';
            $searchBlob = strtolower($member['name'] . ' ' . $member['email'] . ' ' . ($member['phone'] ?? ''));
            ?>
            <article class="member-card"
                     data-member-item
                     data-status="<?php echo htmlspecialchars($member['status']); ?>"
                     data-search="<?php echo htmlspecialchars($searchBlob); ?>">
                <div class="member-card-head">
                    <div class="member-card-who">
                        <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($member['name'])); ?></span>
                        <div class="member-id">
                            <span class="member-name"><?php echo htmlspecialchars($member['name']); ?></span>
                            <span class="member-email"><?php echo htmlspecialchars($member['email']); ?></span>
                        </div>
                    </div>
                    <span class="badge badge-<?php echo $statusClass[$member['status']] ?? 'inactive'; ?>">
                        <?php echo htmlspecialchars($statusText[$member['status']] ?? $member['status']); ?>
                    </span>
                </div>

                <div class="member-card-meta">
                    <div>
                        <span class="member-meta-lbl">Teléfono</span>
                        <span class="member-meta-val member-phone"><?php echo htmlspecialchars($member['phone'] ?: '—'); ?></span>
                    </div>
                    <div>
                        <span class="member-meta-lbl">Miembro desde</span>
                        <span class="member-meta-val"><?php echo $dateText; ?></span>
                    </div>
                </div>

                <div class="member-card-foot">
                    <span class="member-code">SOCIO #<?php echo str_pad((string) (int) $member['id'], 3, '0', STR_PAD_LEFT); ?></span>
                    <div class="member-card-actions">
                        <?php if (Auth::can('member', 'edit')): ?>
<a href="/index.php?controller=member&action=edit&id=<?php echo (int) $member['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
<?php endif; ?>
                        <?php if (Auth::can('member', 'delete')): ?>
<a href="/index.php?controller=member&action=delete&id=<?php echo (int) $member['id']; ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar este miembro?')">Eliminar</a>
<?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <div class="cards-empty" data-cards-empty hidden>Ningún miembro coincide con los filtros actuales.</div>
    <?php endif; ?>
</section>

<!-- Vista 2: Tabla compacta -->
<div class="table-card" data-view-panel="table" hidden><div class="table-scroll">
<table class="table member-table" data-searchable-table>
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Teléfono</th>
            <th>Miembro desde</th>
            <th>Estado</th>
            <th><span class="sr-only">Acciones</span></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($members)): ?>
            <tr>
                <td colspan="5" class="text-center">Todavía no hay miembros registrados. Crea el primero con «Nuevo Miembro».</td>
            </tr>
        <?php else: ?>
            <?php foreach ($members as $member): ?>
                <?php $ts = strtotime($member['registration_date']); ?>
                <tr data-status="<?php echo htmlspecialchars($member['status']); ?>">
                    <td>
                        <div class="member-cell">
                            <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($member['name'])); ?></span>
                            <span class="member-id">
                                <span class="member-name"><?php echo htmlspecialchars($member['name']); ?></span>
                                <span class="member-email"><?php echo htmlspecialchars($member['email']); ?></span>
                            </span>
                        </div>
                    </td>
                    <td class="member-phone"><?php echo htmlspecialchars($member['phone'] ?: '—'); ?></td>
                    <td class="member-date">
                        <time datetime="<?php echo htmlspecialchars($member['registration_date']); ?>">
                            <?php echo $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—'; ?>
                        </time>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo $statusClass[$member['status']] ?? 'inactive'; ?>">
                            <?php echo htmlspecialchars($statusText[$member['status']] ?? $member['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <?php if (Auth::can('member', 'edit')): ?>
<a href="/index.php?controller=member&action=edit&id=<?php echo (int) $member['id']; ?>" class="btn btn-sm btn-secondary" aria-label="Editar a <?php echo htmlspecialchars($member['name']); ?>">Editar</a>
<?php endif; ?>
                        <?php if (Auth::can('member', 'delete')): ?>
<a href="/index.php?controller=member&action=delete&id=<?php echo (int) $member['id']; ?>"
                           class="btn btn-sm btn-danger"
                           aria-label="Eliminar a <?php echo htmlspecialchars($member['name']); ?>"
                           onclick="return confirm('¿Está seguro de eliminar este miembro?')">Eliminar</a>
<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="no-results" hidden>
                <td colspan="5" class="text-center">Ningún miembro coincide con los filtros actuales.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
