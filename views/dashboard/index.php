<?php
/**
 * Vista: Dashboard FitLife (limpio y enfocado en lo importante).
 * 1) 4 KPIs clave
 * 2) Bloque principal FitLife: Hero fotográfico + Clases Populares | Actividad Semanal + Dona Casilleros + Metas
 * 3) Fila final destacada: Evolución de Ingresos (Spline) + Entrenador Destacado + Últimos Accesos
 */
require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'G';
};

$days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$daysShort = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
$months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$monthsShort = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

$ts = strtotime($data['today']['d']);
$today = $days[(int) $data['today']['dow']] . ', ' . date('j', $ts) . ' de ' . $months[(int) date('n', $ts) - 1];

$allClassPhotos = [
    '/assets/img/class-hiit.jpg',
    '/assets/img/class-strength.jpg',
    '/assets/img/class-yoga.jpg',
    '/assets/img/class-power.jpg',
];

$classPhoto = function ($name, $idx, array &$used = []) use ($allClassPhotos) {
    $lower = strtolower((string) $name);
    if (strpos($lower, 'yoga') !== false) {
        $pref = '/assets/img/class-yoga.jpg';
    } elseif (strpos($lower, 'pilates') !== false || strpos($lower, 'funcional') !== false || strpos($lower, 'zumba') !== false) {
        $pref = '/assets/img/class-strength.jpg';
    } elseif (strpos($lower, 'cross') !== false || strpos($lower, 'hiit') !== false) {
        $pref = '/assets/img/class-hiit.jpg';
    } elseif (strpos($lower, 'box') !== false || strpos($lower, 'spin') !== false || strpos($lower, 'fuerza') !== false) {
        $pref = '/assets/img/class-power.jpg';
    } else {
        $pref = $allClassPhotos[$idx % count($allClassPhotos)];
    }

    if (!in_array($pref, $used, true)) {
        $used[] = $pref;
        return $pref;
    }
    foreach ($allClassPhotos as $candidate) {
        if (!in_array($candidate, $used, true)) {
            $used[] = $candidate;
            return $candidate;
        }
    }
    return $pref;
};

$classLevel = function ($capacity, $idx) {
    if ((int) $capacity <= 15) {
        return ['Avanzado', 'is-orange'];
    }
    if ((int) $capacity <= 18) {
        return ['Intermedio', 'is-blue'];
    }
    return $idx % 2 === 0 ? ['Principiante', 'is-green'] : ['Intermedio', 'is-blue'];
};

$featuredClasses = $data['featuredClasses'] ?? [];
// Priorizar una clase de fuerza/CrossFit/Funcional como primera del Hero para que coincida con la foto de pesas
$heroOrdered = $featuredClasses;
usort($heroOrdered, function ($a, $b) {
    $score = function ($row) {
        $n = strtolower((string) ($row['name'] ?? ''));
        if (strpos($n, 'cross') !== false || strpos($n, 'fuerza') !== false) { return 0; }
        if (strpos($n, 'funcional') !== false || strpos($n, 'box') !== false) { return 1; }
        if (strpos($n, 'spin') !== false || strpos($n, 'zumba') !== false) { return 2; }
        return 3;
    };
    return $score($a) <=> $score($b);
});

$heroClass = $heroOrdered[0] ?? [
    'id' => 0,
    'name' => 'Full Body Strength',
    'instructor' => 'Equipo FitLife',
    'schedule_time' => '18:00:00',
    'schedule_days' => 'Lunes a Sábado',
    'capacity' => 20,
    'description' => 'Desarrolla fuerza y mejora tu resistencia general con sesiones guiadas.',
];

