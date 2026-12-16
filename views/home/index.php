<?php
/**
 * Vista: Landing Page Pública de FitLife (Editorial Athletic Powerhouse)
 *
 * Alimentada al 100% con datos reales desde PostgreSQL (clases, horarios,
 * membresías, servicios activos, entrenadores y socios activos) vía Nodo 2.
 */

$isLandingBody = true;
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
    return $out !== '' ? $out : 'FL';
};

$normalize = function ($str) {
    $s = function_exists('mb_strtolower') ? mb_strtolower((string) $str, 'UTF-8') : strtolower((string) $str);
    return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
};

/* Construir matriz semanal real (Lunes a Sábado × Horarios de PostgreSQL) */
$weekDays = [
    'lun' => 'Lunes',
    'mar' => 'Martes',
    'mie' => 'Miércoles',
    'jue' => 'Jueves',
    'vie' => 'Viernes',
    'sab' => 'Sábado',
];

$parseDays = function ($daysText) use ($normalize) {
    $n = $normalize($daysText);
    if (strpos($n, 'todos') !== false || strpos($n, 'diario') !== false || strpos($n, 'lunes a sabado') !== false) {
        return ['lun', 'mar', 'mie', 'jue', 'vie', 'sab'];
    }
    if (strpos($n, 'lunes a viernes') !== false) {
        return ['lun', 'mar', 'mie', 'jue', 'vie'];
    }
    $found = [];
    if (strpos($n, 'lun') !== false) { $found[] = 'lun'; }
    if (strpos($n, 'mar') !== false) { $found[] = 'mar'; }
    if (strpos($n, 'mie') !== false) { $found[] = 'mie'; }
    if (strpos($n, 'jue') !== false) { $found[] = 'jue'; }
    if (strpos($n, 'vie') !== false) { $found[] = 'vie'; }
    if (strpos($n, 'sab') !== false) { $found[] = 'sab'; }
    return !empty($found) ? $found : ['lun', 'mie', 'vie'];
};

$timeSlots = [];
$scheduleGrid = [];
$coachClassCounts = [];

foreach ($classes as $cl) {
    $ts = strtotime((string) ($cl['schedule_time'] ?? '08:00:00'));
    $slot = $ts ? date('H:i', $ts) : '08:00';
    $timeSlots[$slot] = $slot;
    foreach ($parseDays($cl['schedule_days'] ?? '') as $dKey) {
        if (!isset($scheduleGrid[$slot][$dKey])) {
            $scheduleGrid[$slot][$dKey] = [];
        }
        $scheduleGrid[$slot][$dKey][] = $cl;
    }
    $cKey = $normalize($cl['instructor'] ?? '');
    if ($cKey !== '') {
        $coachClassCounts[$cKey] = ($coachClassCounts[$cKey] ?? 0) + 1;
    }
}
ksort($timeSlots);

/* Agrupar disciplinas reales para las 3 tarjetas editoriales de Programas */
$strengthList = [];
$cardioList = [];
$mindList = [];
foreach ($classes as $cl) {
    $cn = $normalize($cl['name'] ?? '');
    if (strpos($cn, 'cross') !== false || strpos($cn, 'fuerza') !== false || strpos($cn, 'funcional') !== false || strpos($cn, 'pesas') !== false) {
        $strengthList[] = $cl['name'];
    } elseif (strpos($cn, 'yoga') !== false || strpos($cn, 'pilates') !== false || strpos($cn, 'stretch') !== false) {
        $mindList[] = $cl['name'];
    } else {
        $cardioList[] = $cl['name'];
    }
}

