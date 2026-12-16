<?php
/**
 * Vista: Casilleros — Plano de Planta 3D Interactivo + Bancos Visuales + Lista
 *
 * Conecta al 100% con PostgreSQL (lockers + members) y respeta permisos Auth::can.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$canCreate = Auth::can('locker', 'create');
$canEdit = Auth::can('locker', 'edit');
$canDelete = Auth::can('locker', 'delete');
$showActions = $canEdit || $canDelete;

$total = count($rows);
$counts = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
foreach ($rows as $r) {
    $st = $r['status'] ?? 'available';
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}
$occPct = $total > 0 ? (int) round(($counts['occupied'] / $total) * 100) : 0;
$ringCirc = 113.1; // r = 18
$ringDash = round(($occPct / 100) * $ringCirc, 1);

$statusText = ['available' => 'Disponible', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento'];
$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        if ($p !== '') {
            $out .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
        }
    }
    return $out !== '' ? $out : 'M';
};

// Agrupar casilleros por ubicación y detectar prefijo de bloque (A, B, C...)
$zones = [];
foreach ($rows as $r) {
    $loc = trim((string) ($r['location'] ?? '')) ?: 'General';
    $prefix = '';
    if (preg_match('/^([A-Za-z]+)/', (string) $r['number'], $m)) {
        $prefix = strtoupper($m[1]);
    }
    if (!isset($zones[$loc])) {
        $slug = 'zone-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($loc));
        $zones[$loc] = [
            'id' => $slug,
            'name' => $loc,
            'block' => $prefix !== '' ? 'Bloque ' . $prefix : '',
            'prefix' => $prefix,
            'items' => [],
            'occupied' => 0,
        ];
    }
    $zones[$loc]['items'][] = $r;
    if (($r['status'] ?? '') === 'occupied') {
        $zones[$loc]['occupied']++;
    }
}

// Datos para colorear las 3 zonas del plano isométrico 3D según estado real
$isoColor = function ($status) {
    if ($status === 'occupied') { return ['#f97316', '#c2410c', '#fb923c']; }
    if ($status === 'maintenance') { return ['#f59e0b', '#b45309', '#fcd34d']; }
    return ['#30cf57', '#1c8f3b', '#86efac'];
};

// Buscar los casilleros de los bloques A, B y C para pintarlos en el plano 3D
$blockA = [];
$blockB = [];
$blockC = [];
$zoneIdA = '';
$zoneIdB = '';
$zoneIdC = '';
foreach ($zones as $z) {
    $low = strtolower($z['name']);
    if ($z['prefix'] === 'A' || strpos($low, 'hombre') !== false) {
        $blockA = array_merge($blockA, $z['items']);
        $zoneIdA = $z['id'];
    } elseif ($z['prefix'] === 'B' || strpos($low, 'mujer') !== false) {
        $blockB = array_merge($blockB, $z['items']);
        $zoneIdB = $z['id'];
    } else {
        $blockC = array_merge($blockC, $z['items']);
        if ($zoneIdC === '') { $zoneIdC = $z['id']; }
    }
}
?>

<!-- Encabezado Hero -->
<header class="module-hero">
    <div class="module-hero-left">
        <span class="module-hero-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-lockers"/></svg>
        </span>
        <div>
            <h2 class="module-hero-title">
                Gestión de <span>Casilleros</span>
                <span class="count-pill" data-visible-count><?php echo $total; ?></span>
            </h2>
            <p class="module-hero-sub">Plano interactivo y gestión visual de casilleros</p>
        </div>
    </div>

    <div class="module-hero-right">
        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar casillero o miembro..." data-locker-search aria-label="Filtrar casilleros">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
        </label>

        <div class="view-toggle" role="group" aria-label="Modo de visualización">
            <button type="button" class="view-toggle-btn is-active" data-locker-view="map" aria-pressed="true">Mapa 3D</button>
            <button type="button" class="view-toggle-btn" data-locker-view="list" aria-pressed="false">Lista</button>
        </div>

        <?php if ($canCreate): ?>
            <a href="/index.php?controller=locker&action=create" class="btn-neon-pill">
                <span class="btn-neon-plus" aria-hidden="true">
                    <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                </span>
                Nuevo Casillero
            </a>
        <?php endif; ?>
    </div>
    <span class="module-hero-line" aria-hidden="true"></span>
</header>

<!-- 4 Tarjetas KPI Interactivas (filtran por estado) -->
<section class="locker-kpis" role="group" aria-label="Filtrar casilleros por estado">
    <button type="button" class="locker-kpi is-active" data-locker-filter="all" aria-pressed="true">
        <span class="lk-ico" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-lockers"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">Total Casilleros</span>
            <span class="lk-num"><?php echo $total; ?></span>
            <span class="lk-sub"><?php echo count($zones); ?> zonas activas</span>
        </span>
    </button>

    <button type="button" class="locker-kpi is-occupied" data-locker-filter="occupied" aria-pressed="false">
        <svg class="lk-ring" viewBox="0 0 44 44" aria-hidden="true">
            <circle cx="22" cy="22" r="18" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="4.5"/>
            <circle cx="22" cy="22" r="18" fill="none" stroke="#f97316" stroke-width="4.5" stroke-linecap="round"
                    stroke-dasharray="<?php echo $ringDash; ?> <?php echo $ringCirc; ?>"/>
        </svg>
        <span class="lk-body">
            <span class="lk-title">Ocupados</span>
            <span class="lk-num"><?php echo $counts['occupied']; ?></span>
            <span class="lk-sub"><?php echo $occPct; ?>% ocupación</span>
        </span>
    </button>

    <button type="button" class="locker-kpi is-available" data-locker-filter="available" aria-pressed="false">
        <span class="lk-ico is-available" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-shield"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">Disponibles</span>
            <span class="lk-num"><?php echo $counts['available']; ?></span>
            <span class="lk-sub"><?php echo $counts['available']; ?> libres ahora</span>
        </span>
    </button>

    <button type="button" class="locker-kpi is-maintenance" data-locker-filter="maintenance" aria-pressed="false">
        <span class="lk-ico is-maintenance" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-flame"/></svg>
        </span>
        <span class="lk-body">
            <span class="lk-title">En Mantenimiento</span>
            <span class="lk-num"><?php echo $counts['maintenance']; ?></span>
            <span class="lk-sub"><?php echo $counts['maintenance']; ?> en revisión</span>
        </span>
    </button>
</section>

<!-- VISTA 1: MAPA 3D + BANCOS VISUALES -->
<div data-locker-panel="map">
    <!-- Plano de Planta Isométrico Interactivo -->
    <section class="floorplan-card" aria-label="Plano de planta interactivo">
        <div class="floorplan-copy">
            <h3>Plano de Planta Interactivo</h3>
            <p>Vista espacial en tiempo real de las zonas de casilleros. Haz clic en un bloque del mapa para resaltarlo abajo.</p>
            <div class="floorplan-pills">
                <?php foreach ($zones as $z): ?>
                    <button type="button" class="zone-jump-pill" data-zone-jump="<?php echo $e($z['id']); ?>">
                        <span><?php echo $e($z['name']); ?><?php echo $z['block'] ? ' · ' . $e($z['block']) : ''; ?></span>
                        <span class="zone-jump-count"><?php echo $z['occupied']; ?>/<?php echo count($z['items']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="floorplan-stage">
            <svg class="iso-plan-svg" viewBox="0 0 560 280" role="img" aria-label="Plano isométrico 3D del gimnasio">
                <!-- Piso isométrico principal -->
                <polygon points="280,26 500,136 280,256 60,146" fill="#141b24" stroke="rgba(255,255,255,0.16)" stroke-width="1.5"/>
                <!-- Cuadrícula sutil del piso -->
                <path d="M170,81 L390,191 M225,53 L445,163 M115,109 L335,219 M390,81 L170,191 M335,53 L115,163 M445,109 L225,219"
                      stroke="rgba(255,255,255,0.04)" stroke-width="1"/>
                <!-- Paredes exteriores traseras -->
                <polygon points="280,26 280,4 60,114 60,146" fill="#1c2531" stroke="rgba(255,255,255,0.14)" stroke-width="1.2"/>
                <polygon points="280,26 280,4 500,114 500,136" fill="#18202b" stroke="rgba(255,255,255,0.14)" stroke-width="1.2"/>
                <!-- Tabique interior entre vestidores y zona de pesas -->
                <polygon points="220,96 220,76 340,136 340,156" fill="#202a38" stroke="rgba(255,255,255,0.12)" stroke-width="1"/>
                <polygon points="280,126 280,106 185,154 185,174" fill="#1b2430" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>

                <!-- BLOQUE A (Izquierda — Vestidor Hombres) -->
                <g class="iso-zone-group" data-zone-jump="<?php echo $e($zoneIdA); ?>">
                    <?php
                    $itemsA = array_slice($blockA, 0, 5);
                    if (empty($itemsA)) { $itemsA = [['status' => 'available']]; }
                    foreach ($itemsA as $i => $lk):
                        [$cTop, $cSide, $cFront] = $isoColor($lk['status'] ?? 'available');
                        $bx = 84 + $i * 22;
                        $by = 122 - $i * 11;
                    ?>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by - 9) . " " . ($bx + 18) . "," . ($by + 20) . " $bx," . ($by + 29); ?>" fill="<?php echo $cFront; ?>" stroke="#0d1117" stroke-width="0.9"/>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by - 9) . " " . ($bx + 28) . "," . ($by - 4) . " " . ($bx + 10) . "," . ($by + 5); ?>" fill="<?php echo $cTop; ?>" stroke="#0d1117" stroke-width="0.7"/>
                        <polygon points="<?php echo ($bx + 10) . "," . ($by + 5) . " " . ($bx + 28) . "," . ($by - 4) . " " . ($bx + 28) . "," . ($by + 25) . " " . ($bx + 10) . "," . ($by + 34); ?>" fill="<?php echo $cSide; ?>" stroke="#0d1117" stroke-width="0.9"/>
                    <?php endforeach; ?>
                    <!-- Banco de vestidor -->
                    <polygon points="150,154 188,135 202,142 164,161" fill="#334155" stroke="rgba(255,255,255,0.18)" stroke-width="0.8"/>
                    <text x="16" y="72" fill="#f3f6fa" font-size="11.5" font-weight="700" font-family="Instrument Sans, sans-serif">Vestidor Hombres</text>
                    <text x="16" y="87" fill="#94a0b0" font-size="10.5" font-family="Instrument Sans, sans-serif">(Bloque A · <?php echo count($blockA); ?>)</text>
                </g>

                <!-- BLOQUE B (Arriba Derecha — Vestidor Mujeres) -->
                <g class="iso-zone-group" data-zone-jump="<?php echo $e($zoneIdB); ?>">
                    <?php
                    $itemsB = array_slice($blockB, 0, 5);
                    if (empty($itemsB)) { $itemsB = [['status' => 'available']]; }
                    foreach ($itemsB as $i => $lk):
                        [$cTop, $cSide, $cFront] = $isoColor($lk['status'] ?? 'available');
                        $bx = 294 + $i * 22;
                        $by = 34 + $i * 11;
                    ?>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by + 9) . " " . ($bx + 18) . "," . ($by + 38) . " $bx," . ($by + 29); ?>" fill="<?php echo $cFront; ?>" stroke="#0d1117" stroke-width="0.9"/>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by + 9) . " " . ($bx + 8) . "," . ($by + 14) . " " . ($bx - 10) . "," . ($by + 5); ?>" fill="<?php echo $cTop; ?>" stroke="#0d1117" stroke-width="0.7"/>
                        <polygon points="<?php echo ($bx - 10) . "," . ($by + 5) . " " . ($bx + 8) . "," . ($by + 14) . " " . ($bx + 8) . "," . ($by + 43) . " " . ($bx - 10) . "," . ($by + 34); ?>" fill="<?php echo $cSide; ?>" stroke="#0d1117" stroke-width="0.9"/>
                    <?php endforeach; ?>
                    <text x="394" y="42" fill="#f3f6fa" font-size="11.5" font-weight="700" font-family="Instrument Sans, sans-serif">Vestidor Mujeres</text>
                    <text x="394" y="57" fill="#94a0b0" font-size="10.5" font-family="Instrument Sans, sans-serif">(Bloque B · <?php echo count($blockB); ?>)</text>
                </g>

                <!-- BLOQUE C (Derecha Inferior — Zona de Pesas) -->
                <g class="iso-zone-group" data-zone-jump="<?php echo $e($zoneIdC); ?>">
                    <?php
                    $itemsC = array_slice($blockC, 0, 4);
                    if (empty($itemsC)) { $itemsC = [['status' => 'available']]; }
                    foreach ($itemsC as $i => $lk):
                        [$cTop, $cSide, $cFront] = $isoColor($lk['status'] ?? 'available');
                        $bx = 398 - $i * 22;
                        $by = 148 + $i * 11;
                    ?>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by - 9) . " " . ($bx + 18) . "," . ($by + 20) . " $bx," . ($by + 29); ?>" fill="<?php echo $cFront; ?>" stroke="#0d1117" stroke-width="0.9"/>
                        <polygon points="<?php echo "$bx,$by " . ($bx + 18) . "," . ($by - 9) . " " . ($bx + 28) . "," . ($by - 4) . " " . ($bx + 10) . "," . ($by + 5); ?>" fill="<?php echo $cTop; ?>" stroke="#0d1117" stroke-width="0.7"/>
                        <polygon points="<?php echo ($bx + 10) . "," . ($by + 5) . " " . ($bx + 28) . "," . ($by - 4) . " " . ($bx + 28) . "," . ($by + 25) . " " . ($bx + 10) . "," . ($by + 34); ?>" fill="<?php echo $cSide; ?>" stroke="#0d1117" stroke-width="0.9"/>
                    <?php endforeach; ?>
                    <!-- Mancuernas / Rack decorativo en zona de pesas -->
                    <line x1="278" y1="196" x2="314" y2="178" stroke="#64748b" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="278" cy="196" r="6" fill="#334155" stroke="#94a3b8" stroke-width="1.2"/>
                    <circle cx="314" cy="178" r="6" fill="#334155" stroke="#94a3b8" stroke-width="1.2"/>
                    <text x="410" y="232" fill="#f3f6fa" font-size="11.5" font-weight="700" font-family="Instrument Sans, sans-serif">Zona de Pesas</text>
                    <text x="410" y="247" fill="#94a0b0" font-size="10.5" font-family="Instrument Sans, sans-serif">(Bloque C · <?php echo count($blockC); ?>)</text>
                </g>
            </svg>
        </div>
    </section>

    <!-- Bancos Visuales de Casilleros por Zona -->
    <section class="locker-zones" aria-label="Casilleros agrupados por zona">
        <?php if (empty($rows)): ?>
            <div class="cards-empty">Todavía no hay casilleros registrados. Crea el primero con «Nuevo Casillero».</div>
        <?php else: ?>
            <?php foreach ($zones as $z): ?>
                <?php
                $zoneIco = strpos(strtolower($z['name']), 'pesa') !== false ? 'i-routines' : 'i-user';
                ?>
                <div class="locker-zone" id="<?php echo $e($z['id']); ?>" data-zone-card>
                    <div class="locker-zone-head">
                        <div class="locker-zone-title">
                            <span class="zone-badge-ico" aria-hidden="true">
                                <svg><use href="/assets/img/icons.svg?v=13#<?php echo $zoneIco; ?>"/></svg>
                            </span>
                            <span><?php echo $e($z['name']); ?><?php echo $z['block'] ? ' · ' . $e($z['block']) : ''; ?></span>
                        </div>
                        <span class="count-pill"><?php echo count($z['items']); ?></span>
                    </div>

                    <div class="locker-units">
                        <?php foreach ($z['items'] as $lk): ?>
                            <?php
                            $st = $lk['status'] ?? 'available';
                            $owner = $lk['member_id_label'] ?? '';
                            $dateFmt = !empty($lk['assigned_date']) ? date('d/m/Y', strtotime($lk['assigned_date'])) : '';
                            $searchBlob = strtolower($lk['number'] . ' ' . $z['name'] . ' ' . $owner . ' ' . ($statusText[$st] ?? $st));
                            ?>
                            <article class="locker-unit is-<?php echo $e($st); ?>"
                                     data-locker-item
                                     data-status="<?php echo $e($st); ?>"
                                     data-search="<?php echo $e($searchBlob); ?>">
                                <div class="locker-door">
                                    <div class="door-vents" aria-hidden="true"><span></span><span></span><span></span></div>
                                    <span class="door-code"><?php echo $e($lk['number']); ?></span>
                                    <div class="door-hardware" aria-hidden="true">
                                        <span class="keypad-chip">
                                            <span class="keypad-led"></span>
                                            <?php echo $st === 'occupied' ? 'PIN' : ($st === 'maintenance' ? 'MANT' : 'LIBRE'); ?>
                                        </span>
                                    </div>
                                    <?php if ($st === 'maintenance'): ?>
                                        <span class="door-hazard" aria-hidden="true"></span>
                                    <?php endif; ?>
                                </div>

                                <div class="locker-info">
                                    <span class="badge badge-<?php echo $e($st); ?>"><?php echo $e($statusText[$st] ?? $st); ?></span>

                                    <?php if ($st === 'occupied'): ?>
                                        <div class="locker-owner">
                                            <span class="locker-owner-av" aria-hidden="true"><?php echo $e($initials($owner ?: 'S')); ?></span>
                                            <span class="locker-owner-name" title="<?php echo $e($owner ?: 'Sin socio'); ?>"><?php echo $e($owner ?: 'Sin socio'); ?></span>
                                        </div>
                                        <?php if ($dateFmt): ?>
                                            <span class="locker-subline">Asignado: <?php echo $e($dateFmt); ?></span>
                                        <?php endif; ?>
                                    <?php elseif ($st === 'available'): ?>
                                        <?php if ($canEdit): ?>
                                            <a class="locker-assign-cta" href="/index.php?controller=locker&action=edit&id=<?php echo (int) $lk['id']; ?>">+ Asignar</a>
                                        <?php else: ?>
                                            <span class="locker-subline">Listo para uso</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="locker-maint-note">⚠ Fuera de servicio</span>
                                    <?php endif; ?>

                                    <?php if ($showActions): ?>
                                        <div class="locker-unit-actions">
                                            <?php if ($canEdit): ?>
                                                <a href="/index.php?controller=locker&action=edit&id=<?php echo (int) $lk['id']; ?>" class="btn btn-secondary">Editar</a>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                                <form method="POST" action="/index.php?controller=locker&action=delete" class="inline-form"
                                                      onsubmit="return confirm('¿Está seguro de eliminar el casillero <?php echo $e($lk['number']); ?>?')">
                                                    <input type="hidden" name="id" value="<?php echo (int) $lk['id']; ?>">
                                                    <button type="submit" class="btn btn-danger" title="Eliminar">✕</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    <div class="cards-empty" data-lockers-empty hidden>Ningún casillero coincide con los filtros actuales.</div>
</div>

<!-- VISTA 2: LISTA COMPACTA -->
<section class="plan-card" data-locker-panel="list" hidden>
    <div class="table-scroll">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Número</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th>Miembro asignado</th>
                    <th>Asignación</th>
                    <?php if ($showActions): ?><th style="text-align:right;">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">No hay casilleros registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $lk): ?>
                        <?php
                        $st = $lk['status'] ?? 'available';
                        $owner = $lk['member_id_label'] ?? '';
                        $searchBlob = strtolower($lk['number'] . ' ' . ($lk['location'] ?? '') . ' ' . $owner . ' ' . ($statusText[$st] ?? $st));
                        ?>
                        <tr data-locker-row data-status="<?php echo $e($st); ?>" data-search="<?php echo $e($searchBlob); ?>">
                            <td><span class="id-pill"><?php echo (int) $lk['id']; ?></span></td>
                            <td><strong><?php echo $e($lk['number']); ?></strong></td>
                            <td><?php echo $e($lk['location'] ?: '—'); ?></td>
                            <td><span class="badge badge-<?php echo $e($st); ?>"><?php echo $e($statusText[$st] ?? $st); ?></span></td>
                            <td><?php echo $e($owner ?: '—'); ?></td>
                            <td><?php echo !empty($lk['assigned_date']) ? date('d/m/Y', strtotime($lk['assigned_date'])) : '—'; ?></td>
                            <?php if ($showActions): ?>
                                <td class="actions-cell">
                                    <?php if ($canEdit): ?>
                                        <a href="/index.php?controller=locker&action=edit&id=<?php echo (int) $lk['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="POST" action="/index.php?controller=locker&action=delete" class="inline-form"
                                              onsubmit="return confirm('¿Está seguro de eliminar este casillero?')">
                                            <input type="hidden" name="id" value="<?php echo (int) $lk['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="no-results" data-lockers-list-empty hidden>
                        <td colspan="<?php echo $showActions ? 7 : 6; ?>" class="text-center">Ningún casillero coincide con los filtros actuales.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