$heroSlides = [];
foreach ($heroOrdered as $idx => $cls) {
    $dummyUsed = [];
    $heroSlides[] = [
        'id' => (int) $cls['id'],
        'name' => (string) $cls['name'],
        'desc' => (string) ($cls['description'] ?: 'Entrenamiento guiado por ' . $cls['instructor'] . ' en sala principal.'),
        'time' => substr((string) $cls['schedule_time'], 0, 5),
        'instructor' => (string) $cls['instructor'],
        'capacity' => (int) $cls['capacity'] . ' cupos',
        'days' => (string) ($cls['schedule_days'] ?? 'Horario regular'),
        'img' => $idx === 0 ? '/assets/img/hero-workout.jpg' : $classPhoto($cls['name'], $idx, $dummyUsed),
    ];
}
if (empty($heroSlides)) {
    $heroSlides[] = [
        'id' => 0,
        'name' => $heroClass['name'],
        'desc' => $heroClass['description'],
        'time' => '18:00',
        'instructor' => $heroClass['instructor'],
        'capacity' => '20 cupos',
        'days' => 'Lun - Sáb',
        'img' => '/assets/img/hero-workout.jpg',
    ];
}

// Actividad semanal (7 días)
$weekly = $data['weeklyAccesses'] ?? [];
$maxWeekly = 1;
foreach ($weekly as $w) {
    if ((int) $w['total'] > $maxWeekly) {
        $maxWeekly = (int) $w['total'];
    }
}

// Curva Spline SVG de ingresos mensuales (8 meses)
$monthly = $data['monthlyRevenue'] ?? [];
$sumPeriod = 0.0;
$bestMonthVal = 0.0;
$bestIdx = 0;
$maxRev = 0.0;
foreach ($monthly as $idx => $m) {
    $v = (float) $m['total'];
    $sumPeriod += $v;
    if ($v >= $maxRev) {
        $maxRev = $v;
        $bestMonthVal = $v;
        $bestIdx = $idx;
    }
}
$avgMonth = count($monthly) > 0 ? $sumPeriod / count($monthly) : 0.0;

$splineW = 320.0;
$splineH = 112.0;
$pts = [];
$nPts = count($monthly);
if ($nPts >= 2) {
    $ceilRev = $maxRev > 0 ? $maxRev * 1.18 : 100.0;
    foreach ($monthly as $i => $m) {
        $x = ($i / ($nPts - 1)) * ($splineW - 16) + 8;
        $y = $splineH - 14 - (((float) $m['total'] / $ceilRev) * ($splineH - 34));
        $pts[] = ['x' => round($x, 1), 'y' => round($y, 1), 'val' => (float) $m['total']];
    }
} else {
    $pts = [['x' => 8, 'y' => 90, 'val' => 0], ['x' => 312, 'y' => 90, 'val' => 0]];
}

$linePath = 'M ' . $pts[0]['x'] . ' ' . $pts[0]['y'];
for ($i = 0; $i < count($pts) - 1; $i++) {
    $p0 = $pts[$i];
    $p1 = $pts[$i + 1];
    $cx = round(($p0['x'] + $p1['x']) / 2, 1);
    $linePath .= ' C ' . $cx . ' ' . $p0['y'] . ', ' . $cx . ' ' . $p1['y'] . ', ' . $p1['x'] . ' ' . $p1['y'];
}
$areaPath = $linePath . ' L ' . $pts[count($pts) - 1]['x'] . ' ' . $splineH . ' L ' . $pts[0]['x'] . ' ' . $splineH . ' Z';
$peakPt = $pts[$bestIdx] ?? $pts[count($pts) - 1];
$peakPct = $sumPeriod > 0 ? (int) round(($bestMonthVal / $sumPeriod) * 100) : 0;

// Instructores destacados para el Spotlight interactivo (foto coherente por nombre)
$trainerPhoto = function ($name) {
    $first = strtolower(strtok(trim((string) $name), ' ') ?: '');
    $femaleEnds = substr($first, -1) === 'a';
    $maleExceptions = ['luca', 'joshua', 'nikola'];
    if ($femaleEnds && !in_array($first, $maleExceptions, true)) {
        return '/assets/img/trainer-female.jpg';
    }
    return '/assets/img/trainer-spotlight.jpg';
};

