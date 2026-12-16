<?php
/**
 * Vista genérica de módulos (Dieta Semanal, Rutinas, Accesos, Servicios, Productos, Casilleros).
 * Diseño Neon Volt-Lime Glassmorphism con fotos de comidas, badges de día,
 * calorías luminosas, paginación en cliente y tarjetas resumen inferiores.
 */

require_once __DIR__ . '/../layouts/header.php';

$route = $module['route'];
$listFields = array_filter($module['fields'], function ($f) {
    return ($f['list'] ?? true) !== false;
});
$showActions = Auth::can($route, 'edit') || Auth::can($route, 'delete');
$colCount = count($listFields) + 1 + ($showActions ? 1 : 0);

$display = function (array $field, array $row) {
    $name = $field['name'];
    $value = $row[$name] ?? null;
    if ($value === null || $value === '') {
        return '—';
    }
    if (isset($field['ref'])) {
        return $row[$name . '_label'] ?? '—';
    }
    if (isset($field['options'])) {
        return $field['options'][$value] ?? $value;
    }
    if (($field['format'] ?? '') === 'money') {
        return '$' . number_format((float) $value, 2);
    }
    if ($field['type'] === 'datetime-local') {
        return date('d/m/Y H:i', strtotime($value));
    }
    if ($field['type'] === 'date') {
        return date('d/m/Y', strtotime($value));
    }
    if ($field['type'] === 'time') {
        return substr($value, 0, 5);
    }
    return $value;
};

// Metadatos visuales por módulo
$moduleMeta = [
    'diet' => [
        'icon' => 'i-classes',
        'panel' => 'Plan Nutricional Semanal',
        'sub' => 'Administración y control de registros del módulo',
        'cta' => 'Agregar Registro',
        'card3_title' => 'Tu bienestar, nuestra prioridad',
        'card3_sub' => 'Nutrición balanceada para un mejor rendimiento',
    ],
    'routine' => [
        'icon' => 'i-routines',
        'panel' => 'Planes de Entrenamiento',
        'sub' => 'Ejercicios, series, repeticiones y descansos por socio',
        'cta' => 'Agregar Ejercicio',
        'card3_title' => 'Fuerza y constancia diaria',
        'card3_sub' => 'Rutinas progresivas adaptadas a cada nivel',
    ],
    'access' => [
        'icon' => 'i-access',
        'panel' => 'Historial de Accesos',
        'sub' => 'Control en tiempo real de entradas y salidas',
        'cta' => 'Registrar Acceso',
        'card3_title' => 'Control seguro en recepción',
        'card3_sub' => 'Trazabilidad completa de asistencia diaria',
    ],
    'service' => [
        'icon' => 'i-services',
        'panel' => 'Catálogo de Servicios',
        'sub' => 'Servicios adicionales, tarifas y duración',
        'cta' => 'Agregar Servicio',
        'card3_title' => 'Experiencia FitLife completa',
        'card3_sub' => 'Servicios complementarios para cada objetivo',
    ],
    'product' => [
        'icon' => 'i-products',
        'panel' => 'Inventario de Productos',
        'sub' => 'Control de suplementos, bebidas, ropa y stock',
        'cta' => 'Agregar Producto',
        'card3_title' => 'Stock siempre disponible',
        'card3_sub' => 'Gestión eficiente de suplementación y tienda',
    ],
    'locker' => [
        'icon' => 'i-lockers',
        'panel' => 'Mapa de Casilleros',
        'sub' => 'Disponibilidad, asignaciones y mantenimiento',
        'cta' => 'Agregar Casillero',
        'card3_title' => 'Comodidad en vestidores',
        'card3_sub' => 'Asignación clara y mantenimiento al día',
    ],
];
$meta = $moduleMeta[$route] ?? [
    'icon' => 'i-bars',
    'panel' => 'Listado de ' . $module['title'],
    'sub' => 'Administración y control de registros del módulo',
    'cta' => 'Agregar Registro',
    'card3_title' => 'Tu bienestar, nuestra prioridad',
    'card3_sub' => 'Gestión moderna y precisa de tu gimnasio',
];

// Título bicolor (última palabra en verde neón)
$titleParts = preg_split('/\s+/u', trim($module['title']));
if (count($titleParts) > 1) {
    $accentWord = array_pop($titleParts);
    $leadWords = implode(' ', $titleParts);
} else {
    $leadWords = 'Gestión de';
    $accentWord = $module['title'];
}

// Icono por columna
$colIcon = function ($name) {
    switch ($name) {
        case 'member_id': return 'i-user';
        case 'day_of_week': return 'i-classes';
        case 'meal_type': return 'i-utensils';
        case 'description':
        case 'exercise':
        case 'notes': return 'i-list';
        case 'calories': return 'i-flame';
        case 'price': return 'i-dollar';
        case 'access_time': return 'i-clock';
        default: return '';
    }
};

