<?php
/**
 * Vista: Rutinas de Ejercicios · FitLife Smart HUB
 *
 * Mapa Biomecánico interactivo + Flujo de Entrenamiento Semanal + Matriz + Lista.
 * Conectado al 100% con PostgreSQL (routines + members) y respetando Auth::can.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('routine', 'create');
$canEdit = Auth::can('routine', 'edit');
$canDelete = Auth::can('routine', 'delete');
$showActions = $canEdit || $canDelete;

$levelLabels = [
    'beginner'     => 'Principiante',
    'intermediate' => 'Intermedio',
    'advanced'     => 'Avanzado',
];

$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'PL';
};

$classifyMuscle = function ($exercise, $routineName) {
    $text = function_exists('mb_strtolower')
        ? mb_strtolower($exercise . ' ' . $routineName, 'UTF-8')
        : strtolower($exercise . ' ' . $routineName);

    if (strpos($text, 'dominada') !== false || strpos($text, 'remo') !== false || strpos($text, 'espalda') !== false || strpos($text, 'jalon') !== false) {
        return ['zone' => 'upper', 'muscle' => 'Espalda'];
    }
    if (strpos($text, 'press') !== false || strpos($text, 'pecho') !== false || strpos($text, 'flexion') !== false || strpos($text, 'fondo') !== false) {
        return ['zone' => 'upper', 'muscle' => 'Pectoral'];
    }
    if (strpos($text, 'tricep') !== false || strpos($text, 'trícep') !== false || strpos($text, 'bicep') !== false || strpos($text, 'polea') !== false || strpos($text, 'hombro') !== false) {
        return ['zone' => 'upper', 'muscle' => 'Brazos'];
    }
    if (strpos($text, 'plancha') !== false || strpos($text, 'abdom') !== false || strpos($text, 'core') !== false || strpos($text, 'burpee') !== false) {
        return ['zone' => 'core', 'muscle' => 'Core'];
    }
    if (strpos($text, 'peso muerto') !== false) {
        return ['zone' => 'lower', 'muscle' => 'Posterior'];
    }
    if (strpos($text, 'sentadilla') !== false || strpos($text, 'salto') !== false || strpos($text, 'pierna') !== false || strpos($text, 'zancada') !== false || strpos($text, 'prensa') !== false) {
        return ['zone' => 'lower', 'muscle' => 'Piernas'];
    }
    return ['zone' => 'upper', 'muscle' => 'Torso'];
};

$classifyType = function ($routineName) {
    $low = function_exists('mb_strtolower') ? mb_strtolower((string) $routineName, 'UTF-8') : strtolower((string) $routineName);
    if (strpos($low, 'hiit') !== false || strpos($low, 'cardio') !== false) { return 'hiit'; }
    if (strpos($low, 'full body') !== false || strpos($low, 'funcional') !== false) { return 'fullbody'; }
    if (strpos($low, 'hipertrofia') !== false || strpos($low, 'pecho') !== false || strpos($low, 'volumen') !== false) { return 'hypertrophy'; }
    return 'strength';
};

$total = count($rows);
$distinctRoutines = [];
$zoneCounts = ['upper' => 0, 'core' => 0, 'lower' => 0];
$typeCounts = ['strength' => 0, 'hypertrophy' => 0, 'fullbody' => 0, 'hiit' => 0];
$muscleCounts = [];
$intensitySum = 0;
$enriched = [];
$byDay = [];

foreach ($rows as $r) {
    $rName = (string) ($r['name'] ?? 'Rutina');
    $exName = (string) ($r['exercise'] ?? '');
    $lvl = (string) ($r['level'] ?? 'beginner');
    $sets = max(1, (int) ($r['sets'] ?? 3));
    $reps = max(1, (int) ($r['reps'] ?? 10));
    $rest = (int) ($r['rest_seconds'] ?? 60);
    $dayNum = (int) ($r['day_of_week'] ?? 1);
    $dayName = $days[$dayNum] ?? 'Lunes';
    $memberName = trim((string) ($r['member_id_label'] ?? ''));

    $mInfo = $classifyMuscle($exName, $rName);
    $rType = $classifyType($rName);

    if ($lvl === 'advanced') {
        $intensity = min(98, 84 + $sets * 2);
        $intCls = 'is-high';
        $barsOn = 4;
    } elseif ($lvl === 'intermediate') {
        $intensity = min(88, 66 + $sets * 3);
        $intCls = 'is-mid';
        $barsOn = 3;
    } else {
        $intensity = min(68, 42 + $sets * 3);
        $intCls = 'is-low';
        $barsOn = 2;
    }

    $distinctRoutines[$rName] = true;
    $zoneCounts[$mInfo['zone']]++;
    $typeCounts[$rType]++;
    $muscleCounts[$mInfo['muscle']] = ($muscleCounts[$mInfo['muscle']] ?? 0) + 1;
    $intensitySum += $intensity;

    $item = $r;
    $item['_day_name'] = $dayName;
    $item['_member'] = $memberName !== '' ? $memberName : 'Plantilla · Libre';
    $item['_is_template'] = ($memberName === '');
    $item['_initials'] = $memberName !== '' ? $initials($memberName) : 'PL';
    $item['_level_label'] = $levelLabels[$lvl] ?? $lvl;
    $item['_zone'] = $mInfo['zone'];
    $item['_muscle'] = $mInfo['muscle'];
    $item['_type'] = $rType;
    $item['_intensity'] = $intensity;
    $item['_int_cls'] = $intCls;
    $item['_bars_on'] = $barsOn;
    $item['_rest'] = $rest;
    $item['_search'] = strtolower($rName . ' ' . $exName . ' ' . $item['_member'] . ' ' . $dayName . ' ' . $mInfo['muscle'] . ' ' . $item['_level_label']);

    $enriched[] = $item;
    if (!isset($byDay[$dayNum])) {
        $byDay[$dayNum] = [
            'day_num'  => $dayNum,
            'day_name' => $dayName,
            'routines' => [],
            'items'    => [],
        ];
    }
    $byDay[$dayNum]['routines'][$rName] = true;
    $byDay[$dayNum]['items'][] = $item;
}

ksort($byDay);
$routineTypeCount = count($distinctRoutines);
$avgLoad = $total > 0 ? (int) round($intensitySum / $total) : 0;
$loadState = $avgLoad >= 82 ? 'Alta' : ($avgLoad >= 55 ? 'Óptimo' : 'Ligero');

$upperPct = $total > 0 ? (int) round(($zoneCounts['upper'] / $total) * 100) : 0;
$corePct  = $total > 0 ? (int) round(($zoneCounts['core'] / $total) * 100) : 0;
$lowerPct = $total > 0 ? max(0, 100 - $upperPct - $corePct) : 0;

$gaugeCirc = 175.9; // r = 28
$gaugeDash = $total > 0 ? round(min(1, $total / 16) * $gaugeCirc, 1) : 0;

$typeMeta = [
    'strength'    => ['label' => 'Fuerza',      'color' => '#38bdf8'],
    'hypertrophy' => ['label' => 'Hipertrofia', 'color' => '#4ade80'],
    'fullbody'    => ['label' => 'Full Body',   'color' => '#fbbf24'],
    'hiit'        => ['label' => 'HIIT',        'color' => '#fb7185'],
];

// Ordenar músculos por frecuencia para chips de filtro rápido
arsort($muscleCounts);
?>

<div class="rt-hub" data-rt-root>
    <!-- Encabezado Hero Smart HUB -->
    <header class="module-hero">
        <div class="module-hero-left">
            <span class="module-hero-icon" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-routines"/></svg>
            </span>
            <div>
                <h2 class="module-hero-title">
                    Rutinas de Ejercicios · <span>FitLife Smart HUB</span>
                    <span class="count-pill" data-rt-visible-count><?php echo $total; ?></span>
                </h2>
                <p class="module-hero-sub">Gestión inteligente de planes, biomecánica muscular y carga semanal por socio</p>
            </div>
        </div>

        <div class="module-hero-right">
            <label class="search-box">
                <input type="search" class="search-input" placeholder="Buscar rutina, ejercicio o socio..." data-rt-search aria-label="Filtrar rutinas">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
            </label>

            <?php if ($canCreate): ?>
                <a href="/index.php?controller=routine&action=create" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                    </span>
                    Nueva Rutina
                </a>
            <?php endif; ?>
        </div>
        <span class="module-hero-line" aria-hidden="true"></span>
    </header>

    <!-- 3 Tarjetas KPI de Telemetría Real -->
    <section class="rt-kpis" aria-label="Resumen de carga y planes">
        <!-- KPI 1: Planes Activos + Gauge Circular -->
        <article class="rt-kpi">
            <div class="rt-kpi-row">
                <div>
                    <h3 class="rt-kpi-title"><?php echo $total; ?> Ejercicios Activos</h3>
                    <p class="rt-kpi-sub">Volumen estructurado en <?php echo count($byDay); ?> días de la semana</p>
                    <span class="rt-kpi-live"><i aria-hidden="true"></i> Volumen Live · <?php echo $routineTypeCount; ?> rutinas</span>
                </div>
                <div class="rt-gauge" aria-hidden="true">
                    <svg viewBox="0 0 72 72">
                        <defs>
                            <linearGradient id="rtGaugeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#38bdf8"/>
                                <stop offset="55%" stop-color="#4ade80"/>
                                <stop offset="100%" stop-color="#bef264"/>
                            </linearGradient>
                        </defs>
                        <circle cx="36" cy="36" r="28" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="6"/>
                        <circle cx="36" cy="36" r="28" fill="none" stroke="url(#rtGaugeGrad)" stroke-width="6" stroke-linecap="round"
                                stroke-dasharray="<?php echo $gaugeDash; ?> <?php echo $gaugeCirc; ?>"/>
                    </svg>
                    <div class="rt-gauge-center">
                        <span class="rt-gauge-num"><?php echo $total; ?></span>
                        <span class="rt-gauge-lbl">Planes</span>
                    </div>
                </div>
            </div>
        </article>

        <!-- KPI 2: Tipos de Rutina con barras clicables -->
        <article class="rt-kpi">
            <div>
                <h3 class="rt-kpi-title"><?php echo $routineTypeCount; ?> Tipos de Rutina</h3>
                <p class="rt-kpi-sub">Distribución por enfoque · clic para filtrar</p>
            </div>
            <div class="rt-type-grid" role="group" aria-label="Filtrar por tipo de rutina">
                <?php foreach ($typeMeta as $tk => $tm): ?>
                    <?php $pct = $total > 0 ? max(12, (int) round(($typeCounts[$tk] / $total) * 100)) : 0; ?>
                    <button type="button" class="rt-type-btn" data-rt-type-filter="<?php echo $e($tk); ?>" aria-pressed="false" title="Filtrar por <?php echo $e($tm['label']); ?>">
                        <span class="rt-type-head">
                            <span class="rt-type-dot" style="background: <?php echo $tm['color']; ?>;"></span>
                            <span><?php echo $e($tm['label']); ?></span>
                        </span>
                        <span class="rt-type-bar">
                            <span class="rt-type-fill" style="width: <?php echo $typeCounts[$tk] > 0 ? $pct : 0; ?>%; background: <?php echo $tm['color']; ?>;"></span>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        </article>

        <!-- KPI 3: Carga Semanal Promedio + Onda ECG -->
        <article class="rt-kpi">
            <div class="rt-kpi-row">
                <div>
                    <h3 class="rt-kpi-title">Carga Semanal Promedio</h3>
                    <p class="rt-kpi-sub">Intensidad progresiva adaptada por nivel</p>
                </div>
                <svg class="rt-ecg" viewBox="0 0 110 38" fill="none" aria-hidden="true">
                    <path d="M2 20 H22 L28 14 L34 24 L42 18 H52 L58 4 L64 34 L70 15 L76 22 H88 L93 17 L98 20 H108"
                          stroke="#84e83a" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div>
                <div class="rt-load-meta">
                    <span>Intensidad carga</span>
                    <span class="rt-load-pct"><?php echo $avgLoad; ?>% <?php echo $loadState; ?></span>
                </div>
                <div class="rt-load-track" aria-hidden="true">
                    <div class="rt-load-fill" style="width: <?php echo $avgLoad; ?>%;"></div>
                </div>
            </div>
        </article>
    </section>

    <!-- Espacio Principal 2 Columnas: Mapa Biomecánico + Flujo Semanal -->
    <section class="rt-workspace">
        <!-- COLUMNA IZQUIERDA: MAPA BIOMECÁNICO DE CARGA -->
        <aside class="rt-panel" aria-label="Mapa biomecánico de carga muscular">
            <div class="rt-panel-head" style="margin-bottom: 10px;">
                <div>
                    <h3 class="rt-panel-title">Mapa Biomecánico de Carga</h3>
                    <p class="rt-panel-sub">Enfoque Muscular Semanal · <?php echo $total; ?> Ejercicios</p>
                </div>
            </div>

            <div class="rt-bio-stage">
                <svg class="rt-bio-svg" viewBox="0 0 320 388" role="img" aria-label="Mapa anatómico interactivo por zona muscular">
                    <defs>
                        <radialGradient id="bioHeatUpper" cx="50%" cy="45%" r="55%">
                            <stop offset="0%" stop-color="#fef08a"/>
                            <stop offset="45%" stop-color="#fb923c"/>
                            <stop offset="100%" stop-color="#c2410c" stop-opacity="0.88"/>
                        </radialGradient>
                        <radialGradient id="bioHeatCore" cx="50%" cy="50%" r="55%">
                            <stop offset="0%" stop-color="#fde047"/>
                            <stop offset="50%" stop-color="#f59e0b"/>
                            <stop offset="100%" stop-color="#b45309" stop-opacity="0.85"/>
                        </radialGradient>
                        <radialGradient id="bioHeatLower" cx="50%" cy="45%" r="55%">
                            <stop offset="0%" stop-color="#fed7aa"/>
                            <stop offset="45%" stop-color="#f97316"/>
                            <stop offset="100%" stop-color="#9a3412" stop-opacity="0.88"/>
                        </radialGradient>
                        <linearGradient id="bioBodyGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#475569"/>
                            <stop offset="50%" stop-color="#334155"/>
                            <stop offset="100%" stop-color="#1e293b"/>
                        </linearGradient>
                    </defs>

                    <!-- Aura biomecánica de fondo -->
                    <ellipse cx="145" cy="195" rx="76" ry="150" fill="rgba(56,189,248,0.06)"/>
                    <ellipse cx="145" cy="366" rx="52" ry="8" fill="rgba(0,0,0,0.55)"/>

                    <!-- Cabeza y cuello (silueta anatómica base) -->
                    <g fill="url(#bioBodyGrad)" stroke="rgba(148,163,184,0.42)" stroke-width="1.1">
                        <ellipse cx="145" cy="34" rx="14" ry="18"/>
                        <path d="M137 50 L153 50 L156 64 L134 64 Z"/>
                        <!-- Contorno brazos exteriores y antebrazos -->
                        <path d="M104 82 C95 104 92 130 89 156 L84 188 L76 202 L83 207 L92 195 L100 162 L108 124 Z"/>
                        <path d="M186 82 C195 104 198 130 201 156 L206 188 L214 202 L207 207 L198 195 L190 162 L182 124 Z"/>
                        <!-- Pies y tobillos -->
                        <path d="M123 324 L135 324 L133 356 L118 363 L115 358 L124 348 Z"/>
                        <path d="M167 324 L155 324 L157 356 L172 363 L175 358 L166 348 Z"/>
                    </g>

                    <!-- ZONA 1: TREN SUPERIOR (Hombros, Pectorales, Dorsales, Brazos) -->
                    <g class="bio-zone" data-bio-zone="upper" tabindex="0" role="button" aria-label="Filtrar por Tren Superior (<?php echo $upperPct; ?>%)">
                        <!-- Trapecio y clavícula -->
                        <path d="M133 63 L112 71 L145 78 L178 71 L157 63 Z" fill="url(#bioHeatUpper)" opacity="0.72"/>
                        <!-- Deltoides Izquierdo y Derecho -->
                        <path d="M103 77 C97 86 98 101 107 108 L116 94 L114 73 Z" fill="url(#bioHeatUpper)" stroke="#fdba74" stroke-width="0.7"/>
                        <path d="M187 77 C193 86 192 101 183 108 L174 94 L176 73 Z" fill="url(#bioHeatUpper)" stroke="#fdba74" stroke-width="0.7"/>
                        <!-- Pectorales esculpidos -->
                        <path d="M115 76 C125 75 138 77 144 82 L144 109 C133 112 119 108 113 98 Z" fill="url(#bioHeatUpper)" stroke="#fde68a" stroke-width="0.7"/>
                        <path d="M175 76 C165 75 152 77 146 82 L146 109 C157 112 171 108 177 98 Z" fill="url(#bioHeatUpper)" stroke="#fde68a" stroke-width="0.7"/>
                        <!-- Bíceps / Tríceps superiores -->
                        <ellipse cx="103" cy="122" rx="7" ry="17" transform="rotate(8 103 122)" fill="url(#bioHeatUpper)" opacity="0.82"/>
                        <ellipse cx="187" cy="122" rx="7" ry="17" transform="rotate(-8 187 122)" fill="url(#bioHeatUpper)" opacity="0.82"/>
                        <!-- Dorsales laterales -->
                        <path d="M114 104 L121 138 L128 135 L124 109 Z" fill="#ea580c" opacity="0.75"/>
                        <path d="M176 104 L169 138 L162 135 L166 109 Z" fill="#ea580c" opacity="0.75"/>
                    </g>

                    <!-- ZONA 2: CORE (Abdominales y Oblicuos) -->
                    <g class="bio-zone" data-bio-zone="core" tabindex="0" role="button" aria-label="Filtrar por Core (<?php echo $corePct; ?>%)">
                        <!-- Oblicuos -->
                        <path d="M121 124 L132 126 L133 174 L123 168 Z" fill="url(#bioHeatCore)" opacity="0.68"/>
                        <path d="M169 124 L158 126 L157 174 L167 168 Z" fill="url(#bioHeatCore)" opacity="0.68"/>
                        <!-- 6-Pack recto abdominal -->
                        <rect x="134" y="114" width="10" height="14" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <rect x="146" y="114" width="10" height="14" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <rect x="134" y="131" width="10" height="15" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <rect x="146" y="131" width="10" height="15" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <rect x="135" y="149" width="9" height="16" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <rect x="146" y="149" width="9" height="16" rx="4" fill="url(#bioHeatCore)" stroke="#fef08a" stroke-width="0.5"/>
                        <path d="M126 172 L164 172 L156 188 L134 188 Z" fill="#334155" stroke="rgba(148,163,184,0.35)" stroke-width="0.8"/>
                    </g>

                    <!-- ZONA 3: TREN INFERIOR (Cuádriceps, Aductores y Gemelos) -->
                    <g class="bio-zone" data-bio-zone="lower" tabindex="0" role="button" aria-label="Filtrar por Tren Inferior (<?php echo $lowerPct; ?>%)">
                        <!-- Muslo Izquierdo (Cuádriceps) -->
                        <path d="M120 179 C114 205 114 236 121 262 L138 262 C142 236 143 206 142 184 Z" fill="url(#bioHeatLower)" stroke="#fdba74" stroke-width="0.7"/>
                        <!-- Muslo Derecho (Cuádriceps) -->
                        <path d="M170 179 C176 205 176 236 169 262 L152 262 C148 236 147 206 148 184 Z" fill="url(#bioHeatLower)" stroke="#fdba74" stroke-width="0.7"/>
                        <!-- Rodillas -->
                        <ellipse cx="129" cy="267" rx="8" ry="6" fill="#475569"/>
                        <ellipse cx="161" cy="267" rx="8" ry="6" fill="#475569"/>
                        <!-- Pantorrillas / Gemelos -->
                        <path d="M121 275 C117 293 119 312 124 326 L134 326 C137 310 138 292 135 275 Z" fill="url(#bioHeatLower)" opacity="0.78"/>
                        <path d="M169 275 C173 293 171 312 166 326 L156 326 C153 310 152 292 155 275 Z" fill="url(#bioHeatLower)" opacity="0.78"/>
                    </g>

                    <!-- CALLOUT 1: TREN SUPERIOR -->
                    <g class="bio-callout" data-bio-zone="upper">
                        <polyline points="174,88 196,72 204,72" fill="none" stroke="#84e83a" stroke-width="1.3"/>
                        <circle cx="174" cy="88" r="3" fill="#84e83a"/>
                        <rect x="204" y="59" width="110" height="26" rx="7" fill="rgba(16,24,32,0.92)" stroke="#84e83a" stroke-width="1.2"/>
                        <text x="259" y="76" text-anchor="middle" fill="#ecfccb" font-size="10.5" font-weight="700" font-family="Instrument Sans, sans-serif">Tren Superior: <?php echo $upperPct; ?>%</text>
                    </g>

                    <!-- CALLOUT 2: CORE -->
                    <g class="bio-callout" data-bio-zone="core">
                        <polyline points="158,144 216,144" fill="none" stroke="#38bdf8" stroke-width="1.3"/>
                        <circle cx="158" cy="144" r="3" fill="#38bdf8"/>
                        <rect x="216" y="131" width="90" height="26" rx="7" fill="rgba(16,24,32,0.92)" stroke="#38bdf8" stroke-width="1.2"/>
                        <text x="261" y="148" text-anchor="middle" fill="#e0f2fe" font-size="10.5" font-weight="700" font-family="Instrument Sans, sans-serif">Core: <?php echo $corePct; ?>%</text>
                    </g>

                    <!-- CALLOUT 3: TREN INFERIOR -->
                    <g class="bio-callout" data-bio-zone="lower">
                        <polyline points="122,226 106,246 98,246" fill="none" stroke="#84e83a" stroke-width="1.3"/>
                        <circle cx="122" cy="226" r="3" fill="#84e83a"/>
                        <rect x="6" y="233" width="106" height="26" rx="7" fill="rgba(16,24,32,0.92)" stroke="#84e83a" stroke-width="1.2"/>
                        <text x="59" y="250" text-anchor="middle" fill="#ecfccb" font-size="10.5" font-weight="700" font-family="Instrument Sans, sans-serif">Tren Inferior: <?php echo $lowerPct; ?>%</text>
                    </g>
                </svg>
            </div>

            <p class="rt-muscle-label">Filtrar por grupo muscular</p>
            <div class="rt-muscle-chips" role="group" aria-label="Grupos musculares">
                <?php foreach ($muscleCounts as $mName => $mCnt): ?>
                    <button type="button" class="rt-muscle-chip" data-rt-muscle-filter="<?php echo $e($mName); ?>" aria-pressed="false">
                        <?php echo $e($mName); ?> (<?php echo $mCnt; ?>)
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="rt-bio-reset" data-rt-reset>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Ver todos los grupos musculares
            </button>
        </aside>

        <!-- COLUMNA DERECHA: FLUJO DE ENTRENAMIENTO SEMANAL -->
        <div class="rt-panel" aria-label="Flujo de entrenamiento semanal">
            <div class="rt-panel-head">
                <div>
                    <h3 class="rt-panel-title">Flujo de Entrenamiento Semanal</h3>
                    <p class="rt-panel-sub">Línea interactiva por día, socio, grupo muscular e intensidad de carga</p>
                </div>

                <div class="rt-view-tabs" role="group" aria-label="Cambiar vista de rutinas">
                    <button type="button" class="rt-view-tab is-active" data-rt-view="flow" aria-pressed="true">Vista de Flujo</button>
                    <button type="button" class="rt-view-tab" data-rt-view="matrix" aria-pressed="false">Matriz</button>
                    <button type="button" class="rt-view-tab" data-rt-view="list" aria-pressed="false">Lista</button>
                </div>
            </div>

            <!-- VISTA 1: FLUJO SEMANAL POR DÍA -->
            <div data-rt-panel="flow">
                <?php if (empty($byDay)): ?>
                    <div class="cards-empty">Todavía no hay rutinas registradas.</div>
                <?php else: ?>
                    <div class="rt-flow-scroll">
                        <div class="rt-flow-cols">
                            <?php $colIdx = 0; foreach ($byDay as $dayNum => $col): $colIdx++; ?>
                                <?php
                                $routineNames = array_keys($col['routines']);
                                $routineTitle = implode(' / ', array_slice($routineNames, 0, 2));
                                $exCnt = count($col['items']);
                                ?>
                                <div class="rt-day-col" data-rt-day-col="<?php echo (int) $dayNum; ?>">
                                    <button type="button"
                                            class="rt-day-head<?php echo $colIdx === 1 ? ' is-active' : ''; ?>"
                                            data-rt-day-toggle="<?php echo (int) $dayNum; ?>"
                                            aria-pressed="false">
                                        <span class="rt-day-name"><?php echo $e($col['day_name']); ?></span>
                                        <span class="rt-day-routine" title="<?php echo $e($routineTitle); ?>"><?php echo $e($routineTitle); ?></span>
                                        <span class="rt-day-cnt"><?php echo $exCnt; ?> <?php echo $exCnt === 1 ? 'Ejercicio' : 'Ejercicios'; ?></span>
                                    </button>

                                    <?php foreach ($col['items'] as $idx => $it): ?>
                                        <article class="rt-card<?php echo ($colIdx === 1 && $idx === 0) ? ' is-featured' : ''; ?>"
                                                 data-rt-card
                                                 data-zone="<?php echo $e($it['_zone']); ?>"
                                                 data-muscle="<?php echo $e($it['_muscle']); ?>"
                                                 data-type="<?php echo $e($it['_type']); ?>"
                                                 data-day="<?php echo (int) $dayNum; ?>"
                                                 data-search="<?php echo $e($it['_search']); ?>">
                                            <div class="rt-card-top">
                                                <span class="rt-card-routine" title="<?php echo $e($it['name']); ?>"><?php echo $e($it['name']); ?></span>
                                                <span class="rt-card-id">ID <?php echo str_pad((string) (int) $it['id'], 2, '0', STR_PAD_LEFT); ?></span>
                                            </div>

                                            <div class="rt-card-member">
                                                <span class="rt-member-chip">
                                                    <span class="rt-member-av<?php echo $it['_is_template'] ? ' is-template' : ''; ?>"><?php echo $e($it['_initials']); ?></span>
                                                    <span class="rt-member-name"><?php echo $e($it['_member']); ?></span>
                                                </span>
                                                <span class="rt-lvl is-<?php echo $e($it['level']); ?>"><?php echo $e($it['_level_label']); ?></span>
                                            </div>

                                            <div>
                                                <h4 class="rt-exercise-name"><?php echo $e($it['exercise']); ?></h4>
                                                <span class="rt-exercise-spec"><?php echo (int) $it['sets']; ?> × <?php echo (int) $it['reps']; ?> reps · <?php echo (int) $it['_rest']; ?>s</span>
                                            </div>

                                            <div class="rt-card-foot">
                                                <span class="rt-muscle-tag">
                                                    <span class="rt-muscle-dot is-<?php echo $e($it['_zone']); ?>"></span>
                                                    <?php echo $e($it['_muscle']); ?>
                                                </span>
                                                <span class="rt-intensity <?php echo $e($it['_int_cls']); ?>">
                                                    <span class="rt-bars" aria-hidden="true">
                                                        <?php for ($b = 1; $b <= 4; $b++): ?>
                                                            <span class="<?php echo $b <= $it['_bars_on'] ? 'on' : ''; ?>"></span>
                                                        <?php endfor; ?>
                                                    </span>
                                                    <?php echo (int) $it['_intensity']; ?>%
                                                </span>
                                            </div>

                                            <?php if ($showActions): ?>
                                                <div class="rt-card-actions">
                                                    <?php if ($canEdit): ?>
                                                        <a href="/index.php?controller=routine&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete): ?>
                                                        <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                                                              onsubmit="return confirm('¿Eliminar <?php echo $e($it['exercise']); ?>?')">
                                                            <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="cards-empty" data-rt-flow-empty hidden>Ningún ejercicio coincide con los filtros actuales.</div>
                <?php endif; ?>
            </div>

            <!-- VISTA 2: MATRIZ DE EJERCICIOS -->
            <div data-rt-panel="matrix" hidden>
                <div class="rt-matrix-grid">
                    <?php foreach ($enriched as $it): ?>
                        <article class="rt-card"
                                 data-rt-matrix-card
                                 data-zone="<?php echo $e($it['_zone']); ?>"
                                 data-muscle="<?php echo $e($it['_muscle']); ?>"
                                 data-type="<?php echo $e($it['_type']); ?>"
                                 data-day="<?php echo (int) ($it['day_of_week'] ?? 1); ?>"
                                 data-search="<?php echo $e($it['_search']); ?>">
                            <div class="rt-card-top">
                                <span class="rt-card-routine"><?php echo $e($it['name']); ?></span>
                                <span class="rt-day-name" style="font-size:10px;"><?php echo $e($it['_day_name']); ?></span>
                            </div>

                            <div class="rt-card-member">
                                <span class="rt-member-chip">
                                    <span class="rt-member-av<?php echo $it['_is_template'] ? ' is-template' : ''; ?>"><?php echo $e($it['_initials']); ?></span>
                                    <span class="rt-member-name"><?php echo $e($it['_member']); ?></span>
                                </span>
                                <span class="rt-lvl is-<?php echo $e($it['level']); ?>"><?php echo $e($it['_level_label']); ?></span>
                            </div>

                            <div>
                                <h4 class="rt-exercise-name"><?php echo $e($it['exercise']); ?></h4>
                                <span class="rt-exercise-spec"><?php echo (int) $it['sets']; ?> × <?php echo (int) $it['reps']; ?> reps · <?php echo (int) $it['_rest']; ?>s</span>
                            </div>

                            <div class="rt-card-foot">
                                <span class="rt-muscle-tag">
                                    <span class="rt-muscle-dot is-<?php echo $e($it['_zone']); ?>"></span>
                                    <?php echo $e($it['_muscle']); ?>
                                </span>
                                <span class="rt-intensity <?php echo $e($it['_int_cls']); ?>">
                                    <span class="rt-bars" aria-hidden="true">
                                        <?php for ($b = 1; $b <= 4; $b++): ?>
                                            <span class="<?php echo $b <= $it['_bars_on'] ? 'on' : ''; ?>"></span>
                                        <?php endfor; ?>
                                    </span>
                                    <?php echo (int) $it['_intensity']; ?>%
                                </span>
                            </div>

                            <?php if ($showActions): ?>
                                <div class="rt-card-actions">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=routine&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                                              onsubmit="return confirm('¿Eliminar <?php echo $e($it['exercise']); ?>?')">
                                            <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="cards-empty" data-rt-matrix-empty hidden>Ningún ejercicio coincide con los filtros actuales.</div>
            </div>

            <!-- VISTA 3: LISTA TABULAR COMPACTA -->
            <div data-rt-panel="list" hidden>
                <div class="table-scroll">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rutina</th>
                                <th>Miembro</th>
                                <th>Día</th>
                                <th>Ejercicio</th>
                                <th>Carga</th>
                                <th>Músculo</th>
                                <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enriched as $it): ?>
                                <tr data-rt-row
                                    data-zone="<?php echo $e($it['_zone']); ?>"
                                    data-muscle="<?php echo $e($it['_muscle']); ?>"
                                    data-type="<?php echo $e($it['_type']); ?>"
                                    data-day="<?php echo (int) ($it['day_of_week'] ?? 1); ?>"
                                    data-search="<?php echo $e($it['_search']); ?>">
                                    <td><span class="id-pill"><?php echo (int) $it['id']; ?></span></td>
                                    <td><strong><?php echo $e($it['name']); ?></strong></td>
                                    <td><?php echo $e($it['_member']); ?></td>
                                    <td><span class="day-pill"><?php echo $e($it['_day_name']); ?></span></td>
                                    <td>
                                        <strong><?php echo $e($it['exercise']); ?></strong>
                                        <span style="display:block;font-size:11.5px;color:var(--ink-3);"><?php echo (int) $it['sets']; ?>×<?php echo (int) $it['reps']; ?> · <?php echo (int) $it['_rest']; ?>s</span>
                                    </td>
                                    <td><span class="rt-lvl is-<?php echo $e($it['level']); ?>"><?php echo (int) $it['_intensity']; ?>% · <?php echo $e($it['_level_label']); ?></span></td>
                                    <td>
                                        <span class="rt-muscle-tag">
                                            <span class="rt-muscle-dot is-<?php echo $e($it['_zone']); ?>"></span>
                                            <?php echo $e($it['_muscle']); ?>
                                        </span>
                                    </td>
                                    <?php if ($showActions): ?>
                                        <td class="actions-cell">
                                            <?php if ($canEdit): ?>
                                                <a href="/index.php?controller=routine&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <form method="POST" action="/index.php?controller=routine&action=delete" class="inline-form"
                                                      onsubmit="return confirm('¿Eliminar este ejercicio?')">
                                                    <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="no-results" data-rt-list-empty hidden>
                                <td colspan="<?php echo $showActions ? 8 : 7; ?>" class="text-center">Ningún ejercicio coincide con los filtros actuales.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rt-panel-foot">
                <span data-rt-status-text>Mostrando flujo de <?php echo $total; ?> registros activos</span>
                <span class="rt-smart-pill">⚡ Análisis biomecánico en vivo</span>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
