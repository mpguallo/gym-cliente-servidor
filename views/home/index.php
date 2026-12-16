<?php
/**
 * Vista: Landing Page Pública de FitLife · Full-Bleed Cinematic Glass Flagship
 *
 * Portada cinematográfica de pantalla completa previa al Login, conectada a los
 * datos reales del club (clases, membresías, servicios y entrenadores).
 */

$isLandingBody = true;
require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };

$normalize = function ($str) {
    $s = function_exists('mb_strtolower') ? mb_strtolower((string) $str, 'UTF-8') : strtolower((string) $str);
    return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
};

$classPhoto = function ($name) use ($normalize) {
    $low = $normalize($name);
    if (strpos($low, 'yoga') !== false || strpos($low, 'pilates') !== false) { return '/assets/img/class-yoga.jpg'; }
    if (strpos($low, 'cross') !== false || strpos($low, 'fuerza') !== false) { return '/assets/img/class-strength.jpg'; }
    if (strpos($low, 'spin') !== false || strpos($low, 'hiit') !== false) { return '/assets/img/class-hiit.jpg'; }
    if (strpos($low, 'box') !== false || strpos($low, 'zumba') !== false) { return '/assets/img/class-power.jpg'; }
    return '/assets/img/hero-workout.jpg';
};

$classDayKeys = function ($daysText) use ($normalize) {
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

/* Lista ligera de clases reales para el visor interactivo del dock del Hero */
$heroClassesPayload = [];
foreach ($classes as $cl) {
    $ts = strtotime((string) ($cl['schedule_time'] ?? '08:00:00'));
    $heroClassesPayload[] = [
        'name'       => (string) ($cl['name'] ?? 'Entrenamiento'),
        'instructor' => (string) ($cl['instructor'] ?? 'Staff FitLife'),
        'time'       => $ts ? date('H:i', $ts) : '08:00',
        'days'       => (string) ($cl['schedule_days'] ?? 'Lunes a Sábado'),
    ];
}
if (empty($heroClassesPayload)) {
    $heroClassesPayload[] = ['name' => 'CrossFit & Funcional', 'instructor' => 'Staff FitLife', 'time' => '08:00', 'days' => 'Lunes a Sábado'];
}
$firstHeroClass = $heroClassesPayload[0];

/* Experiencias interactivas (4 zonas) */
$experiences = [
    [
        'id'        => 'strength',
        'icon'      => 'dumbbell',
        'label'     => 'Fuerza & Potencia',
        'kicker'    => 'Zona Olímpica & Funcional',
        'title'     => 'Domina cada levantamiento con precisión técnica.',
        'desc'      => 'Racks profesionales, plataformas olímpicas, mancuernas calibradas y circuitos de alta potencia diseñados para maximizar fuerza real.',
        'img'       => '/assets/img/class-strength.jpg',
        'intensity' => 92,
        'focus'     => 'Hipertrofia · Potencia · CrossFit',
        'features'  => ['Equipamiento profesional calibrado', 'Progresión estructurada por bloques', 'Acompañamiento técnico en sala'],
    ],
    [
        'id'        => 'cardio',
        'icon'      => 'bolt',
        'label'     => 'Cardio & Combate',
        'kicker'    => 'Estudio Metabólico en Vivo',
        'title'     => 'Energía explosiva que transforma tu resistencia.',
        'desc'      => 'Sesiones de Spinning, Boxeo y circuitos de alta intensidad con iluminación atmosférica y música envolvente para superar tus límites.',
        'img'       => '/assets/img/class-hiit.jpg',
        'intensity' => 96,
        'focus'     => 'HIIT · Spinning · Boxeo',
        'features'  => ['Quema calórica por zonas de pulso', 'Sesiones mañana y noche', 'Ambiente inmersivo de alto ritmo'],
    ],
    [
        'id'        => 'mind',
        'icon'      => 'balance',
        'label'     => 'Mente & Balance',
        'kicker'    => 'Estudio Zen & Movilidad',
        'title'     => 'Fuerza consciente, flexibilidad y control corporal.',
        'desc'      => 'Yoga, Pilates y movilidad articular en un espacio sereno que fortalece tu core, perfecciona la postura y acelera tu recuperación.',
        'img'       => '/assets/img/class-yoga.jpg',
        'intensity' => 68,
        'focus'     => 'Yoga · Pilates · Recuperación',
        'features'  => ['Fortalecimiento profundo del core', 'Respiración y alineación postural', 'Equilibrio ideal tras cargas intensas'],
    ],
    [
        'id'        => 'coaching',
        'icon'      => 'spark',
        'label'     => 'Coaching & Nutrición',
        'kicker'    => 'Acompañamiento Personalizado',
        'title'     => 'Un plan integral diseñado a la medida de tu ritmo.',
        'desc'      => 'Entrenamiento 1 a 1, evaluación corporal, planes nutricionales balanceados y servicios especializados para resultados sostenibles.',
        'img'       => '/assets/img/login-bg.jpg',
        'intensity' => 84,
        'focus'     => 'Personal Training · Dieta · Bienestar',
        'features'  => ['Planes nutricionales a tu objetivo', 'Rutinas personalizadas paso a paso', 'Seguimiento continuo con especialistas'],
    ],
];

$coachColors = ['#34d399', '#84e83a', '#38bdf8', '#a78bfa', '#fb7185', '#fbbf24'];
$featuredCoaches = array_slice($instructors, 0, 5);
$featuredServices = array_slice($services, 0, 4);
$dayPills = [
    'all' => 'Todas',
    'lun' => 'Lunes',
    'mar' => 'Martes',
    'mie' => 'Miércoles',
    'jue' => 'Jueves',
    'vie' => 'Viernes',
    'sab' => 'Sábado',
];
?>

<div class="lp-root" data-landing-page data-lp-hero-classes="<?php echo htmlspecialchars(json_encode($heroClassesPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
    <!-- Navbar Flotante Glass Capsule (superpuesta sobre el Hero Cinematográfico) -->
    <header class="lp-nav-wrap">
        <nav class="lp-nav" aria-label="Navegación principal">
            <a href="#lp-top" class="lp-brand" data-lp-scroll>
                <span class="lp-brand-orb" aria-hidden="true">
                    <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                </span>
                <span class="lp-brand-name">FitLife</span>
            </a>

            <div class="lp-links">
                <a href="#lp-experiencia" data-lp-scroll>Experiencia</a>
                <a href="#lp-clases" data-lp-scroll>Disciplinas</a>
                <a href="#lp-coaches" data-lp-scroll>Coaches</a>
                <a href="#lp-planes" data-lp-scroll>Membresías</a>
            </div>

            <a href="/index.php?controller=auth&action=login" class="lp-nav-cta">
                Iniciar Sesión
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </nav>
    </header>

    <!-- 1. HERO FULL-BLEED CINEMATOGRÁFICO (100vh con Video en Vivo + Dock Glass Inferior) -->
    <section class="lp-hero" id="lp-top">
        <video class="lp-hero-bg-video" data-lp-video autoplay muted loop playsinline preload="auto" poster="/assets/img/login-bg.jpg">
            <source src="/assets/media/login-video.mp4" type="video/mp4">
        </video>
        <div class="lp-hero-vignette" aria-hidden="true"></div>

        <div class="lp-hero-container">
            <div class="lp-hero-stage">
                <span class="lp-pill-badge">
                    <span class="lp-pulse-dot" aria-hidden="true"></span>
                    FitLife Performance Club
                </span>

                <h1 class="lp-hero-title">
                    Eleva tu cuerpo.<br>
                    <span>Domina tu nivel.</span>
                </h1>

                <p class="lp-hero-sub">
                    Entrenamiento funcional de alto rendimiento, clases guiadas por especialistas, planes nutricionales y un club inteligente pensado para tu evolución diaria.
                </p>

                <div class="lp-hero-actions">
                    <a href="/index.php?controller=auth&action=login" class="lp-btn-glow">
                        Acceder al Sistema
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a href="#lp-experiencia" class="lp-btn-frosted" data-lp-scroll>
                        Explorar el Club
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M6 13l6 6 6-6"/></svg>
                    </a>
                </div>
            </div>

            <!-- Dock Glass Flotante Inferior dentro del Hero (Interactivo) -->
            <div class="lp-hero-dock">
                <div class="lp-dock-cell">
                    <span class="lp-dock-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <div>
                        <span class="lp-dock-lbl">Horario del Club</span>
                        <strong>06:00 – 22:00 · Lun a Sáb</strong>
                    </div>
                </div>

                <div class="lp-dock-divider" aria-hidden="true"></div>

                <div class="lp-dock-cell lp-dock-live">
                    <span class="lp-dock-ico is-glow" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    </span>
                    <div class="lp-dock-live-copy">
                        <span class="lp-dock-lbl">Sesión en Estudio · <em data-lp-hc-time><?php echo $e($firstHeroClass['time']); ?></em></span>
                        <strong data-lp-hc-name><?php echo $e($firstHeroClass['name']); ?></strong>
                        <small data-lp-hc-meta>Coach <?php echo $e($firstHeroClass['instructor']); ?> · <?php echo $e($firstHeroClass['days']); ?></small>
                    </div>
                    <?php if (count($heroClassesPayload) > 1): ?>
                    <div class="lp-dock-arrows" role="group" aria-label="Cambiar clase destacada">
                        <button type="button" class="lp-dock-btn" data-lp-hc-prev aria-label="Anterior">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </button>
                        <button type="button" class="lp-dock-btn" data-lp-hc-next aria-label="Siguiente">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="lp-dock-divider" aria-hidden="true"></div>

                <a href="#lp-clases" class="lp-dock-cell lp-dock-link" data-lp-scroll>
                    <span class="lp-dock-ico" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/></svg>
                    </span>
                    <div>
                        <span class="lp-dock-lbl">Ecosistema FitLife</span>
                        <strong>Fuerza · Estudio · Nutrición</strong>
                    </div>
                    <span class="lp-dock-go" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg>
                    </span>
                </a>
            </div>
        </div>
    </section>

    <!-- Cuerpo inferior con textura sutil luminosa -->
    <div class="lp-body-canvas">
        <div class="lp-aurora lp-aurora-1" aria-hidden="true"></div>
        <div class="lp-aurora lp-aurora-2" aria-hidden="true"></div>

        <!-- 2. EXPERIENCIA INTERACTIVA (4 Zonas con Iconos SVG) -->
        <section class="lp-section" id="lp-experiencia">
            <div class="lp-sec-header">
                <span class="lp-kicker">Experiencia FitLife</span>
                <h2 class="lp-sec-title">Un espacio pensado para cada meta</h2>
                <p class="lp-sec-sub">Explora nuestras áreas especializadas y descubre cómo combinamos diseño, tecnología y entrenamiento real.</p>
            </div>

            <div class="lp-exp-shell" data-lp-exp-group>
                <div class="lp-exp-tabs" role="tablist" aria-label="Zonas FitLife">
                    <?php foreach ($experiences as $ei => $exp): ?>
                        <button type="button"
                                class="lp-exp-tab<?php echo $ei === 0 ? ' is-active' : ''; ?>"
                                role="tab"
                                aria-selected="<?php echo $ei === 0 ? 'true' : 'false'; ?>"
                                data-lp-exp-tab="<?php echo $e($exp['id']); ?>">
                            <span class="lp-exp-ico" aria-hidden="true">
                                <?php if ($exp['icon'] === 'dumbbell'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/></svg>
                                <?php elseif ($exp['icon'] === 'bolt'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                                <?php elseif ($exp['icon'] === 'balance'): ?>
                                    <svg viewBox="0 0 24 24"><path d="M12 3c2.5 3.5 4 6.5 4 9a4 4 0 1 1-8 0c0-2.5 1.5-5.5 4-9z"/><path d="M5 19c2-1.5 4.5-2 7-2s5 .5 7 2"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 24 24"><path d="M12 2l2.6 6.4L21 11l-6.4 2.6L12 20l-2.6-6.4L3 11l6.4-2.6L12 2z"/></svg>
                                <?php endif; ?>
                            </span>
                            <span><?php echo $e($exp['label']); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="lp-exp-panels">
                    <?php foreach ($experiences as $ei => $exp): ?>
                        <article class="lp-exp-panel<?php echo $ei === 0 ? ' is-active' : ''; ?>"
                                 data-lp-exp-panel="<?php echo $e($exp['id']); ?>"
                                 <?php echo $ei === 0 ? '' : 'hidden'; ?>>
                            <div class="lp-exp-photo" style="background-image: url('<?php echo $e($exp['img']); ?>');">
                                <span class="lp-exp-focus"><?php echo $e($exp['focus']); ?></span>
                            </div>
                            <div class="lp-exp-content">
                                <span class="lp-exp-kicker"><?php echo $e($exp['kicker']); ?></span>
                                <h3><?php echo $e($exp['title']); ?></h3>
                                <p><?php echo $e($exp['desc']); ?></p>

                                <div class="lp-exp-meter">
                                    <div class="lp-exp-meter-top">
                                        <span>Nivel de intensidad</span>
                                        <strong><?php echo (int) $exp['intensity']; ?>%</strong>
                                    </div>
                                    <div class="lp-exp-bar"><span style="width: <?php echo (int) $exp['intensity']; ?>%;"></span></div>
                                </div>

                                <ul class="lp-exp-checks">
                                    <?php foreach ($exp['features'] as $feat): ?>
                                        <li><?php echo $e($feat); ?></li>
                                    <?php endforeach; ?>
                                </ul>

                                <a href="/index.php?controller=auth&action=login" class="lp-btn-glow" style="align-self:flex-start;">
                                    Empezar en FitLife
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- 3. DISCIPLINAS Y CLASES EN VIVO (Galería Fotográfica + Filtro por Día) -->
        <section class="lp-section" id="lp-clases">
            <div class="lp-sec-row">
                <div>
                    <span class="lp-kicker">Estudio en Movimiento</span>
                    <h2 class="lp-sec-title">Nuestras Disciplinas</h2>
                    <p class="lp-sec-sub">Filtra por día de la semana y encuentra la clase perfecta para tu agenda.</p>
                </div>

                <div class="lp-day-filter" role="group" aria-label="Filtrar clases por día" data-lp-day-filter>
                    <?php foreach ($dayPills as $dk => $dlbl): ?>
                        <button type="button"
                                class="lp-day-pill<?php echo $dk === 'all' ? ' is-active' : ''; ?>"
                                data-lp-day="<?php echo $dk; ?>">
                            <?php echo $e($dlbl); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="lp-classes-grid" data-lp-classes-grid>
                <?php foreach ($classes as $cl): ?>
                    <?php
                    $ts = strtotime((string) ($cl['schedule_time'] ?? '08:00:00'));
                    $timeStr = $ts ? date('H:i', $ts) : '08:00';
                    $img = $classPhoto($cl['name'] ?? '');
                    $daysAttr = implode(',', $classDayKeys($cl['schedule_days'] ?? ''));
                    ?>
                    <article class="lp-class-card" data-lp-class-days="<?php echo $e($daysAttr); ?>">
                        <div class="lp-class-bg" style="background-image: url('<?php echo $e($img); ?>');"></div>
                        <div class="lp-class-top">
                            <span class="lp-class-time"><?php echo $e($timeStr); ?></span>
                            <span class="lp-class-days-chip"><?php echo $e($cl['schedule_days']); ?></span>
                        </div>
                        <div class="lp-class-bottom">
                            <h3><?php echo $e($cl['name']); ?></h3>
                            <p class="lp-class-coach">Coach <?php echo $e($cl['instructor']); ?></p>
                            <?php if (!empty($cl['description'])): ?>
                                <p class="lp-class-desc"><?php echo $e($cl['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="lp-classes-empty" data-lp-classes-empty hidden>No hay clases programadas para este día. Prueba seleccionando otro día.</p>
        </section>

        <!-- 4. BENTO DE SERVICIOS PREMIUM -->
        <?php if (!empty($featuredServices)): ?>
        <section class="lp-section lp-section-tight" id="lp-servicios">
            <div class="lp-bento-wrap">
                <div class="lp-bento-hero" style="background-image: url('/assets/img/login-bg.jpg');">
                    <div class="lp-bento-hero-body">
                        <span class="lp-kicker">Más allá del entrenamiento</span>
                        <h3>Servicios diseñados para resultados reales</h3>
                        <p>Integra sesiones personalizadas, nutrición balanceada, evaluación física y recuperación activa en un solo ecosistema.</p>
                    </div>
                </div>

                <div class="lp-bento-cards">
                    <?php foreach ($featuredServices as $sr): ?>
                        <article class="lp-bento-card">
                            <div class="lp-bento-card-top">
                                <h4><?php echo $e($sr['name']); ?></h4>
                                <span class="lp-bento-dur"><?php echo (int) ($sr['duration_minutes'] ?? 45); ?> min</span>
                            </div>
                            <p><?php echo $e($sr['description'] ?: 'Atención especializada con el equipo profesional de FitLife.'); ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- 5. COACHES ESPECIALISTAS (Retratos Glass Elegantes) -->
        <?php if (!empty($featuredCoaches)): ?>
        <section class="lp-section" id="lp-coaches">
            <div class="lp-sec-header">
                <span class="lp-kicker">Talento FitLife</span>
                <h2 class="lp-sec-title">Entrena junto a especialistas</h2>
                <p class="lp-sec-sub">Un equipo cercano, certificado y enfocado en tu técnica, constancia y bienestar.</p>
            </div>

            <div class="lp-coaches-grid">
                <?php foreach ($featuredCoaches as $ci => $co): ?>
                    <?php
                    $col = $coachColors[$ci % count($coachColors)];
                    $bgPhoto = ($ci % 2 === 0) ? '/assets/img/trainer-spotlight.jpg' : '/assets/img/trainer-female.jpg';
                    ?>
                    <article class="lp-coach-card" style="--coach-col: <?php echo $col; ?>; background-image: url('<?php echo $bgPhoto; ?>');">
                        <span class="lp-coach-badge"><?php echo $e($initials($co['name'])); ?></span>
                        <div class="lp-coach-glass">
                            <span><?php echo $e($co['specialization'] ?: 'Entrenamiento Integral'); ?></span>
                            <h3><?php echo $e($co['name']); ?></h3>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- 6. MEMBRESÍAS FITLIFE -->
        <section class="lp-section" id="lp-planes">
            <div class="lp-sec-header">
                <span class="lp-kicker">Membresías</span>
                <h2 class="lp-sec-title">Planes claros para tu ritmo</h2>
                <p class="lp-sec-sub">Elige la modalidad que mejor se adapta a tus objetivos con acceso total al club.</p>
            </div>

            <div class="lp-plans-grid">
                <?php foreach ($membershipTypes as $idx => $mt): ?>
                    <?php
                    $isPop = ($idx === 1);
                    $days = (int) ($mt['duration_days'] ?? 30);
                    $period = $days >= 360 ? 'año' : ($days >= 85 ? 'trimestre' : 'mes');
                    ?>
                    <article class="lp-plan-card<?php echo $isPop ? ' is-popular' : ''; ?>">
                        <div class="lp-plan-top">
                            <h3 class="lp-plan-name"><?php echo $e($mt['name']); ?></h3>
                            <?php if ($isPop): ?>
                                <span class="lp-plan-pill">Recomendado</span>
                            <?php endif; ?>
                        </div>

                        <div class="lp-plan-price">
                            <strong>$<?php echo number_format((float) $mt['price'], 0, ',', '.'); ?></strong>
                            <span>/ <?php echo $period; ?></span>
                        </div>

                        <p class="lp-plan-desc"><?php echo $e($mt['description'] ?: 'Acceso total a zonas de fuerza, cardio y clases grupales.'); ?></p>

                        <ul class="lp-plan-features">
                            <li>Acceso ilimitado durante <?php echo $days; ?> días</li>
                            <li>Todas las clases grupales incluidas</li>
                            <li>Plan de rutinas y guía nutricional</li>
                            <li>Casilleros y control digital de acceso</li>
                        </ul>

                        <a href="/index.php?controller=auth&action=login" class="<?php echo $isPop ? 'lp-btn-glow' : 'lp-btn-frosted'; ?>" style="width:100%;justify-content:center;">
                            Comenzar ahora
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 7. CIERRE ATMOSFÉRICO GLASS -->
        <section class="lp-section lp-closing-sec">
            <div class="lp-closing-card" style="background-image: url('/assets/img/login-bg.jpg');">
                <div class="lp-closing-body">
                    <span class="lp-pill-badge">
                        <span class="lp-pulse-dot" aria-hidden="true"></span>
                        Tu momento es hoy
                    </span>
                    <h2>Empieza tu mejor etapa con FitLife</h2>
                    <p>Ingresa al portal para descubrir una experiencia de entrenamiento, clases y seguimiento pensada a tu medida.</p>
                    <a href="/index.php?controller=auth&action=login" class="lp-btn-glow">
                        Acceder al Sistema
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </div>
        </section>

        <footer class="lp-footer">
            <div class="lp-footer-inner">
                <a href="#lp-top" class="lp-brand" data-lp-scroll>
                    <span class="lp-brand-orb" aria-hidden="true">
                        <img src="/assets/img/logo.svg" alt="" width="20" height="20">
                    </span>
                    <span class="lp-brand-name">FitLife</span>
                </a>

                <div class="lp-footer-links">
                    <a href="#lp-experiencia" data-lp-scroll>Experiencia</a>
                    <a href="#lp-clases" data-lp-scroll>Disciplinas</a>
                    <a href="#lp-coaches" data-lp-scroll>Coaches</a>
                    <a href="#lp-planes" data-lp-scroll>Membresías</a>
                    <a href="/index.php?controller=auth&action=login">Iniciar Sesión</a>
                </div>

                <span class="lp-footer-copy">© <?php echo date('Y'); ?> FitLife Performance Club</span>
            </div>
        </footer>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