// Foto de plato para cada tipo de comida en Dieta Semanal
$mealPhotos = [
    'breakfast' => '/assets/img/meal-breakfast.jpg',
    'snack_am' => '/assets/img/meal-snack.jpg',
    'lunch' => '/assets/img/meal-lunch.jpg',
    'snack_pm' => '/assets/img/meal-snack.jpg',
    'dinner' => '/assets/img/meal-dinner.jpg',
];

// Estadística dinámica para la 2da tarjeta resumen
$totalRows = count($rows);
$stat2Val = (string) $totalRows;
$stat2Lbl = 'Activos en sistema';
$stat2Ico = 'i-flame';

if ($route === 'diet') {
    $calSum = 0;
    $calCnt = 0;
    foreach ($rows as $r) {
        if (isset($r['calories']) && is_numeric($r['calories'])) {
            $calSum += (float) $r['calories'];
            $calCnt++;
        }
    }
    $avgCal = $calCnt > 0 ? (int) round($calSum / $calCnt) : 0;
    $stat2Val = $avgCal . ' kcal';
    $stat2Lbl = 'Promedio de Calorías';
    $stat2Ico = 'i-flame';
} elseif ($route === 'product') {
    $stockSum = 0;
    foreach ($rows as $r) { $stockSum += (int) ($r['stock'] ?? 0); }
    $stat2Val = number_format($stockSum, 0, ',', '.');
    $stat2Lbl = 'Unidades en Stock';
    $stat2Ico = 'i-products';
} elseif ($route === 'service') {
    $priceSum = 0.0;
    foreach ($rows as $r) { $priceSum += (float) ($r['price'] ?? 0); }
    $avgPrice = $totalRows > 0 ? $priceSum / $totalRows : 0;
    $stat2Val = '$' . number_format($avgPrice, 0, ',', '.');
    $stat2Lbl = 'Tarifa Promedio';
    $stat2Ico = 'i-dollar';
} elseif ($route === 'locker') {
    $avail = 0;
    foreach ($rows as $r) { if (($r['status'] ?? '') === 'available') { $avail++; } }
    $stat2Val = (string) $avail;
    $stat2Lbl = 'Casilleros Disponibles';
    $stat2Ico = 'i-lockers';
} elseif ($route === 'access') {
    $entries = 0;
    foreach ($rows as $r) { if (($r['access_type'] ?? '') === 'entry') { $entries++; } }
    $stat2Val = (string) $entries;
    $stat2Lbl = 'Entradas Registradas';
    $stat2Ico = 'i-pulse';
} elseif ($route === 'routine') {
    $plans = [];
    foreach ($rows as $r) { $plans[$r['name'] ?? ''] = true; }
    $stat2Val = (string) count($plans);
    $stat2Lbl = 'Rutinas Distintas';
    $stat2Ico = 'i-routines';
}
?>

<!-- Encabezado Hero del Módulo (estilo Dieta Semanal) -->
<header class="module-hero">
    <div class="module-hero-left">
        <span class="module-hero-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#<?php echo $meta['icon']; ?>"/></svg>
        </span>
        <div>
            <h2 class="module-hero-title"><?php echo htmlspecialchars($leadWords); ?> <span><?php echo htmlspecialchars($accentWord); ?></span></h2>
            <p class="module-hero-sub"><?php echo htmlspecialchars($meta['sub']); ?></p>
        </div>
    </div>

    <div class="module-hero-right">
        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar en <?php echo htmlspecialchars(strtolower($module['title'])); ?>..." data-table-search aria-label="Filtrar registros">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
        </label>
        <a class="fit-icon-btn" href="/index.php?controller=dashboard&action=index" title="Volver al Dashboard" aria-label="Ir al Dashboard">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-bell"/></svg>
        </a>
    </div>
    <span class="module-hero-line" aria-hidden="true"></span>
</header>

<!-- 3 Tarjetas KPI de Resumen (arriba de la tabla) -->
<section class="module-summary" aria-label="Resumen del módulo">
    <div class="summary-card">
        <span class="summary-ico" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-routines"/></svg>
        </span>
        <div class="summary-body">
            <span class="summary-val"><?php echo $totalRows; ?></span>
            <span class="summary-lbl">Registros Totales</span>
        </div>
    </div>

    <div class="summary-card">
        <span class="summary-ico" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#<?php echo $stat2Ico; ?>"/></svg>
        </span>
        <div class="summary-body">
            <span class="summary-val"><?php echo htmlspecialchars($stat2Val); ?></span>
            <span class="summary-lbl"><?php echo htmlspecialchars($stat2Lbl); ?></span>
        </div>
    </div>

    <div class="summary-card">
        <span class="summary-ico" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-heart"/></svg>
        </span>
        <div class="summary-body">
            <span class="summary-title"><?php echo htmlspecialchars($meta['card3_title']); ?></span>
            <span class="summary-lbl"><?php echo htmlspecialchars($meta['card3_sub']); ?></span>
        </div>
        <svg class="summary-ecg" viewBox="0 0 120 40" aria-hidden="true">
            <path d="M0 24 H34 L42 10 L50 32 L58 6 L66 28 L74 20 H120"
                  fill="none" stroke="var(--accent)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
