<?php
/**
 * Vista: Clases Grupales · FitLife Live Studio Schedule
 *
 * Agenda interactiva por día y turno + Live Studio Spotlight + Tarjetas Studio + Tabla.
 * Conectada al 100% con PostgreSQL (classes) y respetando Auth::can.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('class', 'create');
$canEdit = Auth::can('class', 'edit');
$canDelete = Auth::can('class', 'delete');
$showActions = $canEdit || $canDelete;

$dayMap = [
    'lun' => ['short' => 'Lun', 'letter' => 'L', 'match' => 'lunes',     'n' => 1],
    'mar' => ['short' => 'Mar', 'letter' => 'M', 'match' => 'martes',    'n' => 2],
    'mie' => ['short' => 'Mié', 'letter' => 'X', 'match' => 'miér',      'n' => 3],
    'jue' => ['short' => 'Jue', 'letter' => 'J', 'match' => 'jueves',    'n' => 4],
    'vie' => ['short' => 'Vie', 'letter' => 'V', 'match' => 'viernes',   'n' => 5],
    'sab' => ['short' => 'Sáb', 'letter' => 'S', 'match' => 'sáb',       'n' => 6],
];
$todayNum = (int) date('N'); // 1..7

$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'IN';
};

$classifyClass = function ($name) {
    $low = function_exists('mb_strtolower') ? mb_strtolower((string) $name, 'UTF-8') : strtolower((string) $name);
    if (strpos($low, 'spin') !== false || strpos($low, 'cicli') !== false) {
        return ['cat' => 'Cardio Indoor', 'room' => 'Studio Cycling', 'accent' => '#38bdf8', 'img' => '/assets/img/class-hiit.jpg', 'kcal' => '~580 kcal'];
    }
    if (strpos($low, 'yoga') !== false) {
        return ['cat' => 'Mind & Body', 'room' => 'Sala Zen', 'accent' => '#a855f7', 'img' => '/assets/img/class-yoga.jpg', 'kcal' => '~260 kcal'];
    }
    if (strpos($low, 'pilates') !== false) {
        return ['cat' => 'Core & Balance', 'room' => 'Sala Reformer', 'accent' => '#34d399', 'img' => '/assets/img/class-yoga.jpg', 'kcal' => '~320 kcal'];
    }
    if (strpos($low, 'funcional') !== false) {
        return ['cat' => 'Circuito Pro', 'room' => 'Zona Funcional', 'accent' => '#84e83a', 'img' => '/assets/img/hero-workout.jpg', 'kcal' => '~520 kcal'];
    }
    if (strpos($low, 'cross') !== false) {
        return ['cat' => 'Fuerza & WOD', 'room' => 'Box CrossFit', 'accent' => '#fb923c', 'img' => '/assets/img/class-strength.jpg', 'kcal' => '~650 kcal'];
    }
    if (strpos($low, 'zumba') !== false || strpos($low, 'baile') !== false) {
        return ['cat' => 'Baile Cardio', 'room' => 'Sala Ritmo', 'accent' => '#ec4899', 'img' => '/assets/img/class-power.jpg', 'kcal' => '~500 kcal'];
    }
    if (strpos($low, 'box') !== false || strpos($low, 'combat') !== false) {
        return ['cat' => 'Combate HIIT', 'room' => 'Ring Combate', 'accent' => '#f43f5e', 'img' => '/assets/img/class-power.jpg', 'kcal' => '~680 kcal'];
    }
    return ['cat' => 'Entrenamiento', 'room' => 'Studio Principal', 'accent' => '#84e83a', 'img' => '/assets/img/hero-workout.jpg', 'kcal' => '~450 kcal'];
};

$dayCounts = [];
foreach ($dayMap as $dk => $_) { $dayCounts[$dk] = 0; }

$enriched = [];
$morning = [];
$evening = [];
$maxCap = 1;

foreach ($classes as $c) {
    $cap = max(1, (int) ($c['capacity'] ?? 15));
    if ($cap > $maxCap) { $maxCap = $cap; }
}

foreach ($classes as $c) {
    $ts = strtotime((string) ($c['schedule_time'] ?? '08:00:00'));
    $timeStr = $ts ? date('H:i', $ts) : '08:00';
    $hour = $ts ? (int) date('G', $ts) : 8;
    $shift = $hour < 12 ? 'morning' : 'evening';

    $daysRaw = (string) ($c['schedule_days'] ?? '');
    $daysLow = function_exists('mb_strtolower') ? mb_strtolower($daysRaw, 'UTF-8') : strtolower($daysRaw);
    $activeKeys = [];
    foreach ($dayMap as $dk => $dm) {
        $matched = (strpos($daysLow, $dm['match']) !== false)
            || ($dk === 'mie' && strpos($daysLow, 'mier') !== false)
            || ($dk === 'sab' && strpos($daysLow, 'sab') !== false);
        if ($matched) {
            $activeKeys[] = $dk;
            $dayCounts[$dk]++;
        }
    }

    $meta = $classifyClass($c['name'] ?? '');
    $cap = (int) ($c['capacity'] ?? 0);
    $desc = trim((string) ($c['description'] ?? '')) ?: 'Sesión grupal guiada con equipamiento completo en FitLife.';

    $item = $c;
    $item['_time'] = $timeStr;
    $item['_shift'] = $shift;
    $item['_days_keys'] = $activeKeys;
    $item['_days_attr'] = implode(',', $activeKeys);
    $item['_meta'] = $meta;
    $item['_desc'] = $desc;
    $item['_cap_pct'] = min(100, (int) round(($cap / max(1, $maxCap)) * 100));
    $item['_initials'] = $initials($c['instructor'] ?? '');
    $item['_search'] = strtolower(($c['name'] ?? '') . ' ' . ($c['instructor'] ?? '') . ' ' . $daysRaw . ' ' . $meta['cat'] . ' ' . $meta['room'] . ' ' . $desc);

    $enriched[] = $item;
    if ($shift === 'morning') {
        $morning[] = $item;
    } else {
        $evening[] = $item;
    }
}

$total = count($enriched);
$first = !empty($enriched) ? $enriched[0] : null;
?>

<div class="cls-hub" data-cls-root>
    <!-- Encabezado Hero -->
    <header class="module-hero">
        <div class="module-hero-left">
            <span class="module-hero-icon" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-classes"/></svg>
            </span>
            <div>
                <h2 class="module-hero-title">
                    Clases <span>Grupales</span>
                    <span class="count-pill" data-cls-visible-count><?php echo $total; ?></span>
                </h2>
                <p class="module-hero-sub">Agenda en vivo del estudio · horarios, salas, coaches y cupos</p>
            </div>
        </div>

        <div class="module-hero-right">
            <label class="search-box">
                <input type="search" class="search-input" placeholder="Buscar clase, coach o sala..." data-cls-search aria-label="Filtrar clases">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
            </label>

            <div class="rt-view-tabs" role="group" aria-label="Modo de visualización">
                <button type="button" class="rt-view-tab is-active" data-cls-view="agenda" aria-pressed="true">Agenda</button>
                <button type="button" class="rt-view-tab" data-cls-view="cards" aria-pressed="false">Tarjetas</button>
                <button type="button" class="rt-view-tab" data-cls-view="table" aria-pressed="false">Tabla</button>
            </div>

            <?php if ($canCreate): ?>
                <a href="/index.php?controller=class&action=create" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                    </span>
                    Nueva Clase
                </a>
            <?php endif; ?>
        </div>
        <span class="module-hero-line" aria-hidden="true"></span>
    </header>

    <!-- Ribbon Interactivo por Día de la Semana + Turno -->
    <div class="cls-ribbon-bar">
        <div class="cls-days-ribbon" role="group" aria-label="Filtrar por día de la semana">
            <button type="button" class="cls-day-pill is-active" data-cls-day="all" aria-pressed="true">
                <span class="cls-dp-lbl">Todos</span>
                <span class="cls-dp-cnt"><?php echo $total; ?> clases</span>
            </button>
            <?php foreach ($dayMap as $dk => $dm): ?>
                <button type="button"
                        class="cls-day-pill<?php echo $dm['n'] === $todayNum ? ' is-today' : ''; ?>"
                        data-cls-day="<?php echo $e($dk); ?>"
                        aria-pressed="false"
                        title="<?php echo $dm['n'] === $todayNum ? 'Hoy · ' : ''; ?><?php echo $dayCounts[$dk]; ?> sesiones">
                    <span class="cls-dp-lbl"><?php echo $e($dm['short']); ?></span>
                    <span class="cls-dp-cnt"><?php echo $dayCounts[$dk]; ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="cls-shift-pills" role="group" aria-label="Filtrar por turno">
            <button type="button" class="cls-shift-btn is-active" data-cls-shift="all" aria-pressed="true">Todo el día</button>
            <button type="button" class="cls-shift-btn" data-cls-shift="morning" aria-pressed="false">Mañana</button>
            <button type="button" class="cls-shift-btn" data-cls-shift="evening" aria-pressed="false">Tarde / Noche</button>
        </div>
    </div>

    <!-- VISTA 1: AGENDA CRONOLÓGICA + LIVE STUDIO SPOTLIGHT -->
    <section data-cls-panel="agenda" aria-label="Agenda interactiva de clases">
        <?php if (empty($enriched)): ?>
            <div class="cards-empty">Todavía no hay clases registradas.</div>
        <?php else: ?>
            <div class="cls-workspace">
                <div class="cls-timeline-wrap">
                    <?php
                    $blocks = [
                        ['key' => 'morning', 'title' => 'Sesiones de Mañana', 'range' => '06:00 – 12:00', 'items' => $morning],
                        ['key' => 'evening', 'title' => 'Sesiones de Tarde y Noche', 'range' => '17:00 – 21:00', 'items' => $evening],
                    ];
                    $rowCounter = 0;
                    foreach ($blocks as $blk):
                        if (empty($blk['items'])) continue;
                    ?>
                        <div class="cls-block" data-cls-block="<?php echo $e($blk['key']); ?>">
                            <div class="cls-block-head">
                                <h3 class="cls-block-title">
                                    <span class="cls-block-dot is-<?php echo $e($blk['key']); ?>" aria-hidden="true"></span>
                                    <?php echo $e($blk['title']); ?>
                                </h3>
                                <span class="cls-block-sub"><?php echo $e($blk['range']); ?></span>
                            </div>

                            <div class="cls-timeline-list">
                                <?php foreach ($blk['items'] as $it): $rowCounter++; ?>
                                    <article class="cls-row<?php echo $rowCounter === 1 ? ' is-selected' : ''; ?>"
                                             style="--cls-accent: <?php echo $e($it['_meta']['accent']); ?>;"
                                             data-cls-item
                                             data-cls-id="<?php echo (int) $it['id']; ?>"
                                             data-days="<?php echo $e($it['_days_attr']); ?>"
                                             data-shift="<?php echo $e($it['_shift']); ?>"
                                             data-search="<?php echo $e($it['_search']); ?>"
                                             data-sp-name="<?php echo $e($it['name']); ?>"
                                             data-sp-cat="<?php echo $e($it['_meta']['cat']); ?>"
                                             data-sp-room="<?php echo $e($it['_meta']['room']); ?>"
                                             data-sp-img="<?php echo $e($it['_meta']['img']); ?>"
                                             data-sp-time="<?php echo $e($it['_time']); ?>"
                                             data-sp-days="<?php echo $e($it['schedule_days']); ?>"
                                             data-sp-desc="<?php echo $e($it['_desc']); ?>"
                                             data-sp-coach="<?php echo $e($it['instructor']); ?>"
                                             data-sp-initials="<?php echo $e($it['_initials']); ?>"
                                             data-sp-cap="<?php echo (int) $it['capacity']; ?> cupos"
                                             data-sp-kcal="<?php echo $e($it['_meta']['kcal']); ?>"
                                             data-sp-edit="/index.php?controller=class&action=edit&id=<?php echo (int) $it['id']; ?>"
                                             data-sp-delete="/index.php?controller=class&action=delete&id=<?php echo (int) $it['id']; ?>">
                                        <div class="cls-time-col">
                                            <span class="cls-time-val"><?php echo $e($it['_time']); ?></span>
                                            <span class="cls-time-tag"><?php echo $it['_shift'] === 'morning' ? 'AM' : 'PM'; ?></span>
                                        </div>

                                        <img class="cls-thumb" src="<?php echo $e($it['_meta']['img']); ?>" alt="" loading="lazy">

                                        <div class="cls-info">
                                            <div class="cls-title-line">
                                                <h4 class="cls-name"><?php echo $e($it['name']); ?></h4>
                                                <span class="cls-cat-pill"><?php echo $e($it['_meta']['cat']); ?></span>
                                            </div>
                                            <div class="cls-meta-line">
                                                <span><?php echo $e($it['instructor']); ?></span>
                                                <span aria-hidden="true">·</span>
                                                <span class="cls-day-dots" aria-label="<?php echo $e($it['schedule_days']); ?>">
                                                    <?php foreach ($dayMap as $dk => $dm): ?>
                                                        <span class="<?php echo in_array($dk, $it['_days_keys'], true) ? 'is-on' : ''; ?>"><?php echo $dm['letter']; ?></span>
                                                    <?php endforeach; ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="cls-cap-col">
                                            <span class="cls-cap-num"><?php echo (int) $it['capacity']; ?> cupos</span>
                                            <span class="cls-cap-bar" aria-hidden="true">
                                                <span class="cls-cap-fill" style="width: <?php echo $it['_cap_pct']; ?>%;"></span>
                                            </span>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="cards-empty" data-cls-agenda-empty hidden>Ninguna clase coincide con los filtros actuales.</div>
                </div>

                <!-- Panel Derecho: Live Studio Spotlight -->
                <?php if ($first): ?>
                <aside class="cls-spotlight" aria-label="Detalle de clase seleccionada">
                    <div class="cls-spot-media" data-sp-bg style="background-image: url('<?php echo $e($first['_meta']['img']); ?>');">
                        <div class="cls-spot-top">
                            <span class="cls-spot-badge" data-sp-cat-out><?php echo $e($first['_meta']['cat']); ?></span>
                            <span class="cls-spot-room" data-sp-room-out><?php echo $e($first['_meta']['room']); ?></span>
                        </div>
                        <div class="cls-spot-headline">
                            <h3 class="cls-spot-title" data-sp-name-out><?php echo $e($first['name']); ?></h3>
                            <span class="cls-spot-time">⏱ <span data-sp-time-out><?php echo $e($first['_time']); ?></span> · <span data-sp-days-out><?php echo $e($first['schedule_days']); ?></span></span>
                        </div>
                    </div>

                    <div class="cls-spot-body">
                        <p class="cls-spot-desc" data-sp-desc-out><?php echo $e($first['_desc']); ?></p>

                        <div class="cls-spot-grid">
                            <div class="cls-spot-stat">
                                <span class="cls-spot-stat-k">Capacidad</span>
                                <span class="cls-spot-stat-v" data-sp-cap-out><?php echo (int) $first['capacity']; ?> cupos</span>
                            </div>
                            <div class="cls-spot-stat">
                                <span class="cls-spot-stat-k">Gasto estimado</span>
                                <span class="cls-spot-stat-v" data-sp-kcal-out><?php echo $e($first['_meta']['kcal']); ?></span>
                            </div>
                        </div>

                        <div class="cls-spot-coach">
                            <span class="member-avatar" data-sp-init-out aria-hidden="true"><?php echo $e($first['_initials']); ?></span>
                            <div class="member-id">
                                <span class="member-name" data-sp-coach-out><?php echo $e($first['instructor']); ?></span>
                                <span class="member-email">Coach certificado FitLife</span>
                            </div>
                        </div>

                        <?php if ($showActions): ?>
                            <div class="cls-spot-actions">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=class&action=edit&id=<?php echo (int) $first['id']; ?>" class="btn btn-secondary btn-sm" data-sp-edit-link>Editar Clase</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <a href="/index.php?controller=class&action=delete&id=<?php echo (int) $first['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       data-sp-delete-link
                                       onclick="return confirm('¿Está seguro de eliminar esta clase?')">Eliminar</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- VISTA 2: TARJETAS STUDIO -->
    <section data-cls-panel="cards" hidden>
        <div class="cls-cards-grid">
            <?php foreach ($enriched as $it): ?>
                <article class="cls-studio-card"
                         style="--cls-accent: <?php echo $e($it['_meta']['accent']); ?>;"
                         data-cls-card
                         data-days="<?php echo $e($it['_days_attr']); ?>"
                         data-shift="<?php echo $e($it['_shift']); ?>"
                         data-search="<?php echo $e($it['_search']); ?>">
                    <div class="cls-sc-media">
                        <img src="<?php echo $e($it['_meta']['img']); ?>" alt="<?php echo $e($it['name']); ?>" loading="lazy">
                        <div class="cls-sc-overlay">
                            <div class="cls-sc-top">
                                <span class="cls-spot-badge"><?php echo $e($it['_meta']['cat']); ?></span>
                                <span class="cls-sc-clock"><?php echo $e($it['_time']); ?></span>
                            </div>
                            <span class="cls-spot-room" style="align-self:flex-start;"><?php echo $e($it['_meta']['room']); ?></span>
                        </div>
                    </div>

                    <div class="cls-sc-body">
                        <h4 class="cls-name"><?php echo $e($it['name']); ?></h4>
                        <p class="product-desc"><?php echo $e($it['_desc']); ?></p>

                        <div class="cls-day-dots" aria-label="<?php echo $e($it['schedule_days']); ?>">
                            <?php foreach ($dayMap as $dk => $dm): ?>
                                <span class="<?php echo in_array($dk, $it['_days_keys'], true) ? 'is-on' : ''; ?>"><?php echo $dm['letter']; ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="cls-sc-foot">
                            <div class="member-cell" style="gap:8px;">
                                <span class="member-avatar" style="width:28px;height:28px;font-size:11px;" aria-hidden="true"><?php echo $e($it['_initials']); ?></span>
                                <span style="font-size:12.5px;font-weight:600;color:var(--ink);"><?php echo $e($it['instructor']); ?></span>
                            </div>
                            <span class="cls-cap-num"><?php echo (int) $it['capacity']; ?> cupos</span>
                        </div>

                        <?php if ($showActions): ?>
                            <div class="cls-spot-actions">
                                <?php if ($canEdit): ?>
                                    <a href="/index.php?controller=class&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <a href="/index.php?controller=class&action=delete&id=<?php echo (int) $it['id']; ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('¿Está seguro de eliminar esta clase?')">Eliminar</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="cards-empty" data-cls-cards-empty hidden>Ninguna clase coincide con los filtros actuales.</div>
    </section>

    <!-- VISTA 3: TABLA -->
    <section class="plan-card" data-cls-panel="table" hidden>
        <div class="table-scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Clase</th>
                        <th>Instructor</th>
                        <th>Horario</th>
                        <th>Días</th>
                        <th>Capacidad</th>
                        <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enriched as $it): ?>
                        <tr data-cls-row
                            data-days="<?php echo $e($it['_days_attr']); ?>"
                            data-shift="<?php echo $e($it['_shift']); ?>"
                            data-search="<?php echo $e($it['_search']); ?>">
                            <td><span class="id-pill"><?php echo (int) $it['id']; ?></span></td>
                            <td>
                                <span class="prod-table-cell">
                                    <img class="prod-mini-thumb" src="<?php echo $e($it['_meta']['img']); ?>" alt="" loading="lazy">
                                    <span>
                                        <strong><?php echo $e($it['name']); ?></strong>
                                        <span style="display:block;font-size:11.5px;color:var(--ink-3);font-weight:400;"><?php echo $e($it['_meta']['room']); ?></span>
                                    </span>
                                </span>
                            </td>
                            <td><?php echo $e($it['instructor']); ?></td>
                            <td><strong style="font-family:var(--font-mono);color:#bef264;"><?php echo $e($it['_time']); ?></strong></td>
                            <td>
                                <span class="cls-day-dots" style="--cls-accent: <?php echo $e($it['_meta']['accent']); ?>;" title="<?php echo $e($it['schedule_days']); ?>">
                                    <?php foreach ($dayMap as $dk => $dm): ?>
                                        <span class="<?php echo in_array($dk, $it['_days_keys'], true) ? 'is-on' : ''; ?>"><?php echo $dm['letter']; ?></span>
                                    <?php endforeach; ?>
                                </span>
                            </td>
                            <td><strong><?php echo (int) $it['capacity']; ?></strong> cupos</td>
                            <?php if ($showActions): ?>
                                <td class="actions-cell">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=class&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <a href="/index.php?controller=class&action=delete&id=<?php echo (int) $it['id']; ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('¿Está seguro de eliminar esta clase?')">Eliminar</a>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" data-cls-table-empty hidden>
                        <td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">Ninguna clase coincide con los filtros actuales.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