$programs = [
    [
        'num'   => '01',
        'title' => 'FUERZA & CROSSFIT',
        'desc'  => !empty($strengthList)
            ? 'Sesiones de ' . implode(', ', array_slice($strengthList, 0, 3)) . '. Construye músculo, potencia y control técnico.'
            : 'Racks olímpicos, entrenamiento de alta intensidad y sobrecarga progresiva con resultados reales.',
        'img'   => '/assets/img/class-strength.jpg',
        'tag'   => count($strengthList) > 0 ? count($strengthList) . ' clases activas' : 'Zona Fuerza Pro',
        'icon'  => 'dumbbell',
    ],
    [
        'num'   => '02',
        'title' => 'ACONDICIONAMIENTO',
        'desc'  => !empty($cardioList)
            ? 'Alta energía en ' . implode(', ', array_slice($cardioList, 0, 3)) . '. Eleva tu resistencia y quema calorías.'
            : 'Intervalos metabólicos, combate, ciclismo indoor y circuitos explosivos guiados en vivo.',
        'img'   => '/assets/img/class-hiit.jpg',
        'tag'   => count($cardioList) > 0 ? count($cardioList) . ' disciplinas' : 'Cardio & HIIT',
        'icon'  => 'pulse',
    ],
    [
        'num'   => '03',
        'title' => 'COACHING & SALUD',
        'desc'  => (!empty($mindList) ? implode(', ', array_slice($mindList, 0, 2)) . ' + ' : '') . count($services) . ' servicios especializados entre entrenamiento 1 a 1, nutrición y recuperación.',
        'img'   => '/assets/img/class-yoga.jpg',
        'tag'   => count($services) . ' servicios Pro',
        'icon'  => 'user',
    ],
];

/* Marquee con disciplinas reales + pilares FitLife */
$marqueeItems = [];
foreach ($classes as $cl) {
    $marqueeItems[] = function_exists('mb_strtoupper') ? mb_strtoupper((string) $cl['name'], 'UTF-8') : strtoupper((string) $cl['name']);
}
$marqueeDefaults = ['FUERZA', 'ACONDICIONAMIENTO', 'NUTRICIÓN', 'ENTRENAMIENTO PERSONAL', 'ALTO RENDIMIENTO'];
$marqueeItems = array_values(array_unique(array_merge($marqueeItems, $marqueeDefaults)));

$coachColors = ['#84e83a', '#34d399', '#38bdf8', '#a855f7', '#fb7185', '#f59e0b'];
$featuredCoaches = array_slice($instructors, 0, 6);
$featuredServices = array_slice($services, 0, 6);
$avatarMembers = array_slice($allMembers ?? [], 0, 4);
$totalMembersNum = isset($membersCount) ? (int) $membersCount : 0;
$activeMembersNum = isset($activeMembersCount) ? (int) $activeMembersCount : $totalMembersNum;
?>

