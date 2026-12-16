<?php
/**
 * Vista: Productos del Gimnasio (FitLife Pro Shop — Mapa 3D de Vitrinas + Estanterías + Tabla)
 *
 * Conectada al 100% con PostgreSQL (products) y respetando permisos Auth::can.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('product', 'create');
$canEdit = Auth::can('product', 'edit');
$canDelete = Auth::can('product', 'delete');
$showActions = $canEdit || $canDelete;

$catMeta = [
    'supplement' => [
        'label' => 'Suplementos',
        'shelf' => 'Vitrina de Suplementos',
        'aisle' => 'Pasillo A · Nutrición Deportiva',
        'short' => 'Vitrina Suplementos',
        'icon'  => 'i-diet',
    ],
    'drink' => [
        'label' => 'Bebidas',
        'shelf' => 'Refrigerador de Bebidas',
        'aisle' => 'Zona Fría · Hidratación',
        'short' => 'Cooler Bebidas',
        'icon'  => 'i-flame',
    ],
    'apparel' => [
        'label' => 'Ropa',
        'shelf' => 'Rack de Ropa Deportiva',
        'aisle' => 'Boutique · Indumentaria Dry-Fit',
        'short' => 'Rack Ropa',
        'icon'  => 'i-services',
    ],
    'accessory' => [
        'label' => 'Accesorios',
        'shelf' => 'Estantería de Accesorios',
        'aisle' => 'Recepción · Equipamiento Personal',
        'short' => 'Stand Accesorios',
        'icon'  => 'i-routines',
    ],
];

// Asignación exacta 1-a-1 de fotografía de estudio según nombre y categoría
$productPhoto = function ($name, $cat) {
    $low = function_exists('mb_strtolower') ? mb_strtolower((string) $name, 'UTF-8') : strtolower((string) $name);
    $v = '?v=17';
    $rules = [
        ['banda',       '/assets/img/prod-bands.jpg'],
        ['guante',      '/assets/img/prod-gloves.jpg'],
        ['shaker',      '/assets/img/prod-shaker.jpg'],
        ['toalla',      '/assets/img/prod-towel.jpg'],
        ['camiseta',    '/assets/img/prod-tshirt.jpg'],
        ['playera',     '/assets/img/prod-tshirt.jpg'],
        ['polera',      '/assets/img/prod-tshirt.jpg'],
        ['short',       '/assets/img/prod-shorts.jpg'],
        ['pantalon',    '/assets/img/prod-shorts.jpg'],
        ['agua',        '/assets/img/prod-water.jpg'],
        ['isot',        '/assets/img/prod-isotonic.jpg'],
        ['electrolit',  '/assets/img/prod-isotonic.jpg'],
        ['creatina',    '/assets/img/prod-creatine.jpg'],
        ['bcaa',        '/assets/img/prod-bcaa.jpg'],
        ['amino',       '/assets/img/prod-bcaa.jpg'],
        ['barra',       '/assets/img/prod-bar.jpg'],
        ['barrita',     '/assets/img/prod-bar.jpg'],
        ['pre-entreno', '/assets/img/prod-preworkout.jpg'],
        ['preentreno',  '/assets/img/prod-preworkout.jpg'],
        ['pre entreno', '/assets/img/prod-preworkout.jpg'],
        ['pre-workout', '/assets/img/prod-preworkout.jpg'],
        ['whey',        '/assets/img/prod-supplement.jpg'],
        ['prote',       '/assets/img/prod-supplement.jpg'],
    ];
    foreach ($rules as [$needle, $path]) {
        if (strpos($low, $needle) !== false) {
            return $path . $v;
        }
    }
    $fallback = [
        'supplement' => '/assets/img/prod-supplement.jpg',
        'drink'      => '/assets/img/prod-isotonic.jpg',
        'apparel'    => '/assets/img/prod-tshirt.jpg',
        'accessory'  => '/assets/img/prod-shaker.jpg',
    ];
    return ($fallback[$cat] ?? '/assets/img/prod-shaker.jpg') . $v;
};

$total = count($rows);
$totalStock = 0;
$inventoryValue = 0.0;
$lowStockCount = 0;
$activeCount = 0;
$healthyCount = 0;

$shelves = [];
foreach ($catMeta as $k => $m) {
    $shelves[$k] = [
        'key'   => $k,
        'id'    => 'shelf-' . $k,
        'meta'  => $m,
        'items' => [],
        'units' => 0,
        'value' => 0.0,
        'low'   => 0,
    ];
}

foreach ($rows as $r) {
    $st = (int) ($r['stock'] ?? 0);
    $pr = (float) ($r['price'] ?? 0);
    $cat = (string) ($r['category'] ?? 'accessory');
    if (!isset($shelves[$cat])) {
        $cat = 'accessory';
    }
    $totalStock += $st;
    $inventoryValue += ($st * $pr);
    if ($st <= 5) {
        $lowStockCount++;
        $shelves[$cat]['low']++;
    } else {
        $healthyCount++;
    }
    if (($r['status'] ?? '') === 'active') {
        $activeCount++;
    }
    $shelves[$cat]['items'][] = $r;
    $shelves[$cat]['units'] += $st;
    $shelves[$cat]['value'] += ($st * $pr);
}

$healthPct = $total > 0 ? (int) round(($healthyCount / $total) * 100) : 0;
$ringCirc = 113.1; // r = 18
$ringDash = round(($healthPct / 100) * $ringCirc, 1);
?>

<!-- Encabezado Hero -->
<header class="module-hero">
    <div class="module-hero-left">
        <span class="module-hero-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-products"/></svg>
        </span>
        <div>
            <h2 class="module-hero-title">
                Productos del <span>Gimnasio</span>
                <span class="count-pill" data-visible-count><?php echo $total; ?></span>
            </h2>
            <p class="module-hero-sub">FitLife Pro Shop · Suplementos, bebidas, ropa y accesorios</p>
        </div>
    </div>

    <div class="module-hero-right">
        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar producto o descripción..." data-prod-search aria-label="Filtrar productos">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
        </label>

        <div class="view-toggle" role="group" aria-label="Modo de visualización">
            <button type="button" class="view-toggle-btn is-active" data-prod-view="catalog" aria-pressed="true">Catálogo</button>
            <button type="button" class="view-toggle-btn" data-prod-view="table" aria-pressed="false">Tabla</button>
        </div>

        <?php if ($canCreate): ?>
            <a href="/index.php?controller=product&action=create" class="btn-neon-pill">
                <span class="btn-neon-plus" aria-hidden="true">
                    <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                </span>
                Nuevo Producto
            </a>
        <?php endif; ?>
    </div>
    <span class="module-hero-line" aria-hidden="true"></span>
</header>

<!-- 4 Tarjetas KPI Interactivas (filtran por estado de stock) -->
<section class="locker-kpis" role="group" aria-label="Resumen de inventario">
    <button type="button" class="locker-kpi is-active" data-prod-kpi="all" aria-pressed="true">
        <span class="lk-ico is-available" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-products"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">Productos Totales</span>
            <span class="lk-num"><?php echo $total; ?></span>
            <span class="lk-sub"><?php echo $activeCount; ?> activos · 4 vitrinas</span>
        </span>
    </button>

    <button type="button" class="locker-kpi is-available" data-prod-kpi="healthy" aria-pressed="false">
        <svg class="lk-ring" viewBox="0 0 44 44" aria-hidden="true">
            <circle cx="22" cy="22" r="18" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="4.5"/>
            <circle cx="22" cy="22" r="18" fill="none" stroke="#84e83a" stroke-width="4.5" stroke-linecap="round"
                    stroke-dasharray="<?php echo $ringDash; ?> <?php echo $ringCirc; ?>"/>
        </svg>
        <span class="lk-body">
            <span class="lk-title">Unidades en Stock</span>
            <span class="lk-num"><?php echo number_format($totalStock, 0, ',', '.'); ?></span>
            <span class="lk-sub"><?php echo $healthPct; ?>% inventario óptimo</span>
        </span>
    </button>

    <div class="locker-kpi" style="cursor:default;">
        <span class="lk-ico" style="background:var(--blue-bg);border-color:var(--blue-border);color:#60a5fa;" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-dollar"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">Valor de Inventario</span>
            <span class="lk-num" style="color:#93c5fd;">$<?php echo number_format($inventoryValue, 0, ',', '.'); ?></span>
            <span class="lk-sub">Precio × stock actual</span>
        </span>
    </div>

    <button type="button" class="locker-kpi <?php echo $lowStockCount > 0 ? 'is-maintenance' : 'is-available'; ?>" data-prod-kpi="low" aria-pressed="false">
        <span class="lk-ico <?php echo $lowStockCount > 0 ? 'is-maintenance' : 'is-available'; ?>" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-flame"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">Stock Bajo / Agotado</span>
            <span class="lk-num"><?php echo $lowStockCount; ?></span>
            <span class="lk-sub"><?php echo $lowStockCount > 0 ? 'Clic para revisar' : 'Inventario saludable'; ?></span>
        </span>
    </button>
</section>

<!-- VISTA 1: CATÁLOGO POR ESTANTERÍAS -->
<div data-prod-panel="catalog">
    <!-- Filtros rápidos por categoría -->
    <div class="cat-pills" role="group" aria-label="Filtrar por categoría">
        <button type="button" class="cat-pill is-active" data-cat-filter="all" aria-pressed="true">
            Todos <span class="cat-pill-cnt"><?php echo $total; ?></span>
        </button>
        <?php foreach ($shelves as $catKey => $sh): ?>
            <button type="button" class="cat-pill" data-cat-filter="<?php echo $e($catKey); ?>" aria-pressed="false">
                <?php echo $e($sh['meta']['label']); ?> <span class="cat-pill-cnt"><?php echo count($sh['items']); ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Estanterías Físicas por Categoría -->
    <div class="shop-shelves" aria-label="Vitrinas de productos por categoría">
        <?php if (empty($rows)): ?>
            <div class="cards-empty">Todavía no hay productos registrados.</div>
        <?php else: ?>
            <?php foreach ($shelves as $catKey => $sh): ?>
                <?php if (empty($sh['items'])) continue; ?>
                <section class="shop-shelf is-<?php echo $e($catKey); ?>"
                         id="<?php echo $e($sh['id']); ?>"
                         data-shelf-card
                         data-category="<?php echo $e($catKey); ?>">
                    <div class="shop-shelf-head">
                        <div class="shop-shelf-title-wrap">
                            <span class="shop-shelf-ico is-<?php echo $e($catKey); ?>" aria-hidden="true">
                                <svg><use href="/assets/img/icons.svg?v=13#<?php echo $e($sh['meta']['icon']); ?>"/></svg>
                            </span>
                            <div>
                                <h3 class="shop-shelf-title"><?php echo $e($sh['meta']['shelf']); ?></h3>
                                <p class="shop-shelf-sub"><?php echo $e($sh['meta']['aisle']); ?></p>
                            </div>
                        </div>
                        <div class="shop-shelf-stats">
                            <span class="shop-stat-chip"><?php echo count($sh['items']); ?> productos · <?php echo $sh['units']; ?> uds</span>
                            <span class="shop-stat-chip is-value">$<?php echo number_format($sh['value'], 0, ',', '.'); ?></span>
                        </div>
                    </div>

                    <div class="product-grid">
                        <?php foreach ($sh['items'] as $p): ?>
                            <?php
                            $photo = $productPhoto($p['name'] ?? '', $catKey);
                            $stock = (int) ($p['stock'] ?? 0);
                            $price = (float) ($p['price'] ?? 0);
                            $status = (string) ($p['status'] ?? 'active');
                            $stockPct = min(100, (int) round(($stock / 50) * 100));
                            $stockCls = $stock === 0 ? 'is-out' : ($stock <= 10 ? 'is-warn' : '');
                            $stockState = $stock <= 5 ? 'low' : 'healthy';
                            $desc = trim((string) ($p['description'] ?? '')) ?: 'Producto oficial disponible en recepción FitLife.';
                            $searchBlob = strtolower($p['name'] . ' ' . $sh['meta']['label'] . ' ' . $desc);
                            ?>
                            <article class="product-card<?php echo $stock === 0 ? ' is-out' : ''; ?>"
                                     data-prod-card
                                     data-category="<?php echo $e($catKey); ?>"
                                     data-stock-state="<?php echo $e($stockState); ?>"
                                     data-search="<?php echo $e($searchBlob); ?>">
                                <div class="product-media">
                                    <img src="<?php echo $e($photo); ?>" alt="<?php echo $e($p['name']); ?>" loading="lazy">
                                    <div class="product-media-top">
                                        <span class="cat-tag is-<?php echo $e($catKey); ?>"><?php echo $e($sh['meta']['label']); ?></span>
                                        <span class="badge badge-<?php echo $status === 'active' ? 'active' : 'inactive'; ?>">
                                            <?php echo $status === 'active' ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </div>
                                    <span class="product-shelf-badge"><small>$</small><?php echo number_format($price, 2); ?></span>
                                </div>

                                <div class="product-body">
                                    <h4 class="product-name"><?php echo $e($p['name']); ?></h4>
                                    <p class="product-desc"><?php echo $e($desc); ?></p>

                                    <div class="stock-box">
                                        <div class="stock-row">
                                            <span>Stock disponible</span>
                                            <span class="stock-val <?php echo $stockCls; ?>">
                                                <?php echo $stock === 0 ? 'Agotado' : ($stock . ' uds'); ?>
                                            </span>
                                        </div>
                                        <div class="stock-bar" aria-hidden="true">
                                            <div class="stock-bar-fill <?php echo $stockCls; ?>" style="width: <?php echo $stock === 0 ? 100 : max(8, $stockPct); ?>%;"></div>
                                        </div>
                                    </div>

                                    <div class="product-foot">
                                        <span class="product-price"><small>$</small><?php echo number_format($price, 2); ?></span>
                                        <?php if ($showActions): ?>
                                            <div class="product-actions">
                                                <?php if ($canEdit): ?>
                                                    <a href="/index.php?controller=product&action=edit&id=<?php echo (int) $p['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                                <?php endif; ?>
                                                <?php if ($canDelete): ?>
                                                    <form method="POST" action="/index.php?controller=product&action=delete" class="inline-form"
                                                          onsubmit="return confirm('¿Está seguro de eliminar <?php echo $e($p['name']); ?>?')">
                                                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">✕</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="id-pill">#<?php echo (int) $p['id']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
            <div class="cards-empty" data-prods-empty hidden>Ningún producto coincide con los filtros actuales.</div>
        <?php endif; ?>
    </div>
</div>

<!-- VISTA 2: TABLA MODERNA -->
<section class="plan-card" data-prod-panel="table" hidden>
    <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">No hay productos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $p): ?>
                        <?php
                        $cat = (string) ($p['category'] ?? 'accessory');
                        if (!isset($catMeta[$cat])) { $cat = 'accessory'; }
                        $photo = $productPhoto($p['name'] ?? '', $cat);
                        $stock = (int) ($p['stock'] ?? 0);
                        $status = (string) ($p['status'] ?? 'active');
                        $stockState = $stock <= 5 ? 'low' : 'healthy';
                        $desc = trim((string) ($p['description'] ?? ''));
                        $searchBlob = strtolower($p['name'] . ' ' . $catMeta[$cat]['label'] . ' ' . $desc);
                        ?>
                        <tr data-prod-row
                            data-category="<?php echo $e($cat); ?>"
                            data-stock-state="<?php echo $e($stockState); ?>"
                            data-search="<?php echo $e($searchBlob); ?>">
                            <td><span class="id-pill"><?php echo (int) $p['id']; ?></span></td>
                            <td>
                                <span class="prod-table-cell">
                                    <img class="prod-mini-thumb" src="<?php echo $e($photo); ?>" alt="" loading="lazy">
                                    <span><?php echo $e($p['name']); ?></span>
                                </span>
                            </td>
                            <td><span class="cat-tag is-<?php echo $e($cat); ?>"><?php echo $e($catMeta[$cat]['label']); ?></span></td>
                            <td><strong>$<?php echo number_format((float) $p['price'], 2); ?></strong></td>
                            <td>
                                <span class="stock-val <?php echo $stock === 0 ? 'is-out' : ($stock <= 10 ? 'is-warn' : ''); ?>">
                                    <?php echo $stock === 0 ? 'Agotado' : ($stock . ' uds'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $status === 'active' ? 'active' : 'inactive'; ?>">
                                    <?php echo $status === 'active' ? 'Activo' : 'Inactivo'; ?>
                                </span>
                            </td>
                            <?php if ($showActions): ?>
                                <td class="actions-cell">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=product&action=edit&id=<?php echo (int) $p['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/index.php?controller=product&action=delete" class="inline-form"
                                              onsubmit="return confirm('¿Está seguro de eliminar este producto?')">
                                            <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" data-prods-table-empty hidden>
                        <td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">Ningún producto coincide con los filtros actuales.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
