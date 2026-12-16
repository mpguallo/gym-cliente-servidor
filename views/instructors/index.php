<?php
/**
 * Vista: Instructores · Matriz de Turnos & Especialidades
 *
 * Conecta instructores con sus clases reales de PostgreSQL para mostrar
 * su línea de tiempo diaria (06:00–22:00), carga semanal, Calendario Semanal y Tabla.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('instructor', 'create');
$canEdit = Auth::can('instructor', 'edit');
$canDelete = Auth::can('instructor', 'delete');
$showActions = $canEdit || $canDelete;
$classes = $classes ?? [];

$months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$weekDays = [
    'lun' => ['label' => 'Lunes',     'match' => 'lunes'],
    'mar' => ['label' => 'Martes',    'match' => 'martes'],
    'mie' => ['label' => 'Miércoles', 'match' => 'miér'],
    'jue' => ['label' => 'Jueves',    'match' => 'jueves'],
    'vie' => ['label' => 'Viernes',   'match' => 'viernes'],
    'sab' => ['label' => 'Sábado',    'match' => 'sáb'],
];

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

$tenure = function ($date) {
    $ts = strtotime((string) $date);
    if (!$ts) { return 'Equipo FitLife'; }
    $d = (new DateTime('@' . $ts))->diff(new DateTime());
    if ($d->invert) { return 'Próximo ingreso'; }
    if ($d->y >= 1) { return $d->y . ($d->y === 1 ? ' año en FitLife' : ' años en FitLife'); }
    if ($d->m >= 1) { return $d->m . ($d->m === 1 ? ' mes en FitLife' : ' meses en FitLife'); }
    return 'Recién llegado';
};

$fmtDate = function ($date) use ($months) {
    $ts = strtotime((string) $date);
    return $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—';
};

$classifySpec = function ($spec) {
    $low = function_exists('mb_strtolower') ? mb_strtolower((string) $spec, 'UTF-8') : strtolower((string) $spec);
    if (strpos($low, 'yoga') !== false) {
        return ['group' => 'mind', 'color' => '#a855f7'];
    }
    if (strpos($low, 'pilates') !== false || strpos($low, 'funcional') !== false) {
        return ['group' => 'mind', 'color' => '#38bdf8'];
    }
    if (strpos($low, 'cross') !== false || strpos($low, 'box') !== false) {
        return ['group' => 'combat', 'color' => '#fb7185'];
    }
    if (strpos($low, 'zumba') !== false || strpos($low, 'baile') !== false) {
        return ['group' => 'cardio', 'color' => '#e879f9'];
    }
    if (strpos($low, 'spin') !== false || strpos($low, 'cardio') !== false) {
        return ['group' => 'cardio', 'color' => '#4ade80'];
    }
    return ['group' => 'strength', 'color' => '#f59e0b'];
};

// Indexar clases reales por nombre de instructor
$classesByCoach = [];
foreach ($classes as $cl) {
    $k = function_exists('mb_strtolower') ? mb_strtolower(trim((string) ($cl['instructor'] ?? '')), 'UTF-8') : strtolower(trim((string) ($cl['instructor'] ?? '')));
    if ($k !== '') {
        $classesByCoach[$k][] = $cl;
    }
}

$calendarByDay = [];
foreach ($weekDays as $dk => $_) { $calendarByDay[$dk] = []; }

$enriched = [];
foreach ($instructors as $inst) {
    $name = (string) ($inst['name'] ?? '');
    $spec = trim((string) ($inst['specialization'] ?? '')) ?: 'Entrenamiento General';
    $status = (string) ($inst['status'] ?? 'active');
    $isActive = ($status === 'active');
    $meta = $classifySpec($spec);
    $key = function_exists('mb_strtolower') ? mb_strtolower(trim($name), 'UTF-8') : strtolower(trim($name));
    $myClasses = $classesByCoach[$key] ?? [];

    // Calcular bloques en la regla 06:00 (360m) -> 22:00 (1320m) = 960 minutos
    $slots = [];
    $sessionsPerWeek = 0;
    $summaryParts = [];

    foreach ($myClasses as $cl) {
        $ts = strtotime((string) ($cl['schedule_time'] ?? '08:00:00'));
        $h = $ts ? (int) date('G', $ts) : 8;
        $m = $ts ? (int) date('i', $ts) : 0;
        $timeStr = $ts ? date('H:i', $ts) : '08:00';
        $mins = max(360, min(1260, $h * 60 + $m));
        $leftPct = round((($mins - 360) / 960) * 100, 1);
        $widthPct = 12.5; // ~2h bloque visual legible en línea 06-22
        if ($leftPct + $widthPct > 99) {
            $leftPct = max(0, 99 - $widthPct);
        }

        $daysStr = (string) ($cl['schedule_days'] ?? '');
        $daysLow = function_exists('mb_strtolower') ? mb_strtolower($daysStr, 'UTF-8') : strtolower($daysStr);
        $matchedDays = 0;
        foreach ($weekDays as $dk => $dm) {
            $ok = (strpos($daysLow, $dm['match']) !== false)
                || ($dk === 'mie' && strpos($daysLow, 'mier') !== false)
                || ($dk === 'sab' && strpos($daysLow, 'sab') !== false);
            if ($ok) {
                $matchedDays++;
                $calendarByDay[$dk][] = [
                    'time'   => $timeStr,
                    'class'  => (string) ($cl['name'] ?? 'Clase'),
                    'coach'  => $name,
                    'color'  => $meta['color'],
                    'spec'   => $meta['group'],
                    'status' => $status,
                    'search' => strtolower($name . ' ' . $spec . ' ' . ($cl['name'] ?? '')),
                ];
            }
        }
        $sessionsPerWeek += max(1, $matchedDays);
        $slots[] = [
            'left'  => $leftPct,
            'width' => $widthPct,
            'name'  => (string) ($cl['name'] ?? 'Clase'),
            'time'  => $timeStr,
            'days'  => $daysStr,
        ];
        $summaryParts[] = ($cl['name'] ?? 'Clase') . ' · ' . $timeStr;
    }

    // Horas semanales estimadas (clases reales + piso/disponibilidad para activos)
    if (!$isActive) {
        $weeklyHours = 0;
        $loadPct = 0;
        $loadLabel = 'Inactivo / Fuera de turno';
    } else {
        $weeklyHours = ($sessionsPerWeek > 0) ? (8 + $sessionsPerWeek * 2) : 10;
        $loadPct = min(100, (int) round(($weeklyHours / 22) * 100));
        $loadLabel = $weeklyHours >= 18 ? 'Alta Carga' : ($weeklyHours >= 12 ? 'Óptimo' : 'Disponible');
    }

    $item = $inst;
    $item['_spec'] = $spec;
    $item['_group'] = $meta['group'];
    $item['_color'] = $meta['color'];
    $item['_initials'] = $initials($name);
    $item['_tenure'] = $tenure($inst['hire_date'] ?? '');
    $item['_slots'] = $slots;
    $item['_hours'] = $weeklyHours;
    $item['_load_pct'] = $loadPct;
    $item['_load_lbl'] = $loadLabel;
    $item['_summary'] = !empty($summaryParts) ? implode('  ·  ', array_slice($summaryParts, 0, 2)) : ($isActive ? 'Disponible para sesiones personalizadas' : 'Sin clases asignadas');
    $item['_search'] = strtolower($name . ' ' . ($inst['email'] ?? '') . ' ' . $spec . ' ' . implode(' ', $summaryParts));
    $enriched[] = $item;
}

// Ordenar cada día del calendario semanal por hora
foreach ($calendarByDay as $dk => &$list) {
    usort($list, function ($a, $b) { return strcmp($a['time'], $b['time']); });
}
unset($list);

$total = count($enriched);
?>

<div class="inst-hub" data-inst-root>
    <!-- Encabezado Hero -->
    <header class="module-hero">
        <div class="module-hero-left">
            <span class="module-hero-icon" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-instructors"/></svg>
            </span>
            <div>
                <h2 class="module-hero-title">
                    <span>Instructores</span>
                </h2>
                <p class="module-hero-sub">Control interactivo de horarios, disciplinas y carga semanal del equipo</p>
            </div>
        </div>

        <div class="module-hero-right">
            <label class="search-box">
                <input type="search" class="search-input" placeholder="Buscar por instructor, especialidad o clase..." data-inst-search aria-label="Filtrar instructores">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
            </label>

            <div class="rt-view-tabs" role="group" aria-label="Modo de visualización">
                <button type="button" class="rt-view-tab is-active" data-inst-view="shifts" aria-pressed="true">Vista de Turnos</button>
                <button type="button" class="rt-view-tab" data-inst-view="calendar" aria-pressed="false">Calendario Semanal</button>
                <button type="button" class="rt-view-tab" data-inst-view="table" aria-pressed="false">Tabla</button>
            </div>

            <?php if ($canCreate): ?>
                <a href="/index.php?controller=instructor&action=create" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                    </span>
                    Nuevo Instructor
                </a>
            <?php endif; ?>
        </div>
        <span class="module-hero-line" aria-hidden="true"></span>
    </header>

    <!-- Barra de Filtros por Especialidad + Estado -->
    <div class="inst-filters" role="group" aria-label="Filtrar instructores por especialidad y estado">
        <button type="button" class="inst-filter-pill is-active" data-inst-spec="all" aria-pressed="true">Todos los Instructores</button>
        <button type="button" class="inst-filter-pill" data-inst-spec="mind" aria-pressed="false">Yoga & Pilates</button>
        <button type="button" class="inst-filter-pill" data-inst-spec="combat" aria-pressed="false">CrossFit & Boxeo</button>
        <button type="button" class="inst-filter-pill" data-inst-spec="cardio" aria-pressed="false">Spinning & Cardio</button>
        <button type="button" class="inst-filter-pill" data-inst-spec="strength" aria-pressed="false">Musculación</button>
        <button type="button" class="inst-filter-pill" data-inst-status="active" aria-pressed="false"><i class="inst-dot is-green"></i> Activos</button>
        <button type="button" class="inst-filter-pill" data-inst-status="inactive" aria-pressed="false"><i class="inst-dot is-red"></i> Inactivos</button>
    </div>

    <!-- VISTA 1: MATRIZ DE TURNOS GANTT (06:00 -> 22:00) -->
    <section class="inst-matrix" data-inst-panel="shifts" aria-label="Matriz diaria de turnos por instructor">
        <?php if (empty($enriched)): ?>
            <div class="cards-empty">Todavía no hay instructores registrados.</div>
        <?php else: ?>
            <?php foreach ($enriched as $it): ?>
                <?php $isActive = (($it['status'] ?? 'active') === 'active'); ?>
                <article class="inst-row<?php echo $isActive ? '' : ' is-inactive'; ?>"
                         style="--inst-color: <?php echo $e($it['_color']); ?>;"
                         data-inst-card
                         data-spec="<?php echo $e($it['_group']); ?>"
                         data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                         data-search="<?php echo $e($it['_search']); ?>">
                    <!-- Col 1: Identidad -->
                    <div class="inst-who">
                        <span class="inst-hex" aria-hidden="true"><?php echo $e($it['_initials']); ?></span>
                        <div class="inst-who-body">
                            <div class="inst-name-row">
                                <h3 class="inst-name" title="<?php echo $e($it['name']); ?>"><?php echo $e($it['name']); ?></h3>
                                <span class="inst-code">COACH #<?php echo str_pad((string) (int) $it['id'], 3, '0', STR_PAD_LEFT); ?></span>
                            </div>
                            <span class="inst-email"><?php echo $e($it['email']); ?></span>
                            <div class="inst-tags">
                                <span class="inst-spec-chip"><?php echo $e($it['_spec']); ?></span>
                                <span class="inst-tenure-chip"><?php echo $e($it['_tenure']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Col 2: Línea de tiempo 06:00 -> 22:00 -->
                    <div class="inst-gantt">
                        <div class="inst-ruler" aria-hidden="true">
                            <span>06:00</span><span>08:00</span><span>10:00</span><span>12:00</span><span>14:00</span><span>16:00</span><span>18:00</span><span>20:00</span><span>22:00</span>
                        </div>

                        <?php if (!$isActive): ?>
                            <div class="inst-track is-off">Fuera de turno · Sin clases asignadas</div>
                        <?php else: ?>
                            <div class="inst-track">
                                <!-- Bloque base de disponibilidad en planta -->
                                <div class="inst-slot-free" style="left: 18%; width: 52%;">Disponible · Piso & Personalizado</div>
                                <?php foreach ($it['_slots'] as $sl): ?>
                                    <div class="inst-slot-class"
                                         style="left: <?php echo $sl['left']; ?>%; width: <?php echo $sl['width']; ?>%;"
                                         title="<?php echo $e($sl['name'] . ' · ' . $sl['time'] . ' (' . $sl['days'] . ')'); ?>">
                                        <?php echo $e($sl['name']); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="inst-gantt-foot">
                            <span class="inst-state-txt<?php echo $isActive ? '' : ' is-off'; ?>">
                                <i class="inst-dot <?php echo $isActive ? 'is-green' : 'is-red'; ?>"></i>
                                <?php echo $isActive ? 'Activo · En turno' : 'Inactivo · Fuera de turno'; ?>
                            </span>
                            <span class="inst-next-txt"><?php echo $e($it['_summary']); ?></span>
                        </div>
                    </div>

                    <!-- Col 3: Carga Semanal -->
                    <div class="inst-load">
                        <span class="inst-load-hrs"><?php echo (int) $it['_hours']; ?>h / sem</span>
                        <div class="inst-load-bar" aria-hidden="true">
                            <div class="inst-load-fill" style="width: <?php echo (int) $it['_load_pct']; ?>%;"></div>
                        </div>
                        <span class="inst-load-lbl"><?php echo $e($it['_load_lbl']); ?></span>
                    </div>

                    <!-- Col 4: Acciones -->
                    <div class="inst-actions">
                        <button type="button" class="btn btn-sm btn-secondary" data-inst-jump-cal="<?php echo $e(strtolower($it['name'])); ?>">
                            Ver Horarios
                        </button>
                        <?php if ($showActions): ?>
                            <div class="inst-actions-sub">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=instructor&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="POST" action="/index.php?controller=instructor&action=delete" class="inline-form"
                                          onsubmit="return confirm('¿Está seguro de eliminar a <?php echo $e($it['name']); ?>?')">
                                        <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <div class="cards-empty" data-inst-shifts-empty hidden>Ningún instructor coincide con los filtros actuales.</div>
        <?php endif; ?>
    </section>

    <!-- VISTA 2: CALENDARIO SEMANAL DE CLASES POR COACH -->
    <section data-inst-panel="calendar" hidden aria-label="Calendario semanal de instructores">
        <div class="inst-week-grid">
            <?php foreach ($weekDays as $dk => $dm): ?>
                <div class="inst-week-col">
                    <div class="inst-week-head">
                        <span class="inst-week-day"><?php echo $e($dm['label']); ?></span>
                        <span class="inst-week-cnt"><?php echo count($calendarByDay[$dk]); ?></span>
                    </div>
                    <?php if (empty($calendarByDay[$dk])): ?>
                        <span style="font-size:12px;color:var(--ink-3);">Sin clases grupales</span>
                    <?php else: ?>
                        <?php foreach ($calendarByDay[$dk] as $sl): ?>
                            <div class="inst-week-slot"
                                 style="--inst-color: <?php echo $e($sl['color']); ?>;"
                                 data-inst-cal-slot
                                 data-spec="<?php echo $e($sl['spec']); ?>"
                                 data-status="<?php echo $e($sl['status']); ?>"
                                 data-search="<?php echo $e($sl['search']); ?>">
                                <span class="inst-ws-time"><?php echo $e($sl['time']); ?></span>
                                <span class="inst-ws-cls"><?php echo $e($sl['class']); ?></span>
                                <span class="inst-ws-coach"><?php echo $e($sl['coach']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- VISTA 3: TABLA COMPACTA -->
    <section class="plan-card" data-inst-panel="table" hidden>
        <div class="table-scroll">
            <table class="table member-table">
                <thead>
                    <tr>
                        <th>Instructor</th>
                        <th>Especialidad</th>
                        <th>Teléfono</th>
                        <th>Contratación</th>
                        <th>Carga</th>
                        <th>Estado</th>
                        <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enriched as $it): ?>
                        <?php $isActive = (($it['status'] ?? 'active') === 'active'); ?>
                        <tr data-inst-row
                            data-spec="<?php echo $e($it['_group']); ?>"
                            data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                            data-search="<?php echo $e($it['_search']); ?>">
                            <td>
                                <div class="member-cell">
                                    <span class="inst-hex" style="width:36px;height:36px;font-size:12px;border-radius:10px;--inst-color:<?php echo $e($it['_color']); ?>;"><?php echo $e($it['_initials']); ?></span>
                                    <span class="member-id">
                                        <span class="member-name"><?php echo $e($it['name']); ?></span>
                                        <span class="member-email"><?php echo $e($it['email']); ?></span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="inst-spec-chip" style="--inst-color:<?php echo $e($it['_color']); ?>;"><?php echo $e($it['_spec']); ?></span></td>
                            <td class="member-phone"><?php echo $e($it['phone'] ?: '—'); ?></td>
                            <td class="member-date"><?php echo $e($fmtDate($it['hire_date'])); ?></td>
                            <td><strong><?php echo (int) $it['_hours']; ?>h</strong>/sem</td>
                            <td>
                                <span class="badge badge-<?php echo $isActive ? 'active' : 'inactive'; ?>">
                                    <?php echo $isActive ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </td>
                            <?php if ($showActions): ?>
                                <td class="actions-cell">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=instructor&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/index.php?controller=instructor&action=delete" class="inline-form"
                                              onsubmit="return confirm('¿Está seguro de eliminar este instructor?')">
                                            <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" data-inst-table-empty hidden>
                        <td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">Ningún instructor coincide con los filtros actuales.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