<div class="lp-root" data-landing-page>
    <!-- Navbar Editorial Minimalista -->
    <nav class="lp-nav" aria-label="Navegación principal">
        <div class="lp-nav-inner">
            <a href="#lp-top" class="lp-brand" data-lp-scroll>
                <span class="lp-brand-mark" aria-hidden="true">
                    <img src="/assets/img/logo.svg" alt="" width="30" height="30">
                </span>
                <span class="lp-brand-stack">
                    <strong>FITLIFE</strong>
                    <small>PERFORMANCE CLUB</small>
                </span>
            </a>

            <div class="lp-links">
                <a href="#lp-top" class="is-active" data-lp-scroll>Inicio</a>
                <a href="#lp-programas" data-lp-scroll>Programas</a>
                <a href="#lp-horarios" data-lp-scroll>Horarios</a>
                <a href="#lp-coaches" data-lp-scroll>Coaches</a>
                <a href="#lp-planes" data-lp-scroll>Planes</a>
            </div>

            <a href="/index.php?controller=auth&action=login" class="lp-nav-cta">
                ACCEDER AL SISTEMA
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
            </a>
        </div>
    </nav>

    <!-- 1. HERO EDITORIAL (Estilo IRON DISTRICT + Video Real FitLife) -->
    <section class="lp-hero" id="lp-top">
        <video class="lp-hero-video" data-lp-video autoplay muted loop playsinline preload="auto" poster="/assets/img/hero-workout.jpg">
            <source src="/assets/media/login-video.mp4" type="video/mp4">
        </video>

        <div class="lp-hero-inner">
            <div class="lp-hero-main">
                <span class="lp-hero-tag"><i aria-hidden="true"></i> FITLIFE CLUB · ESTUDIO DE ALTO RENDIMIENTO</span>

                <h1 class="lp-hero-display">
                    ENTRENA<br>
                    SIN LÍMITES<span class="lp-dot">.</span>
                </h1>

                <!-- Trazo pincelada neón estilo editorial -->
                <svg class="lp-hero-slash" viewBox="0 0 380 22" fill="none" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M4 15C88 6 226 4 374 11" stroke="#84e83a" stroke-width="5.5" stroke-linecap="round"/>
                    <path d="M18 19C120 12 248 11 352 16" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" opacity="0.7"/>
                </svg>

                <p class="lp-hero-motto">
                    <strong>DISCIPLINA HOY.</strong>
                    <span>DOMINA MAÑANA.</span>
                </p>

                <p class="lp-hero-sub">
                    Entrenamiento de fuerza, clases grupales en vivo, planes nutricionales y gestión digital integral en un solo club.
                </p>

                <div class="lp-hero-actions">
                    <a href="/index.php?controller=auth&action=login" class="lp-btn-sharp">
                        ACCEDER AL SISTEMA
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
                    </a>

                    <a href="#lp-horarios" class="lp-btn-play" data-lp-scroll>
                        <span class="lp-play-ring" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><polygon points="6,4 20,12 6,20"/></svg>
                        </span>
                        <span>EXPLORAR HORARIOS</span>
                    </a>
                </div>
            </div>

            <!-- Rail Vertical Derecho de Telemetría Real (PostgreSQL) -->
            <aside class="lp-hero-rail" aria-label="Indicadores en vivo del gimnasio">
                <div class="lp-rail-item">
                    <span class="lp-rail-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/></svg>
                    </span>
                    <strong class="lp-rail-num"><?php echo $totalMembersNum; ?>+</strong>
                    <span class="lp-rail-lbl">MIEMBROS</span>
                </div>

                <div class="lp-rail-item">
                    <span class="lp-rail-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2c2.5 3.2 5 6.1 5 10a5 5 0 1 1-10 0c0-2.1 1-4.1 2.2-5.7.3 1.7 1.3 2.5 2.1 2.7C11 6.5 11.4 4.1 12 2z"/></svg>
                    </span>
                    <strong class="lp-rail-num"><?php echo count($instructors); ?>+</strong>
                    <span class="lp-rail-lbl">COACHES PRO</span>
                </div>

                <div class="lp-rail-item">
                    <span class="lp-rail-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    </span>
                    <strong class="lp-rail-num"><?php echo count($classes); ?></strong>
                    <span class="lp-rail-lbl">CLASES EN VIVO</span>
                </div>

                <div class="lp-rail-item">
                    <span class="lp-rail-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2l7 4v6c0 5-3.5 8.5-7 10-3.5-1.5-7-5-7-10V6l7-4z"/></svg>
                    </span>
                    <strong class="lp-rail-num">100%</strong>
                    <span class="lp-rail-lbl">DEDICACIÓN</span>
                </div>
            </aside>
        </div>
    </section>

    <!-- 2. CINTA DIAGONAL ANIMADA (MARQUEE ATHLETIC TICKER) -->
    <div class="lp-marquee-band" aria-hidden="true">
        <div class="lp-marquee-track">
            <?php for ($rep = 0; $rep < 3; $rep++): ?>
                <?php foreach ($marqueeItems as $mItem): ?>
                    <span><?php echo $e($mItem); ?></span>
                    <i class="lp-star">✦</i>
                <?php endforeach; ?>
            <?php endfor; ?>
        </div>
    </div>

    <!-- 3. PROGRAMAS DE ENTRENAMIENTO (Estilo Split "STRONGER EVERYDAY." + 3 Cards Numeradas) -->
    <section class="lp-section lp-programs-sec" id="lp-programas">
        <div class="lp-programs-layout">
            <div class="lp-prog-intro">
                <span class="lp-sec-kicker">/// ENTRENAMIENTO</span>
                <h2 class="lp-display-h2">MÁS FUERTE<br>CADA DÍA<span class="lp-dot">.</span></h2>
                <p class="lp-sec-sub">
                    Equipamiento de nivel competitivo, coaches certificados y una comunidad diseñada para superar cada marca personal.
                </p>
                <a href="#lp-horarios" class="lp-btn-outline" data-lp-scroll>
                    VER HORARIOS
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
                </a>
            </div>

            <div class="lp-prog-cards">
                <?php foreach ($programs as $prog): ?>
                    <article class="lp-prog-card">
                        <div class="lp-prog-bg" style="background-image: url('<?php echo $e($prog['img']); ?>');"></div>
                        <div class="lp-prog-top">
                            <span class="lp-prog-badge-ico" aria-hidden="true">
                                <?php if ($prog['icon'] === 'dumbbell'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/></svg>
                                <?php elseif ($prog['icon'] === 'pulse'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M3 12h4l3-7 4 14 3-7h4"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                                <?php endif; ?>
                            </span>
                            <span class="lp-prog-ghost"><?php echo $e($prog['num']); ?></span>
                        </div>
                        <div class="lp-prog-body">
                            <span class="lp-prog-pill"><?php echo $e($prog['tag']); ?></span>
                            <h3><?php echo $e($prog['title']); ?></h3>
                            <p><?php echo $e($prog['desc']); ?></p>
                            <a href="/index.php?controller=auth&action=login" class="lp-prog-arrow" aria-label="Explorar <?php echo $e($prog['title']); ?>">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 4. MATRIZ SEMANAL DE HORARIOS (100% Real desde PostgreSQL classes) -->
    <section class="lp-section lp-schedule-sec" id="lp-horarios">
        <div class="lp-sec-head-center">
            <span class="lp-sec-kicker">/// ESTUDIO EN VIVO</span>
            <h2 class="lp-display-h2">HORARIO DE CLASES<span class="lp-dot">.</span></h2>
            <p class="lp-sec-sub">Programación oficial sincronizada en tiempo real con el panel FitLife (<?php echo count($classes); ?> clases activas).</p>
        </div>

        <div class="lp-timetable-wrap">
            <table class="lp-timetable">
                <thead>
                    <tr>
                        <th class="lp-tt-corner">HORA</th>
                        <?php foreach ($weekDays as $dayName): ?>
                            <th><?php echo $e($dayName); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $rowIdx = 0; foreach ($timeSlots as $slot): $rowIdx++; ?>
                        <tr>
                            <td class="lp-tt-time"><?php echo $e($slot); ?></td>
                            <?php $colIdx = 0; foreach ($weekDays as $dKey => $dayName): $colIdx++; ?>
                                <?php
                                $cellClasses = $scheduleGrid[$slot][$dKey] ?? [];
                                $isChecker = (($rowIdx + $colIdx) % 2 === 0);
                                ?>
                                <td class="lp-tt-cell<?php echo !empty($cellClasses) ? ' has-class' : ($isChecker ? ' is-alt' : ''); ?>">
                                    <?php if (!empty($cellClasses)): ?>
                                        <?php foreach ($cellClasses as $cc): ?>
                                            <div class="lp-tt-item">
                                                <strong><?php echo $e($cc['name']); ?></strong>
                                                <span><?php echo $e($cc['instructor']); ?></span>
                                                <small><?php echo (int) ($cc['capacity'] ?? 15); ?> cupos</small>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="lp-tt-empty">—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- 5. POR QUÉ ELEGIR FITLIFE (Bento 2×2 Alto Contraste + Fotografía Estudio) -->
    <section class="lp-section lp-why-sec" id="lp-nosotros">
        <div class="lp-sec-head-center">
            <span class="lp-sec-kicker">/// EXPERIENCIA FITLIFE</span>
            <h2 class="lp-display-h2">¿POR QUÉ ELEGIRNOS<span class="lp-dot">?</span></h2>
        </div>

        <div class="lp-why-grid">
            <div class="lp-why-photo" style="background-image: url('/assets/img/login-bg.jpg');">
                <div class="lp-why-photo-badge">
                    <span>FITLIFE PERFORMANCE</span>
                    <strong>Zonas de Fuerza, Turf &amp; Estudio</strong>
                </div>
            </div>

            <div class="lp-why-tiles">
                <article class="lp-why-tile is-accent">
                    <span class="lp-why-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/></svg>
                    </span>
                    <h3>EQUIPAMIENTO PRO</h3>
                    <p>Racks olímpicos, zona funcional con turf de velocidad, mancuernas calibradas y cardio conectado de última generación.</p>
                </article>

                <article class="lp-why-tile is-dark">
                    <span class="lp-why-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                    </span>
                    <h3><?php echo count($instructors); ?> COACHES EXPERTOS</h3>
                    <p>Especialistas en CrossFit, boxeo, yoga, pilates y entrenamiento de fuerza guiando tu técnica y evolución real.</p>
                </article>

                <article class="lp-why-tile is-dark">
                    <span class="lp-why-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 2l3 7h7l-5.5 4.2 2 6.8L12 16l-6.5 4 2-6.8L2 9h7l3-7z"/></svg>
                    </span>
                    <h3><?php echo count($services); ?> SERVICIOS EXCLUSIVOS</h3>
                    <p>Complementa tu rutina con evaluación corporal, coaching nutricional, recuperación muscular y asesoría 1 a 1.</p>
                </article>

                <article class="lp-why-tile is-accent">
                    <span class="lp-why-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6"/></svg>
                    </span>
                    <h3>CONTROL DIGITAL 24/7</h3>
                    <p>Accesos instantáneos, casilleros inteligentes, seguimiento de rutinas, planes de dieta y facturación transparente.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- 6. EQUIPO DE COACHES (Datos reales de instructors) -->
    <?php if (!empty($featuredCoaches)): ?>
    <section class="lp-section lp-coaches-sec" id="lp-coaches">
        <div class="lp-sec-head">
            <div>
                <span class="lp-sec-kicker">/// NUESTRO EQUIPO</span>
                <h2 class="lp-display-h2">COACHES EXPERTOS<span class="lp-dot">.</span></h2>
            </div>
            <p class="lp-sec-sub" style="max-width: 380px;">Entrenadores certificados activos en pista listos para potenciar cada sesión.</p>
        </div>

        <div class="lp-coaches-grid">
            <?php foreach ($featuredCoaches as $ci => $co): ?>
                <?php
                $col = $coachColors[$ci % count($coachColors)];
                $cCount = $coachClassCounts[$normalize($co['name'] ?? '')] ?? 0;
                $bgPhoto = ($ci % 2 === 0) ? '/assets/img/trainer-spotlight.jpg' : '/assets/img/trainer-female.jpg';
                ?>
                <article class="lp-coach-card" style="--coach-col: <?php echo $col; ?>;">
                    <div class="lp-coach-visual" style="background-image: url('<?php echo $bgPhoto; ?>');">
                        <span class="lp-coach-hex"><?php echo $e($initials($co['name'])); ?></span>
                        <?php if ($cCount > 0): ?>
                            <span class="lp-coach-classes"><?php echo $cCount; ?> <?php echo $cCount === 1 ? 'clase' : 'clases'; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="lp-coach-meta">
                        <span class="lp-coach-spec"><?php echo $e($co['specialization'] ?: 'Entrenamiento Integral'); ?></span>
                        <h3><?php echo $e($co['name']); ?></h3>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 7. PLANES DE MEMBRESÍA (Datos reales de membership_types) -->
    <section class="lp-section lp-plans-sec" id="lp-planes">
        <div class="lp-sec-head-center">
            <span class="lp-sec-kicker">/// MEMBRESÍAS FITLIFE</span>
            <h2 class="lp-display-h2">ELIGE TU PLAN<span class="lp-dot">.</span></h2>
            <p class="lp-sec-sub">Tarifas reales sin letras pequeñas. Acceso total a zonas de entrenamiento, clases y ecosistema digital.</p>
        </div>

        <div class="lp-plans-grid">
            <?php foreach ($membershipTypes as $idx => $mt): ?>
                <?php
                $isPop = ($idx === 1);
                $days = (int) ($mt['duration_days'] ?? 30);
                $period = $days >= 360 ? 'AÑO' : ($days >= 85 ? 'TRIMESTRE' : 'MES');
                ?>
                <article class="lp-plan-card<?php echo $isPop ? ' is-popular' : ''; ?>">
                    <div class="lp-plan-head">
                        <span class="lp-plan-code">PLAN 0<?php echo $idx + 1; ?></span>
                        <?php if ($isPop): ?>
                            <span class="lp-plan-badge">MÁS POPULAR</span>
                        <?php endif; ?>
                    </div>

                    <h3 class="lp-plan-name"><?php echo $e($mt['name']); ?></h3>

                    <div class="lp-plan-price">
                        <small>$</small><?php echo number_format((float) $mt['price'], 0, ',', '.'); ?>
                        <span>/ <?php echo $period; ?></span>
                    </div>

                    <p class="lp-plan-desc"><?php echo $e($mt['description'] ?: 'Acceso completo a zonas de fuerza, cardio y clases grupales.'); ?></p>

                    <ul class="lp-plan-list">
                        <li>Acceso ilimitado durante <?php echo $days; ?> días</li>
                        <li>Todas las clases grupales (<?php echo count($classes); ?> activas)</li>
                        <li>Plan de rutinas y nutrición semanal</li>
                        <li>Control digital de accesos y casilleros</li>
                    </ul>

                    <a href="/index.php?controller=auth&action=login" class="<?php echo $isPop ? 'lp-btn-sharp' : 'lp-btn-outline'; ?>" style="width:100%;justify-content:center;">
                        EMPEZAR AHORA
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 8. BANNER MOTIVACIONAL FINAL FULL-BLEED (Estilo "YOUR STRONGEST VERSION STARTS HERE.") -->
    <section class="lp-closing" style="background-image: url('/assets/img/login-bg.jpg');">
        <div class="lp-closing-inner">
            <div class="lp-closing-copy">
                <h2 class="lp-closing-title">
                    TU VERSIÓN<br>
                    <span>MÁS FUERTE</span><br>
                    EMPIEZA AQUÍ<span class="lp-dot">.</span>
                </h2>
                <p class="lp-closing-script">SÉ TU PROPIO ESTÁNDAR</p>

                <div class="lp-closing-bar">
                    <a href="/index.php?controller=auth&action=login" class="lp-btn-sharp">
                        INICIAR SESIÓN
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>
                    </a>

                    <div class="lp-closing-social">
                        <div class="lp-avatar-stack" aria-hidden="true">
                            <?php if (!empty($avatarMembers)): ?>
                                <?php foreach ($avatarMembers as $ai => $am): ?>
                                    <span style="--av-col: <?php echo $coachColors[$ai % count($coachColors)]; ?>;"><?php echo $e($initials($am['name'] ?? 'FL')); ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="--av-col:#84e83a;">FL</span>
                                <span style="--av-col:#34d399;">JM</span>
                                <span style="--av-col:#38bdf8;">CR</span>
                            <?php endif; ?>
                        </div>
                        <div class="lp-social-copy">
                            <strong>ÚNETE A <?php echo $activeMembersNum; ?>+ SOCIOS ACTIVOS</strong>
                            <span>Gestiona el club desde el panel FitLife</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lp-closing-watermark" aria-hidden="true">
                BE YOUR<br>OWN<br><span>STANDARD</span>
            </div>
        </div>
    </section>

    <footer class="lp-footer">
        <div class="lp-footer-inner">
            <div class="lp-footer-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                <strong>FITLIFE CLUB</strong>
            </div>
            <span>Sistema de Gestión de Gimnasio · Arquitectura Cliente–Servidor (Nodo 1 Cliente ⇄ Nodo 2 Servidor + PostgreSQL)</span>
        </div>
    </footer>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