</section>

<!-- Tarjeta Glassmorphic de Datos -->
<section class="plan-card" data-paginated-card data-page-size="8">
    <div class="plan-card-top">
        <span class="plan-pill">
            <span class="plan-pill-ico" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-bars"/></svg>
            </span>
            <?php echo htmlspecialchars($meta['panel']); ?>
        </span>

        <?php if (Auth::can($route, 'create')): ?>
        <a href="/index.php?controller=<?php echo $route; ?>&action=create" class="btn-neon-pill">
            <span class="btn-neon-plus" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
            </span>
            <?php echo htmlspecialchars($meta['cta']); ?>
        </a>
        <?php endif; ?>
    </div>

    <div class="table-scroll">
        <table class="table" data-searchable-table>
            <thead>
                <tr>
                    <th>
                        <span class="th-wrap">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-hash"/></svg>
                            ID
                        </span>
                    </th>
                    <?php foreach ($listFields as $field): ?>
                        <?php $ico = $colIcon($field['name']); ?>
                        <th>
                            <span class="th-wrap">
                                <?php if ($ico !== ''): ?>
                                    <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#<?php echo $ico; ?>"/></svg>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($field['label']); ?>
                            </span>
                        </th>
                    <?php endforeach; ?>
                    <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="<?php echo $colCount; ?>" class="text-center">No hay registros disponibles.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><span class="id-pill"><?php echo htmlspecialchars((string) $row['id']); ?></span></td>
                            <?php foreach ($listFields as $field): ?>
                                <?php
                                $fname = $field['name'];
                                $raw = $row[$fname] ?? null;
                                $text = htmlspecialchars((string) $display($field, $row));
                                ?>
                                <td>
                                    <?php if (!empty($field['badge'])): ?>
                                        <span class="badge badge-<?php echo htmlspecialchars((string) $raw); ?>"><?php echo $text; ?></span>
                                    <?php elseif ($fname === 'member_id' && $text !== '—'): ?>
                                        <span class="diet-member">
                                            <span class="diet-member-ico" aria-hidden="true">
                                                <svg><use href="/assets/img/icons.svg?v=13#i-user"/></svg>
                                            </span>
                                            <span><?php echo $text; ?></span>
                                        </span>
                                    <?php elseif ($fname === 'day_of_week' && $text !== '—'): ?>
                                        <span class="day-pill"><?php echo $text; ?></span>
                                    <?php elseif ($route === 'diet' && $fname === 'meal_type' && isset($mealPhotos[$raw])): ?>
                                        <span class="meal-cell">
                                            <img class="meal-thumb" src="<?php echo $mealPhotos[$raw]; ?>" alt="" loading="lazy">
                                            <span><?php echo $text; ?></span>
                                        </span>
                                    <?php elseif ($fname === 'calories' && $raw !== null && $raw !== ''): ?>
                                        <span class="cal-cell">
                                            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-flame"/></svg>
                                            <span><?php echo $text; ?></span>
                                        </span>
                                    <?php elseif ($fname === 'description'): ?>
                                        <span class="menu-desc"><?php echo $text; ?></span>
                                    <?php else: ?>
                                        <?php echo $text; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <?php if ($showActions): ?>
                            <td class="actions-cell">
                                <?php if (Auth::can($route, 'edit')): ?>
                                <a href="/index.php?controller=<?php echo $route; ?>&action=edit&id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if (Auth::can($route, 'delete')): ?>
                                <form method="POST" action="/index.php?controller=<?php echo $route; ?>&action=delete" class="inline-form"
                                      onsubmit="return confirm('¿Está seguro de eliminar este registro?')">
                                    <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                </form>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" hidden>
                        <td colspan="<?php echo $colCount; ?>" class="text-center">Ningún registro coincide con tu búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="plan-footer" data-pager-footer>
        <span data-pager-info>Mostrando <?php echo $totalRows > 0 ? '1 - ' . min(8, $totalRows) : '0'; ?> de <?php echo $totalRows; ?> registros</span>
        <div class="pager" data-pager-controls aria-label="Paginación"></div>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
