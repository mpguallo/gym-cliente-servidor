<?php
/**
 * Vista: Inicio de sesión · FitLife Hub (Split Glass Frame + Panel Blanco-Menta)
 *
 * CLIENTE: formulario que envía correo y contraseña al SERVIDOR por POST.
 * La contraseña nunca se guarda en el navegador; el SERVIDOR la valida contra su hash.
 */
require_once __DIR__ . '/../layouts/header.php';

$slides = [
    [
        'video' => true,
        'img'   => '/assets/img/hero-workout.jpg',
        'title' => 'El poder de la disciplina diaria.',
        'copy'  => 'Gestión avanzada de membresías, entrenamientos y rendimiento.',
    ],
    [
        'img'   => '/assets/img/class-strength.jpg',
        'title' => 'Fuerza que transforma resultados.',
        'copy'  => 'Control inteligente de rutinas, carga biomecánica y coaches.',
    ],
    [
        'img'   => '/assets/img/class-hiit.jpg',
        'title' => 'Energía en vivo en cada clase.',
        'copy'  => 'Agenda grupal interactiva, salas especializadas y control de cupos.',
    ],
    [
        'img'   => '/assets/img/class-yoga.jpg',
        'title' => 'Equilibrio, salud y bienestar.',
        'copy'  => 'Planes nutricionales, servicios exclusivos y casilleros inteligentes.',
    ],
];
?>

<div class="auth-frame" data-auth-portal data-auth-slides="<?php echo htmlspecialchars(json_encode($slides, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
    <section class="auth-portal-v2" aria-label="Portal de acceso FitLife">
        <!-- Lado Izquierdo: Escenario Editorial Oscuro con Video en Vivo + Carrusel 01/04 -->
        <div class="auth-left" data-auth-stage style="background-image: url('/assets/img/hero-workout.jpg');">
            <video class="auth-left-video" data-auth-video autoplay muted loop playsinline preload="auto" poster="/assets/img/hero-workout.jpg">
                <source src="/assets/media/login-video.mp4" type="video/mp4">
            </video>
            <div class="auth-left-top">
                <div class="auth-hub-chip">
                    <span class="auth-hub-ico" aria-hidden="true">
                        <img src="/assets/img/logo.svg" alt="" width="24" height="24" style="display:block;border-radius:6px;">
                    </span>
                    <div>
                        <strong>FitLife Hub</strong>
                        <span>Operaciones • Staff</span>
                    </div>
                </div>
            </div>

            <div class="auth-left-bottom">
                <h1 class="auth-left-headline" data-auth-slide-title><?php echo htmlspecialchars($slides[0]['title']); ?></h1>
                <p class="auth-left-copy" data-auth-slide-copy><?php echo htmlspecialchars($slides[0]['copy']); ?></p>

                <div class="auth-left-foot">
                    <div class="auth-slide-arrows" role="group" aria-label="Cambiar diapositiva">
                        <button type="button" class="auth-arrow-btn" data-auth-prev aria-label="Anterior">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" class="auth-arrow-btn" data-auth-next aria-label="Siguiente">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                        </button>
                    </div>

                    <div class="auth-slide-meta">
                        <span class="auth-slide-num"><em style="font-style:normal;" data-auth-slide-idx>01</em> <span>/ 04</span></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lado Derecho: Panel Luminoso Blanco-Menta -->
        <div class="auth-right">
            <div class="auth-right-top">
                <a href="/index.php?controller=home&action=index" class="auth-back-home">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    Volver al inicio
                </a>
            </div>
            <div class="auth-right-main">
                <div class="auth-wordmark-center">
                    <a href="/index.php?controller=home&action=index" class="auth-wordmark" style="text-decoration:none;" title="Volver a la portada FitLife">
                        <svg viewBox="0 0 28 28" aria-hidden="true">
                            <g transform="rotate(-45 14 14)">
                                <rect x="3" y="10" width="3.2" height="8" rx="1.4" fill="currentColor" stroke="none"/>
                                <rect x="7.4" y="7.5" width="3.6" height="13" rx="1.6" fill="currentColor" stroke="none"/>
                                <rect x="11" y="12.4" width="6" height="3.2" rx="1" fill="currentColor" stroke="none"/>
                                <rect x="17" y="7.5" width="3.6" height="13" rx="1.6" fill="currentColor" stroke="none"/>
                                <rect x="21.8" y="10" width="3.2" height="8" rx="1.4" fill="currentColor" stroke="none"/>
                            </g>
                        </svg>
                        FitLife
                    </a>
                </div>

                <h2 class="auth-right-title">Acceder al Sistema</h2>
                <p class="auth-right-sub">Bienvenido, ingresa tus credenciales de FitLife</p>

                <?php if ($error !== ''): ?>
                    <div class="auth-light-error" role="alert">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/></svg>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/index.php?controller=auth&action=login" class="auth-form" autocomplete="on">
                    <div class="auth-light-box">
                        <span class="auth-lb-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="8.5" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/></svg>
                        </span>
                        <div class="auth-lb-col">
                            <label for="email">Usuario o Correo Electrónico</label>
                            <input type="email" id="email" name="email" required maxlength="100" autofocus
                                   autocomplete="username" placeholder="admin@gimnasio.com"
                                   value="<?php echo htmlspecialchars($email); ?>">
                        </div>
                    </div>

                    <div class="auth-light-box">
                        <span class="auth-lb-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        </span>
                        <div class="auth-lb-col">
                            <label for="password">Contraseña</label>
                            <input type="password" id="password" name="password" required maxlength="200"
                                   autocomplete="current-password" placeholder="••••••••••••">
                        </div>
                        <button type="button" class="auth-light-eye" data-toggle-pass aria-label="Mostrar u ocultar contraseña" title="Mostrar contraseña">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>

                    <div class="auth-meta-row">
                        <label class="auth-remember">
                            <input type="checkbox" checked>
                            <span>Recordar sesión</span>
                        </label>
                        <span class="auth-forgot">¿Olvidaste tu contraseña?</span>
                    </div>

                    <button type="submit" class="auth-submit-v2">
                        Iniciar Sesión
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </form>
            </div>

            <p class="auth-right-foot">¿Nuevo en el equipo? <strong>Solicitar acceso al administrador</strong></p>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