$spotlightTrainers = [];
foreach (($data['featuredInstructors'] ?? []) as $inst) {
    $spotlightTrainers[] = [
        'id' => (int) $inst['id'],
        'name' => (string) $inst['name'],
        'spec' => (string) ($inst['specialization'] ?: 'Entrenamiento Personal'),
        'since' => date('Y', strtotime($inst['hire_date'])),
        'img' => $trainerPhoto($inst['name']),
    ];
}
if (empty($spotlightTrainers)) {
    $spotlightTrainers[] = [
        'id' => 0,
        'name' => 'Equipo FitLife',
        'spec' => 'Entrenamiento Personal',
        'since' => date('Y'),
        'img' => '/assets/img/trainer-spotlight.jpg',
    ];
}

// Resumen de Casilleros (Dona SVG)
$lockerCount = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
foreach ($data['lockers'] as $l) {
    $lockerCount[$l['status']] = ($lockerCount[$l['status']] ?? 0) + 1;
}
$totalLockers = count($data['lockers']);
$availPct = $totalLockers > 0 ? (int) round(($lockerCount['available'] / $totalLockers) * 100) : 0;
$occPct = $totalLockers > 0 ? (int) round(($lockerCount['occupied'] / $totalLockers) * 100) : 0;
$maintPct = $totalLockers > 0 ? max(0, 100 - $availPct - $occPct) : 0;

$circ = 289.03;
$lenAvail = $totalLockers > 0 ? ($lockerCount['available'] / $totalLockers) * $circ : 0;
$lenOcc = $totalLockers > 0 ? ($lockerCount['occupied'] / $totalLockers) * $circ : 0;
$lenMaint = $totalLockers > 0 ? ($lockerCount['maintenance'] / $totalLockers) * $circ : 0;

// Estado general
$totalMembers = max(1, (int) $data['totalMembers']);
$activeMembersPct = (int) round(((int) $data['members'] / $totalMembers) * 100);
$lowStockCount = count($data['lowStock']);
?>

