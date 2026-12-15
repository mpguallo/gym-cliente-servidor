<?php
/**
 * Vista: Lista de Instructores (tarjetas + tabla, con filtro por estado y búsqueda)
 *
 * CLIENTE: Muestra los instructores recibidos del SERVIDOR. El filtrado y el cambio de
 * vista ocurren en el navegador; crear, editar y eliminar son peticiones al SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';

$total = count($instructors);
$counts = ['active' => 0, 'inactive' => 0];
$specialties = [];
foreach ($instructors as $i) {
    if (isset($counts[$i['status']])) {
        $counts[$i['status']]++;
    }
    $sp = trim((string) ($i['specialization'] ?? ''));
    if ($sp !== '') {
        $specialties[strtolower($sp)] = true;
    }
}

$statusText = ['active' => 'Activo', 'inactive' => 'Inactivo'];
$statusClass = ['active' => 'success', 'inactive' => 'inactive'];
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
    return $res !== '' ? $res : 'IN';
};

// Antigüedad en el equipo: "3 años", "8 meses", "Nuevo"
$tenure = function ($date) {
    $ts = strtotime((string) $date);
    if (!$ts) { return '—'; }
    $d = (new DateTime('@' . $ts))->diff(new DateTime());
    if ($d->invert) { return 'Próximo ingreso'; }
    if ($d->y >= 1) { return $d->y . ($d->y === 1 ? ' año' : ' años'); }
    if ($d->m >= 1) { return $d->m . ($d->m === 1 ? ' mes' : ' meses'); }
    return 'Recién llegado';
};
$fmtDate = function ($date) use ($months) {
    $ts = strtotime((string) $date);
    return $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—';
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Instructores <span class="count-pill" data-visible-count><?php echo $total; ?></span></h2>
        <p class="page-subtitle">Equipo de entrenadores, especialidades y disponibilidad</p>
    </div>
    <div class="page-toolbar">
        <div class="view-toggle" role="group" aria-label="Cambiar vista">
            <button type="button" class="view-toggle-btn is-active" data-view-switch="cards" aria-pressed="true">Tarjetas</button>
            <button type="button" class="view-toggle-btn" data-view-switch="table" aria-pressed="false">Tabla</button>
        </div>

        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar instructor..." data-table-search aria-label="Filtrar instructores">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
        </label>

        <?php if (Auth::can('instructor', 'create')): ?>
<a href="/index.php?controller=instructor&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Nuevo Instructor
        </a>
<?php endif; ?>
    </div>
</div>

<!-- Resumen y filtro rápido por estado -->
<div class="member-stats member-stats-3" role="group" aria-label="Filtrar instructores por estado">
    <button type="button" class="member-stat is-active" data-status-filter="all" aria-pressed="true">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-instructors"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $total; ?></span>
            <span class="member-stat-label">Todo el equipo</span>
        </span>
        <span class="member-stat-pct"><?php echo count($specialties); ?> <?php echo count($specialties) === 1 ? 'especialidad' : 'especialidades'; ?></span>
    </button>

    <button type="button" class="member-stat stat-success" data-status-filter="active" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-pulse"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $counts['active']; ?></span>
            <span class="member-stat-label">Activos</span>
        </span>
        <span class="member-stat-pct"><?php echo $total ? (int) round($counts['active'] / $total * 100) : 0; ?>%</span>
    </button>

    <button type="button" class="member-stat stat-inactive" data-status-filter="inactive" aria-pressed="false">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-clock"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $counts['inactive']; ?></span>
            <span class="member-stat-label">Inactivos</span>
        </span>
        <span class="member-stat-pct"><?php echo $total ? (int) round($counts['inactive'] / $total * 100) : 0; ?>%</span>
    </button>
</div>

<!-- Vista 1: Tarjetas (por defecto) -->
<section class="member-cards-grid" data-view-panel="cards" aria-label="Tarjetas de instructores">
    <?php if (empty($instructors)): ?>
        <div class="cards-empty">Todavía no hay instructores registrados. Agrega el primero con «Nuevo Instructor».</div>
    <?php else: ?>
        <?php foreach ($instructors as $instructor): ?>
            <?php
            $spec = trim((string) ($instructor['specialization'] ?? ''));
            $blob = strtolower($instructor['name'] . ' ' . $instructor['email'] . ' ' . $spec . ' ' . ($instructor['phone'] ?? ''));
            ?>
            <article class="member-card instructor-card"
                     data-member-item
                     data-status="<?php echo htmlspecialchars($instructor['status']); ?>"
                     data-search="<?php echo htmlspecialchars($blob); ?>">
                <div class="member-card-head">
                    <div class="member-card-who">
                        <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($instructor['name'])); ?></span>
                        <div class="member-id">
                            <span class="member-name"><?php echo htmlspecialchars($instructor['name']); ?></span>
                            <span class="member-email"><?php echo htmlspecialchars($instructor['email']); ?></span>
                        </div>
                    </div>
                    <span class="badge badge-<?php echo $statusClass[$instructor['status']] ?? 'inactive'; ?>">
                        <?php echo htmlspecialchars($statusText[$instructor['status']] ?? $instructor['status']); ?>
                    </span>
                </div>

                <div class="spec-row">
                    <?php if ($spec !== ''): ?>
                        <span class="spec-tag"><?php echo htmlspecialchars($spec); ?></span>
                    <?php else: ?>
                        <span class="spec-tag is-empty">Sin especialidad</span>
                    <?php endif; ?>
                </div>

                <div class="member-card-meta">
                    <div>
                        <span class="member-meta-lbl">Teléfono</span>
                        <span class="member-meta-val member-phone"><?php echo htmlspecialchars($instructor['phone'] ?: '—'); ?></span>
                    </div>
                    <div>
                        <span class="member-meta-lbl">En el equipo</span>
                        <span class="member-meta-val" title="Desde <?php echo htmlspecialchars($fmtDate($instructor['hire_date'])); ?>"><?php echo $tenure($instructor['hire_date']); ?></span>
                    </div>
                </div>

                <div class="member-card-foot">
                    <span class="member-code">COACH #<?php echo str_pad((string) (int) $instructor['id'], 3, '0', STR_PAD_LEFT); ?></span>
                    <div class="member-card-actions">
                        <?php if (Auth::can('instructor', 'edit')): ?>
<a href="/index.php?controller=instructor&action=edit&id=<?php echo (int) $instructor['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
<?php endif; ?>
                        <!-- Eliminar usa POST: el SERVIDOR rechaza borrados por GET -->
                        <?php if (Auth::can('instructor', 'delete')): ?>
<form method="POST" action="/index.php?controller=instructor&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este instructor?')">
                            <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
<?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <div class="cards-empty" data-cards-empty hidden>Ningún instructor coincide con los filtros actuales.</div>
    <?php endif; ?>
</section>

<!-- Vista 2: Tabla compacta -->
<div class="table-card" data-view-panel="table" hidden><div class="table-scroll">
<table class="table member-table" data-searchable-table>
    <thead>
        <tr>
            <th>Instructor</th>
            <th>Especialidad</th>
            <th>Teléfono</th>
            <th>Contratación</th>
            <th>Estado</th>
            <th><span class="sr-only">Acciones</span></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($instructors)): ?>
            <tr>
                <td colspan="6" class="text-center">Todavía no hay instructores registrados.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($instructors as $instructor): ?>
                <tr data-status="<?php echo htmlspecialchars($instructor['status']); ?>">
                    <td>
                        <div class="member-cell">
                            <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($instructor['name'])); ?></span>
                            <span class="member-id">
                                <span class="member-name"><?php echo htmlspecialchars($instructor['name']); ?></span>
                                <span class="member-email"><?php echo htmlspecialchars($instructor['email']); ?></span>
                            </span>
                        </div>
                    </td>
                    <td><?php echo trim((string) $instructor['specialization']) !== '' ? '<span class="spec-tag">' . htmlspecialchars($instructor['specialization']) . '</span>' : '—'; ?></td>
                    <td class="member-phone"><?php echo htmlspecialchars($instructor['phone'] ?: '—'); ?></td>
                    <td class="member-date"><time datetime="<?php echo htmlspecialchars($instructor['hire_date']); ?>"><?php echo $fmtDate($instructor['hire_date']); ?></time></td>
                    <td>
                        <span class="badge badge-<?php echo $statusClass[$instructor['status']] ?? 'inactive'; ?>">
                            <?php echo htmlspecialchars($statusText[$instructor['status']] ?? $instructor['status']); ?>
                        </span>
                    </td>
                    <td class="actions-cell">
                        <?php if (Auth::can('instructor', 'edit')): ?>
<a href="/index.php?controller=instructor&action=edit&id=<?php echo (int) $instructor['id']; ?>" class="btn btn-sm btn-secondary" aria-label="Editar a <?php echo htmlspecialchars($instructor['name']); ?>">Editar</a>
<?php endif; ?>
                        <?php if (Auth::can('instructor', 'delete')): ?>
<form method="POST" action="/index.php?controller=instructor&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este instructor?')">
                            <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="Eliminar a <?php echo htmlspecialchars($instructor['name']); ?>">Eliminar</button>
                        </form>
<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="no-results" hidden>
                <td colspan="6" class="text-center">Ningún instructor coincide con los filtros actuales.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
