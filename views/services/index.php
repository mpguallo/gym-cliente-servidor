<?php
/**
 * Vista: Gestión de Servicios · FitLife Experience Map
 *
 * Catálogo visual interactivo de servicios organizados en 4 carriles por objetivo
 * + Vista Compacta tabular. Conectado al 100% con PostgreSQL (services) y Auth::can.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('service', 'create');
$canEdit = Auth::can('service', 'edit');
$canDelete = Auth::can('service', 'delete');
$showActions = $canEdit || $canDelete;

$lanesMeta = [
    'mind' => [
        'title' => 'Mente & Balance',
        'short' => 'Mente & Balance',
        'icon'  => '<circle cx="12" cy="5" r="2.2"/><path d="M5 17c2-2.2 4.5-3.2 7-3.2s5 1 7 3.2"/><path d="M8.5 11.5L12 9l3.5 2.5"/><path d="M9 19h6"/>',
    ],
    'strength' => [
        'title' => 'Fuerza & Rendimiento',
        'short' => 'Fuerza & Rendimiento',
        'icon'  => '<path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/>',
    ],
    'nutrition' => [
        'title' => 'Salud & Nutrición',
        'short' => 'Nutrición',
        'icon'  => '<path d="M4 11h16a8 8 0 0 1-16 0Z"/><path d="M12 11c0-3 2-5.5 5-6-0.5 3-2 5-5 6Z"/><path d="M12 11c0-2.5-1.6-4.4-4-5 .4 2.4 1.6 4.2 4 5Z"/>',
    ],
    'recovery' => [
        'title' => 'Recuperación & Salud',
        'short' => 'Recuperación',
        'icon'  => '<path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/>',
    ],
];

// Clasificador inteligente de servicio -> carril de objetivo + icono SVG específico
$classifyService = function ($name, $desc) {
    $low = function_exists('mb_strtolower')
        ? mb_strtolower($name . ' ' . $desc, 'UTF-8')
        : strtolower($name . ' ' . $desc);

    if (strpos($low, 'yoga') !== false || strpos($low, 'pilates') !== false || strpos($low, 'medit') !== false || strpos($low, 'mente') !== false) {
        return [
            'lane' => 'mind',
            'svg'  => '<circle cx="12" cy="5.5" r="2.2"/><path d="M12 8.5v5"/><path d="M7.5 11.5L12 9.5l4.5 2"/><path d="M5.5 18c2-1.8 4.2-2.6 6.5-2.6s4.5.8 6.5 2.6"/><path d="M8.5 18.5h7"/>',
        ];
    }
    if (strpos($low, 'medici') !== false || strpos($low, 'bioimpedancia') !== false || strpos($low, 'corporal') !== false || strpos($low, 'antropo') !== false) {
        return [
            'lane' => 'nutrition',
            'svg'  => '<rect x="4" y="3.5" width="16" height="17" rx="3"/><path d="M8 9a4 4 0 0 1 8 0"/><path d="M12 9l1.8-2.2"/><path d="M9 15.5h6"/>',
        ];
    }
    if (strpos($low, 'nutri') !== false || strpos($low, 'aliment') !== false || strpos($low, 'dieta') !== false) {
        return [
            'lane' => 'nutrition',
            'svg'  => '<path d="M4 12h16a8 8 0 0 1-16 0Z"/><path d="M12 12c0-3 2-5.5 5-6-.5 3-2 5-5 6Z"/><path d="M12 12c0-2.5-1.6-4.4-4-5 .4 2.4 1.6 4.2 4 5Z"/>',
        ];
    }
    if (strpos($low, 'online') !== false || strpos($low, 'video') !== false || strpos($low, 'digital') !== false) {
        return [
            'lane' => 'strength',
            'svg'  => '<rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10 18.5h4"/><path d="M9 11l2-2 2 2 2.5-3"/>',
        ];
    }
    if (strpos($low, 'entrenador') !== false || strpos($low, 'personal') !== false || strpos($low, 'fuerza') !== false || strpos($low, 'entrenamiento') !== false) {
        return [
            'lane' => 'strength',
            'svg'  => '<path d="M6.5 6.5v11M17.5 6.5v11M3.5 9v6M20.5 9v6M6.5 12h11"/>',
        ];
    }
    if (strpos($low, 'sauna') !== false || strpos($low, 'vapor') !== false || strpos($low, 'calor') !== false) {
        return [
            'lane' => 'recovery',
            'svg'  => '<path d="M8 14c0-1.5 1-2.2 1-3.5S8 8.5 8 7"/><path d="M12 14c0-1.5 1-2.2 1-3.5S12 8.5 12 7"/><path d="M16 14c0-1.5 1-2.2 1-3.5S16 8.5 16 7"/><path d="M4 18h16"/><path d="M6 18v2M18 18v2"/>',
        ];
    }
    if (strpos($low, 'masaje') !== false || strpos($low, 'relaj') !== false || strpos($low, 'spa') !== false) {
        return [
            'lane' => 'recovery',
            'svg'  => '<circle cx="17.5" cy="9.5" r="2"/><path d="M4 15.5h15"/><path d="M6 15.5l2.5-3.5h5.5l2 3.5"/><path d="M5 18.5h14"/>',
        ];
    }
    // Fisioterapia / recuperación por defecto
    return [
        'lane' => 'recovery',
        'svg'  => '<rect x="3.5" y="5.5" width="17" height="14" rx="2.5"/><path d="M9 5.5V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1.5"/><path d="M12 9.5v6M9 12.5h6"/>',
    ];
};

$lanes = [];
foreach ($lanesMeta as $lk => $lm) {
    $lanes[$lk] = ['key' => $lk, 'meta' => $lm, 'items' => []];
}

$total = count($rows);
$enriched = [];
foreach ($rows as $r) {
    $name = (string) ($r['name'] ?? '');
    $desc = trim((string) ($r['description'] ?? '')) ?: 'Servicio especializado disponible en FitLife.';
    $price = (float) ($r['price'] ?? 0);
    $dur = (int) ($r['duration_minutes'] ?? 0);
    $status = (string) ($r['status'] ?? 'active');
    $cls = $classifyService($name, $desc);
    $lk = $cls['lane'];

    // Etiqueta contextual derivada de datos reales
    $tagText = '';
    $tagCls = '';
    if ($status !== 'active') {
        $tagText = 'En pausa';
        $tagCls = 'is-mute';
    } elseif ($price >= 35 && $dur >= 45) {
        $tagText = '⚡ Alta Demanda';
        $tagCls = 'is-hot';
    } elseif ($dur >= 60) {
        $tagText = '🔥 Más Reservado';
        $tagCls = 'is-top';
    }

    $item = $r;
    $item['_lane'] = $lk;
    $item['_lane_label'] = $lanesMeta[$lk]['title'];
    $item['_svg'] = $cls['svg'];
    $item['_desc'] = $desc;
    $item['_tag_text'] = $tagText;
    $item['_tag_cls'] = $tagCls;
    $item['_search'] = strtolower($name . ' ' . $desc . ' ' . $lanesMeta[$lk]['title'] . ' ' . ($status === 'active' ? 'activo' : 'inactivo'));

    $lanes[$lk]['items'][] = $item;
    $enriched[] = $item;
}
?>

<div class="srv-hub" data-srv-root>
    <!-- Encabezado Hero Experience Map -->
    <header class="module-hero">
        <div class="module-hero-left">
            <span class="module-hero-icon" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-services"/></svg>
            </span>
            <div>
                <h2 class="module-hero-title">
                    Gestión de <span>Servicios</span>
                </h2>
                <p class="module-hero-sub">Catálogo interactivo de servicios organizados por objetivos de socios</p>
            </div>
        </div>

        <div class="module-hero-right">
            <label class="search-box">
                <input type="search" class="search-input" placeholder="Buscar servicio, categoría o especialidad..." data-srv-search aria-label="Filtrar servicios">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
            </label>

            <button type="button" class="srv-status-filter" data-srv-status-cycle aria-pressed="false" title="Alternar filtro de estado">
                Estado: Todos
            </button>
        </div>
        <span class="module-hero-line" aria-hidden="true"></span>
    </header>

    <!-- Barra de Filtros por Objetivo + Switcher de Vista + CTA -->
    <div class="srv-toolbar">
        <div class="srv-cat-strip" role="group" aria-label="Filtrar por objetivo">
            <button type="button" class="srv-cat-btn is-active" data-srv-lane-filter="all" aria-pressed="true">
                <span class="srv-cat-dot is-all" aria-hidden="true"></span>
                Todos los Servicios
            </button>
            <?php foreach ($lanes as $lk => $lane): ?>
                <button type="button" class="srv-cat-btn" data-srv-lane-filter="<?php echo $e($lk); ?>" aria-pressed="false">
                    <span class="srv-cat-dot is-<?php echo $e($lk); ?>" aria-hidden="true"></span>
                    <?php echo $e($lane['meta']['short']); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="srv-toolbar-right">
            <div class="rt-view-tabs" role="group" aria-label="Modo de visualización">
                <button type="button" class="rt-view-tab is-active" data-srv-view="map" aria-pressed="true">Mapa de Objetivos</button>
                <button type="button" class="rt-view-tab" data-srv-view="compact" aria-pressed="false">Vista Compacta</button>
            </div>

            <?php if ($canCreate): ?>
                <a href="/index.php?controller=service&action=create" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                    </span>
                    Nuevo Servicio
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- VISTA 1: MAPA DE OBJETIVOS (4 CARRILES DE COLOR) -->
    <section data-srv-panel="map" aria-label="Mapa de servicios por objetivo">
        <?php if (empty($rows)): ?>
            <div class="cards-empty">Todavía no hay servicios registrados.</div>
        <?php else: ?>
            <div class="srv-board">
                <?php foreach ($lanes as $lk => $lane): ?>
                    <div class="srv-lane is-<?php echo $e($lk); ?>" data-srv-lane="<?php echo $e($lk); ?>">
                        <div class="srv-lane-head">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><?php echo $lane['meta']['icon']; ?></svg>
                            <h3 class="srv-lane-title"><?php echo $e($lane['meta']['title']); ?></h3>
                        </div>

                        <div class="srv-lane-cards">
                            <?php foreach ($lane['items'] as $it): ?>
                                <?php $isActive = (($it['status'] ?? 'active') === 'active'); ?>
                                <article class="srv-card"
                                         data-srv-card
                                         data-lane="<?php echo $e($lk); ?>"
                                         data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                                         data-search="<?php echo $e($it['_search']); ?>">
                                    <div class="srv-card-top">
                                        <span class="srv-ico-box is-<?php echo $e($lk); ?>" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><?php echo $it['_svg']; ?></svg>
                                        </span>
                                        <div class="srv-card-info">
                                            <div class="srv-card-title-row">
                                                <h4 class="srv-card-name"><?php echo $e($it['name']); ?></h4>
                                                <span class="srv-card-id"><?php echo (int) $it['id']; ?></span>
                                            </div>
                                            <p class="srv-card-desc"><?php echo $e($it['_desc']); ?></p>
                                            <div class="srv-card-metrics">
                                                <span class="srv-price">$<?php echo number_format((float) $it['price'], 2); ?></span>
                                                <span class="srv-dur">⏱ <?php echo (int) $it['duration_minutes']; ?> min</span>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($it['_tag_text'] !== ''): ?>
                                        <span class="srv-tag-chip <?php echo $e($it['_tag_cls']); ?>"><?php echo $e($it['_tag_text']); ?></span>
                                    <?php endif; ?>

                                    <div class="srv-card-foot">
                                        <span class="srv-status-pill<?php echo $isActive ? '' : ' is-inactive'; ?>">
                                            <span>● <?php echo $isActive ? 'Activo' : 'Inactivo'; ?></span>
                                            <span class="srv-switch" aria-hidden="true"></span>
                                        </span>

                                        <?php if ($showActions): ?>
                                            <div class="srv-card-actions">
                                                <?php if ($canEdit): ?>
                                                    <a href="/index.php?controller=service&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                    <form method="POST" action="/index.php?controller=service&action=delete" class="inline-form"
                                                          onsubmit="return confirm('¿Está seguro de eliminar <?php echo $e($it['name']); ?>?')">
                                                        <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="id-pill">#<?php echo (int) $it['id']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="cards-empty" data-srv-map-empty hidden>Ningún servicio coincide con los filtros actuales.</div>
        <?php endif; ?>
    </section>

    <!-- VISTA 2: TABLA COMPACTA -->
    <section class="plan-card" data-srv-panel="compact" hidden>
        <div class="table-scroll">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Servicio</th>
                        <th>Objetivo</th>
                        <th>Precio</th>
                        <th>Duración</th>
                        <th>Estado</th>
                        <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enriched as $it): ?>
                        <?php $isActive = (($it['status'] ?? 'active') === 'active'); ?>
                        <tr data-srv-row
                            data-lane="<?php echo $e($it['_lane']); ?>"
                            data-status="<?php echo $isActive ? 'active' : 'inactive'; ?>"
                            data-search="<?php echo $e($it['_search']); ?>">
                            <td><span class="id-pill"><?php echo (int) $it['id']; ?></span></td>
                            <td>
                                <span class="prod-table-cell">
                                    <span class="srv-mini-ico srv-ico-box is-<?php echo $e($it['_lane']); ?>" aria-hidden="true">
                                        <svg viewBox="0 0 24 24"><?php echo $it['_svg']; ?></svg>
                                    </span>
                                    <span>
                                        <strong><?php echo $e($it['name']); ?></strong>
                                        <span style="display:block;font-size:11.5px;color:var(--ink-3);font-weight:400;"><?php echo $e($it['_desc']); ?></span>
                                    </span>
                                </span>
                            </td>
                            <td><span class="spec-tag"><?php echo $e($it['_lane_label']); ?></span></td>
                            <td><strong>$<?php echo number_format((float) $it['price'], 2); ?></strong></td>
                            <td><span class="srv-dur">⏱ <?php echo (int) $it['duration_minutes']; ?> min</span></td>
                            <td>
                                <span class="badge badge-<?php echo $isActive ? 'active' : 'inactive'; ?>">
                                    <?php echo $isActive ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </td>
                            <?php if ($showActions): ?>
                                <td class="actions-cell">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=service&action=edit&id=<?php echo (int) $it['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/index.php?controller=service&action=delete" class="inline-form"
                                              onsubmit="return confirm('¿Está seguro de eliminar este servicio?')">
                                            <input type="hidden" name="id" value="<?php echo (int) $it['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" data-srv-compact-empty hidden>
                        <td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">Ningún servicio coincide con los filtros actuales.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