<div class="fit-dashboard">
    <!-- Topbar FitLife -->
    <header class="fit-topbar">
        <div class="fit-greeting">
            <?php
            $greetUser = Auth::user();
            $greetName = $greetUser ? trim((string) strtok((string) $greetUser['name'], ' ')) : '';
            ?>
            <h2 data-dynamic-greeting data-greeting-name="<?php echo $e($greetName); ?>">¡Hola<?php echo $greetName !== '' ? ', ' . $e($greetName) : ''; ?>! 💪</h2>
            <p><?php echo $e(ucfirst($today)); ?> · Panel operativo FitLife</p>
        </div>

        <div class="fit-topbar-right">
            <span class="live-clock" aria-label="Hora actual">
                <span class="status-dot" aria-hidden="true"></span>
                <span data-live-clock>--:--</span>
            </span>

            <form class="search-box" data-quick-jump action="/index.php" method="GET">
                <input type="hidden" name="controller" value="member">
                <input type="hidden" name="action" value="index">
                <input type="search" class="search-input" placeholder="Buscar clases, miembros, pagos..." data-dashboard-search aria-label="Buscar en el gimnasio">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
            </form>

            <a class="fit-icon-btn" href="/index.php?controller=product&action=index" title="Productos con stock bajo" aria-label="Alertas de inventario">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-bell"/></svg>
                <?php if ($lowStockCount > 0): ?>
                    <span class="fit-notif-dot"><?php echo $lowStockCount; ?></span>
                <?php endif; ?>
            </a>

            <a class="fit-top-avatar" href="/index.php?controller=member&action=index" title="Miembros activos">FL</a>
        </div>
    </header>

    <!-- Fila 1: 4 tarjetas KPI -->
    <section class="fit-kpi-grid" aria-label="Indicadores principales">
        <a class="fit-kpi-card" href="/index.php?controller=access&action=index">
            <span class="kpi-circle is-green" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg#i-pulse"/></svg>
            </span>
            <span class="fit-kpi-body">
                <span class="fit-kpi-label">En sala ahora</span>
                <span class="fit-kpi-value"><?php echo (int) $data['inside']; ?></span>
                <span class="fit-kpi-unit">personas dentro</span>
                <span class="fit-kpi-delta">↑ <?php echo (int) $data['accesses']; ?> <?php echo (int) $data['accesses'] === 1 ? 'entrada hoy' : 'entradas hoy'; ?></span>
            </span>
        </a>

        <a class="fit-kpi-card" href="/index.php?controller=payment&action=index">
            <span class="kpi-circle is-orange" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg#i-flame"/></svg>
            </span>
            <span class="fit-kpi-body">
                <span class="fit-kpi-label">Ingresos del mes</span>
                <span class="fit-kpi-value">$<?php echo number_format($data['income'], 0, ',', '.'); ?></span>
                <span class="fit-kpi-unit"><?php echo $e(ucfirst($months[(int) date('n', $ts) - 1])); ?></span>
                <span class="fit-kpi-delta">↑ <?php echo (int) $data['paymentsCount']; ?> <?php echo (int) $data['paymentsCount'] === 1 ? 'pago registrado' : 'pagos registrados'; ?></span>
            </span>
        </a>

        <a class="fit-kpi-card" href="/index.php?controller=member&action=index">
            <span class="kpi-circle is-blue" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg#i-members"/></svg>
            </span>
            <span class="fit-kpi-body">
                <span class="fit-kpi-label">Miembros activos</span>
                <span class="fit-kpi-value"><?php echo (int) $data['members']; ?></span>
                <span class="fit-kpi-unit">de <?php echo (int) $data['totalMembers']; ?> socios</span>
                <span class="fit-kpi-delta">↑ <?php echo $activeMembersPct; ?>% membresías al día</span>
            </span>
        </a>

        <a class="fit-kpi-card" href="/index.php?controller=class&action=index">
            <span class="kpi-circle is-purple" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg#i-bolt"/></svg>
            </span>
            <span class="fit-kpi-body">
                <span class="fit-kpi-label">Clases y Rutinas</span>
                <span class="fit-kpi-value"><?php echo (int) $data['classesCount']; ?></span>
                <span class="fit-kpi-unit">clases activas</span>
                <span class="fit-kpi-delta">↑ <?php echo (int) $data['routinesCount']; ?> rutinas · <?php echo (int) $data['instructors']; ?> coaches</span>
            </span>
        </a>
    </section>

    <!-- Fila 2: Bloque Principal FitLife -->
    <div class="fit-body">
        <div class="fit-main-col">
            <!-- Hero Banner -->
            <section class="hero-card"
                     style="background-image: url('<?php echo $e($heroSlides[0]['img']); ?>');"
                     data-hero-slides='<?php echo htmlspecialchars(json_encode($heroSlides, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'
                     aria-label="Clase destacada de hoy">
                <div class="hero-top-bar">
                    <span class="neon-pill">Entrenamiento de Hoy</span>
                    <div class="glass-chips">
                        <span class="glass-chip" data-hero-days><?php echo $e($heroSlides[0]['days']); ?></span>
                        <span class="glass-chip" data-hero-chip-cap><?php echo $e($heroSlides[0]['capacity']); ?></span>
                    </div>
                </div>

                <div class="hero-content">
                    <h3 class="hero-title" data-hero-title><?php echo $e($heroSlides[0]['name']); ?></h3>
                    <p class="hero-desc" data-hero-desc><?php echo $e($heroSlides[0]['desc']); ?></p>
                    <div class="hero-meta">
                        <span class="hero-meta-item">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-clock"/></svg>
                            <span data-hero-time><?php echo $e($heroSlides[0]['time']); ?></span>
                        </span>
                        <span class="hero-meta-item is-flame">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-flame"/></svg>
                            <span data-hero-capacity><?php echo $e($heroSlides[0]['capacity']); ?></span>
                        </span>
                        <span class="hero-meta-item">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-routines"/></svg>
                            <span data-hero-instructor><?php echo $e($heroSlides[0]['instructor']); ?></span>
                        </span>
                    </div>
                    <div class="hero-actions">
                        <a class="btn btn-primary" data-hero-cta href="/index.php?controller=class&action=index">Ver Clases</a>
                        <a class="hero-play-btn" href="/index.php?controller=routine&action=index" title="Ver rutinas" aria-label="Ver rutinas">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-play"/></svg>
                        </a>
                    </div>
                </div>

                <?php if (count($heroSlides) > 1): ?>
                    <div class="hero-dots" role="tablist" aria-label="Cambiar clase destacada">
                        <?php foreach ($heroSlides as $i => $s): ?>
                            <button type="button"
                                    class="hero-dot<?php echo $i === 0 ? ' is-active' : ''; ?>"
                                    data-hero-dot="<?php echo $i; ?>"
                                    aria-label="Ver <?php echo $e($s['name']); ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Clases Populares -->
            <section class="popular-section" aria-label="Clases populares">
                <div class="section-bar">
                    <h3>Clases Populares</h3>
                    <a class="fit-link" href="/index.php?controller=class&action=index">Ver todo</a>
                </div>

                <div class="workout-grid">
                    <?php if (empty($featuredClasses)): ?>
                        <div class="panel"><p class="feed-empty">Todavía no hay clases registradas.</p></div>
                    <?php else: ?>
                        <?php $usedClassPhotos = []; ?>
                        <?php foreach (array_slice($featuredClasses, 0, 4) as $idx => $cls): ?>
                            <?php
                            $photo = $classPhoto($cls['name'], $idx, $usedClassPhotos);
                            [$lvlText, $lvlClass] = $classLevel($cls['capacity'], $idx);
                            ?>
                            <a class="workout-card" href="/index.php?controller=class&action=edit&id=<?php echo (int) $cls['id']; ?>">
                                <div class="workout-thumb">
                                    <img src="<?php echo $e($photo); ?>" alt="<?php echo $e($cls['name']); ?>" loading="lazy">
                                    <span class="workout-play" aria-hidden="true">
                                        <svg><use href="/assets/img/icons.svg#i-play"/></svg>
                                    </span>
                                </div>
                                <div class="workout-info">
                                    <span class="workout-title"><?php echo $e($cls['name']); ?></span>
                                    <span class="workout-meta">⏱ <?php echo $e(substr((string) $cls['schedule_time'], 0, 5)); ?> · 🔥 <?php echo (int) $cls['capacity']; ?> cupos</span>
                                    <span class="workout-level <?php echo $lvlClass; ?>"><?php echo $e($lvlText); ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Columna Derecha FitLife -->
        <aside class="fit-side-col" aria-label="Analítica lateral">
            <section class="panel" aria-label="Actividad semanal">
                <div class="panel-head">
                    <h3>Actividad Semanal</h3>
                    <a class="panel-link" href="/index.php?controller=access&action=index">Ver todo</a>
                </div>
                <div class="weekly-chart" role="img" aria-label="Entradas registradas en los últimos 7 días">
                    <div class="weekly-yaxis" aria-hidden="true">
                        <span>100%</span>
                        <span>75%</span>
                        <span>50%</span>
                        <span>25%</span>
                        <span>0%</span>
                    </div>
                    <div class="weekly-plot">
                        <?php foreach ($weekly as $w): ?>
                            <?php
                            $cnt = (int) $w['total'];
                            $pct = $maxWeekly > 0 ? (int) round(($cnt / $maxWeekly) * 100) : 0;
                            $barH = $cnt > 0 ? max(18, $pct) : 8;
                            $dayLbl = $daysShort[((int) $w['dow']) % 7];
                            ?>
                            <div class="weekly-col">
                                <span class="weekly-tip"><?php echo $cnt; ?> <?php echo $cnt === 1 ? 'entrada' : 'entradas'; ?></span>
                                <div class="weekly-bar-wrap">
                                    <div class="weekly-bar<?php echo $cnt === 0 ? ' is-empty' : ''; ?>" style="height: <?php echo $barH; ?>%;"></div>
                                </div>
                                <span class="weekly-day"><?php echo $e($dayLbl); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="panel" aria-label="Resumen de casilleros">
                <div class="panel-head">
                    <h3>Resumen de Casilleros</h3>
                    <a class="panel-link" href="/index.php?controller=locker&action=index">Ver todo</a>
                </div>
                <div class="donut-wrap">
                    <div class="donut-box" aria-hidden="true">
                        <svg class="donut-svg" viewBox="0 0 116 116">
                            <circle class="donut-track" cx="58" cy="58" r="46"/>
                            <?php if ($lenAvail > 0): ?>
                                <circle class="donut-seg" cx="58" cy="58" r="46" stroke="var(--accent)"
                                        stroke-dasharray="<?php echo number_format($lenAvail, 2, '.', ''); ?> <?php echo number_format($circ, 2, '.', ''); ?>"
                                        stroke-dashoffset="0"/>
                            <?php endif; ?>
                            <?php if ($lenOcc > 0): ?>
                                <circle class="donut-seg" cx="58" cy="58" r="46" stroke="#f97316"
                                        stroke-dasharray="<?php echo number_format($lenOcc, 2, '.', ''); ?> <?php echo number_format($circ, 2, '.', ''); ?>"
                                        stroke-dashoffset="-<?php echo number_format($lenAvail, 2, '.', ''); ?>"/>
                            <?php endif; ?>
                            <?php if ($lenMaint > 0): ?>
                                <circle class="donut-seg" cx="58" cy="58" r="46" stroke="#8b5cf6"
                                        stroke-dasharray="<?php echo number_format($lenMaint, 2, '.', ''); ?> <?php echo number_format($circ, 2, '.', ''); ?>"
                                        stroke-dashoffset="-<?php echo number_format($lenAvail + $lenOcc, 2, '.', ''); ?>"/>
                            <?php endif; ?>
                        </svg>
                        <div class="donut-center">
                            <span class="donut-big"><?php echo $lockerCount['occupied']; ?></span>
                            <span class="donut-sub">/ <?php echo $totalLockers; ?> en uso</span>
                        </div>
                    </div>

                    <ul class="donut-list">
                        <li>
                            <span class="donut-dot is-green"></span>
                            <span class="donut-name">Disponibles</span>
                            <span class="donut-pct"><?php echo $availPct; ?>%</span>
                            <span class="donut-qty"><?php echo $lockerCount['available']; ?></span>
                        </li>
                        <li>
                            <span class="donut-dot is-orange"></span>
                            <span class="donut-name">Ocupados</span>
                            <span class="donut-pct"><?php echo $occPct; ?>%</span>
                            <span class="donut-qty"><?php echo $lockerCount['occupied']; ?></span>
                        </li>
                        <li>
                            <span class="donut-dot is-purple"></span>
                            <span class="donut-name">Mant.</span>
                            <span class="donut-pct"><?php echo $maintPct; ?>%</span>
                            <span class="donut-qty"><?php echo $lockerCount['maintenance']; ?></span>
                        </li>
                    </ul>
                </div>
            </section>
        </aside>
    </div>

    <!-- Fila 3 (Final): Evolución de Ingresos + Entrenador Destacado + Últimos Accesos -->
    <section class="bento-showcase" aria-label="Resumen destacado">
        <div class="spline-card">
            <div class="spline-top">
                <div>
                    <span class="eyebrow-dot">Resumen Financiero</span>
                    <h3 class="spline-title">Evolución de Ingresos</h3>
                </div>
                <div class="spline-mini-stats">
                    <div class="spline-mini">
                        <span class="spline-mini-lbl">Mejor mes</span>
                        <span class="spline-mini-val">$<?php echo number_format($bestMonthVal, 0, ',', '.'); ?></span>
                    </div>
                    <div class="spline-mini">
                        <span class="spline-mini-lbl">Promedio</span>
                        <span class="spline-mini-val">$<?php echo number_format($avgMonth, 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <div class="spline-big-row">
                <span class="spline-big">$<?php echo number_format($sumPeriod, 0, ',', '.'); ?></span>
                <span class="spline-big-sub">Últimos 8 meses</span>
            </div>

            <div>
                <div class="spline-svg-wrap">
                    <svg class="spline-svg" viewBox="0 0 320 112" preserveAspectRatio="none" role="img" aria-label="Curva de ingresos mensuales">
                        <defs>
                            <linearGradient id="splineAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.34"/>
                                <stop offset="100%" stop-color="var(--accent)" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="<?php echo $areaPath; ?>" fill="url(#splineAreaGrad)"/>
                        <path d="<?php echo $linePath; ?>" fill="none" stroke="var(--accent-hover)" stroke-width="2.6" stroke-linecap="round"/>
                        <circle cx="<?php echo $peakPt['x']; ?>" cy="<?php echo $peakPt['y']; ?>" r="5" fill="#0d1117" stroke="#ffffff" stroke-width="2.5"/>
                        <g transform="translate(<?php echo max(28, min(270, $peakPt['x'])); ?>, <?php echo max(22, $peakPt['y'] - 16); ?>)">
                            <rect x="-24" y="-11" width="48" height="20" rx="10" fill="#1c242e" stroke="rgba(255,255,255,0.2)"/>
                            <text x="0" y="3" text-anchor="middle" fill="#ffffff" font-size="10" font-weight="700" font-family="Instrument Sans, sans-serif"><?php echo $peakPct; ?>%</text>
                        </g>
                    </svg>
                </div>
                <div class="spline-months" aria-hidden="true">
                    <?php foreach ($monthly as $m): ?>
                        <span><?php echo $e($monthsShort[((int) $m['month_num'] - 1 + 12) % 12]); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="trainer-spotlight"
             style="background-image: url('<?php echo $e($spotlightTrainers[0]['img']); ?>');"
             data-trainers='<?php echo htmlspecialchars(json_encode($spotlightTrainers, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'>
            <div class="spotlight-top">
                <span class="neon-pill">Personal Trainer</span>
                <?php if (count($spotlightTrainers) > 1): ?>
                    <div class="trainer-tabs" role="tablist" aria-label="Cambiar instructor destacado">
                        <?php foreach ($spotlightTrainers as $ti => $tr): ?>
                            <button type="button"
                                    class="trainer-tab<?php echo $ti === 0 ? ' is-active' : ''; ?>"
                                    data-trainer-tab="<?php echo $ti; ?>"
                                    aria-label="Ver <?php echo $e($tr['name']); ?>"><?php echo $ti + 1; ?></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="spotlight-bottom">
                <h3 class="spotlight-name" data-trainer-name><?php echo $e($spotlightTrainers[0]['name']); ?></h3>
                <div class="spotlight-foot">
                    <span class="neon-pill" data-trainer-spec><?php echo $e($spotlightTrainers[0]['spec']); ?></span>
                    <a class="btn-pill-light"
                       data-trainer-link
                       href="<?php echo $spotlightTrainers[0]['id'] > 0 ? '/index.php?controller=instructor&action=edit&id=' . (int) $spotlightTrainers[0]['id'] : '/index.php?controller=instructor&action=index'; ?>">Ver Perfil</a>
                </div>
            </div>
        </div>

        <section class="panel" aria-label="Últimos accesos">
            <div class="panel-head">
                <h3>Últimos accesos</h3>
                <a class="panel-link" href="/index.php?controller=access&action=index">Ver todo</a>
            </div>
            <?php if (empty($data['lastAccesses'])): ?>
                <p class="feed-empty">Sin accesos registrados.</p>
            <?php else: ?>
                <ul class="feed">
                    <?php foreach ($data['lastAccesses'] as $a): ?>
                        <li>
                            <span class="feed-left">
                                <span class="feed-avatar" aria-hidden="true"><?php echo $e($initials($a['name'])); ?></span>
                                <span class="feed-main">
                                    <span class="feed-title"><?php echo $e($a['name']); ?></span>
                                    <span class="feed-meta"><?php echo $e(date('d/m H:i', strtotime($a['access_time']))); ?></span>
                                </span>
                            </span>
                            <span class="badge <?php echo $a['access_type'] === 'entry' ? 'badge-entry' : 'badge-exit'; ?>"><?php echo $a['access_type'] === 'entry' ? 'Entrada' : 'Salida'; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
