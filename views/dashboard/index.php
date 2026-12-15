<?php
/**
 * Vista: panel "Hoy". Resume en una pantalla lo que recepción necesita al abrir el día.
 */
require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$ts = strtotime($data['today']['d']);
$today = $days[(int) $data['today']['dow']] . ' ' . date('j', $ts) . ' de ' . $months[(int) date('n', $ts) - 1];

$lockerCount = ['available' => 0, 'occupied' => 0, 'maintenance' => 0];
foreach ($data['lockers'] as $l) {
    $lockerCount[$l['status']] = ($lockerCount[$l['status']] ?? 0) + 1;
}
?>

<div class="today">
    <header class="today-head">
        <p class="today-date"><?php echo $e($today); ?></p>
        <h2>Hoy en el gimnasio</h2>
    </header>

    <div class="today-grid">
        <section class="inside" aria-label="Personas dentro ahora">
            <span class="inside-number"><?php echo (int) $data['inside']; ?></span>
            <span>
                <span class="inside-label"><?php echo $data['inside'] === 1 ? 'persona dentro ahora' : 'personas dentro ahora'; ?></span>
                <span class="inside-sub">Miembros cuya última marca de hoy fue una entrada</span>
            </span>
        </section>

        <div class="today-side">
            <div class="figures">
                <div class="figure">
                    <span class="figure-number"><?php echo (int) $data['accesses']; ?></span>
                    <span class="figure-label">entradas registradas hoy</span>
                </div>
                <div class="figure">
                    <span class="figure-number"><?php echo (int) $data['members']; ?></span>
                    <span class="figure-label">miembros activos</span>
                </div>
                <div class="figure">
                    <span class="figure-number">$<?php echo number_format($data['income'], 0, ',', '.'); ?></span>
                    <span class="figure-label">cobrado este mes</span>
                </div>
            </div>

            <section class="panel" aria-label="Casilleros">
                <div class="panel-head">
                    <h3>Casilleros</h3>
                    <a class="panel-link" href="/index.php?controller=locker&action=index">Ver todos</a>
                </div>
                <?php if (empty($data['lockers'])): ?>
                    <p class="feed-empty">Todavía no hay casilleros registrados.</p>
                <?php else: ?>
                    <div class="bank">
                        <?php foreach ($data['lockers'] as $l): ?>
                            <a class="locker is-<?php echo $e($l['status']); ?>"
                               href="/index.php?controller=locker&action=edit&id=<?php echo (int) $l['id']; ?>"
                               title="Casillero <?php echo $e($l['number']); ?>: <?php echo ['available' => 'disponible', 'occupied' => 'ocupado', 'maintenance' => 'en mantenimiento'][$l['status']] ?? ''; ?>"><?php echo $e($l['number']); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <ul class="legend">
                        <li><span class="swatch"></span><?php echo $lockerCount['available']; ?> disponibles</li>
                        <li><span class="swatch is-occupied"></span><?php echo $lockerCount['occupied']; ?> ocupados</li>
                        <li><span class="swatch is-maintenance"></span><?php echo $lockerCount['maintenance']; ?> en mantenimiento</li>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <div class="today-panels">
        <section class="panel" aria-label="Últimos accesos">
            <div class="panel-head">
                <h3>Últimos accesos</h3>
                <a class="panel-link" href="/index.php?controller=access&action=index">Ver todos</a>
            </div>
            <?php if (empty($data['lastAccesses'])): ?>
                <p class="feed-empty">Sin accesos registrados.</p>
            <?php else: ?>
                <ul class="feed">
                    <?php foreach ($data['lastAccesses'] as $a): ?>
                        <li>
                            <span class="feed-main">
                                <span class="feed-title"><?php echo $e($a['name']); ?></span>
                                <span class="feed-meta"><?php echo $e(date('d/m H:i', strtotime($a['access_time']))); ?></span>
                            </span>
                            <span class="badge <?php echo $a['access_type'] === 'entry' ? 'badge-entry' : 'badge-exit'; ?>"><?php echo $a['access_type'] === 'entry' ? 'Entrada' : 'Salida'; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel" aria-label="Últimos pagos">
            <div class="panel-head">
                <h3>Últimos pagos</h3>
                <a class="panel-link" href="/index.php?controller=payment&action=index">Ver todos</a>
            </div>
            <?php if (empty($data['lastPayments'])): ?>
                <p class="feed-empty">Sin pagos registrados.</p>
            <?php else: ?>
                <ul class="feed">
                    <?php foreach ($data['lastPayments'] as $p): ?>
                        <li>
                            <span class="feed-main">
                                <span class="feed-title"><?php echo $e($p['name']); ?></span>
                                <span class="feed-meta"><?php echo $e(date('d/m/Y', strtotime($p['payment_date']))); ?></span>
                            </span>
                            <span class="feed-value">$<?php echo number_format((float) $p['amount'], 2, ',', '.'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel" aria-label="Productos con poco stock">
            <div class="panel-head">
                <h3>Poco stock</h3>
                <a class="panel-link" href="/index.php?controller=product&action=index">Ver todos</a>
            </div>
            <?php if (empty($data['lowStock'])): ?>
                <p class="feed-empty">Todos los productos tienen stock suficiente.</p>
            <?php else: ?>
                <ul class="feed">
                    <?php foreach ($data['lowStock'] as $p): ?>
                        <li>
                            <span class="feed-main"><span class="feed-title"><?php echo $e($p['name']); ?></span></span>
                            <span class="feed-value <?php echo (int) $p['stock'] === 0 ? 'stock-low' : ''; ?>"><?php echo (int) $p['stock']; ?> <?php echo (int) $p['stock'] === 1 ? 'unidad' : 'unidades'; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
