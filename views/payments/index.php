<?php
/**
 * Vista: Lista de Pagos (resumen por método + tabla con búsqueda)
 *
 * CLIENTE: Muestra los pagos recibidos del SERVIDOR. Los totales se calculan con los
 * mismos datos recibidos; el filtrado por método ocurre en el navegador.
 */

require_once __DIR__ . '/../layouts/header.php';

$months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$methodText = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'];
$methodIcon = ['cash' => 'i-dollar', 'card' => 'i-payments', 'transfer' => 'i-arrow-up-right'];
$money = function ($n) { return '$' . number_format((float) $n, 2, ',', '.'); };

$total = count($payments);
$sum = 0.0;
$monthSum = 0.0;
$monthCount = 0;
$byMethod = ['cash' => ['n' => 0, 'sum' => 0.0], 'card' => ['n' => 0, 'sum' => 0.0], 'transfer' => ['n' => 0, 'sum' => 0.0]];
$thisMonth = date('Y-m');
foreach ($payments as $p) {
    $amt = (float) $p['amount'];
    $sum += $amt;
    if (substr((string) $p['payment_date'], 0, 7) === $thisMonth) {
        $monthSum += $amt;
        $monthCount++;
    }
    if (isset($byMethod[$p['payment_method']])) {
        $byMethod[$p['payment_method']]['n']++;
        $byMethod[$p['payment_method']]['sum'] += $amt;
    }
}
$avg = $total ? $sum / $total : 0;

$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    $pick = function ($w) {
        if ($w === '') { return ''; }
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1)) : strtoupper(substr($w, 0, 1));
    };
    $res = $pick($first) . $pick($last);
    return $res !== '' ? $res : 'M';
};
$fmtDate = function ($date) use ($months) {
    $ts = strtotime((string) $date);
    return $ts ? date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : '—';
};
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Pagos <span class="count-pill" data-visible-count><?php echo $total; ?></span></h2>
        <p class="page-subtitle">Historial de cobros y membresías registradas</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <input type="search" class="search-input" placeholder="Buscar pago o miembro..." data-table-search aria-label="Filtrar pagos">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
        </label>
        <?php if (Auth::can('payment', 'create')): ?>
<a href="/index.php?controller=payment&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Registrar Pago
        </a>
<?php endif; ?>
    </div>
</div>

<!-- Resumen de ingresos -->
<div class="pay-summary">
    <div class="pay-kpi pay-kpi-main">
        <span class="pay-kpi-label">Cobrado este mes</span>
        <span class="pay-kpi-num"><?php echo $money($monthSum); ?></span>
        <span class="pay-kpi-sub"><?php echo $monthCount; ?> <?php echo $monthCount === 1 ? 'pago' : 'pagos'; ?> en <?php echo $months[(int) date('n') - 1]; ?></span>
    </div>
    <div class="pay-kpi">
        <span class="pay-kpi-label">Total histórico</span>
        <span class="pay-kpi-num"><?php echo $money($sum); ?></span>
        <span class="pay-kpi-sub"><?php echo $total; ?> <?php echo $total === 1 ? 'pago registrado' : 'pagos registrados'; ?></span>
    </div>
    <div class="pay-kpi">
        <span class="pay-kpi-label">Pago promedio</span>
        <span class="pay-kpi-num"><?php echo $money($avg); ?></span>
        <span class="pay-kpi-sub">por membresía</span>
    </div>
</div>

<!-- Filtro rápido por método de pago -->
<div class="member-stats" role="group" aria-label="Filtrar pagos por método">
    <button type="button" class="member-stat is-active" data-status-filter="all" aria-pressed="true">
        <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#i-payments"/></svg></span>
        <span class="member-stat-body">
            <span class="member-stat-num"><?php echo $total; ?></span>
            <span class="member-stat-label">Todos los pagos</span>
        </span>
    </button>
    <?php foreach ($methodText as $key => $label): ?>
        <button type="button" class="member-stat pay-method-<?php echo $key; ?>" data-status-filter="<?php echo $key; ?>" aria-pressed="false">
            <span class="member-stat-icon" aria-hidden="true"><svg><use href="/assets/img/icons.svg#<?php echo $methodIcon[$key]; ?>"/></svg></span>
            <span class="member-stat-body">
                <span class="member-stat-num"><?php echo $byMethod[$key]['n']; ?></span>
                <span class="member-stat-label"><?php echo $label; ?></span>
            </span>
            <span class="member-stat-pct"><?php echo $money($byMethod[$key]['sum']); ?></span>
        </button>
    <?php endforeach; ?>
</div>

<div class="table-card"><div class="table-scroll">
<table class="table member-table pay-table" data-searchable-table>
    <thead>
        <tr>
            <th>Miembro</th>
            <th>Membresía</th>
            <th>Fecha</th>
            <th>Método</th>
            <th class="num">Monto</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($payments)): ?>
            <tr>
                <td colspan="5" class="text-center">Todavía no hay pagos registrados. Registra el primero con «Registrar Pago».</td>
            </tr>
        <?php else: ?>
            <?php foreach ($payments as $payment): ?>
                <tr data-status="<?php echo htmlspecialchars($payment['payment_method']); ?>">
                    <td>
                        <div class="member-cell">
                            <span class="member-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials($payment['member_name'])); ?></span>
                            <span class="member-id">
                                <span class="member-name"><?php echo htmlspecialchars($payment['member_name']); ?></span>
                                <span class="member-email"><?php echo htmlspecialchars($payment['member_email']); ?></span>
                            </span>
                        </div>
                    </td>
                    <td><span class="spec-tag"><?php echo htmlspecialchars($payment['membership_type_name']); ?></span></td>
                    <td class="member-date"><time datetime="<?php echo htmlspecialchars($payment['payment_date']); ?>"><?php echo $fmtDate($payment['payment_date']); ?></time></td>
                    <td>
                        <span class="method-pill method-<?php echo htmlspecialchars($payment['payment_method']); ?>">
                            <svg aria-hidden="true"><use href="/assets/img/icons.svg#<?php echo $methodIcon[$payment['payment_method']] ?? 'i-dollar'; ?>"/></svg>
                            <?php echo htmlspecialchars($methodText[$payment['payment_method']] ?? $payment['payment_method']); ?>
                        </span>
                    </td>
                    <td class="num pay-amount"><?php echo $money($payment['amount']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="no-results" hidden>
                <td colspan="5" class="text-center">Ningún pago coincide con los filtros actuales.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
