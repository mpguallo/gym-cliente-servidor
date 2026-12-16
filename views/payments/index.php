<?php
/**
 * Vista: Pagos y Membresías · FitLife Treasury FinTech Hub
 *
 * Conectada al 100% con PostgreSQL (payments + members + membership_types).
 * Incluye curva real de recaudación, tarjeta Black Treasury, filtros por método,
 * vista Ledger/Tarjetas e inspector instantáneo de comprobante digital.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$methodText = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'];
$methodIcon = ['cash' => 'i-dollar', 'card' => 'i-payments', 'transfer' => 'i-arrow-up-right'];
$money = function ($n) { return '$' . number_format((float) $n, 2, ',', '.'); };

$total = count($payments);
$sum = 0.0;
$monthSum = 0.0;
$monthCount = 0;
$byMethod = [
    'cash'     => ['n' => 0, 'sum' => 0.0],
    'card'     => ['n' => 0, 'sum' => 0.0],
    'transfer' => ['n' => 0, 'sum' => 0.0],
];
$byMonth = [];
$byPlan = [];
$uniqueMembers = [];
$thisMonth = date('Y-m');

foreach ($payments as $p) {
    $amt = (float) ($p['amount'] ?? 0);
    $dt = (string) ($p['payment_date'] ?? '');
    $ym = substr($dt, 0, 7);
    $meth = (string) ($p['payment_method'] ?? 'cash');
    $plan = (string) ($p['membership_type_name'] ?? 'Membresía');

    $sum += $amt;
    if ($ym === $thisMonth) {
        $monthSum += $amt;
        $monthCount++;
    }
    if (isset($byMethod[$meth])) {
        $byMethod[$meth]['n']++;
        $byMethod[$meth]['sum'] += $amt;
    }
    if ($ym !== '') {
        $byMonth[$ym] = ($byMonth[$ym] ?? 0.0) + $amt;
    }
    if (!isset($byPlan[$plan])) {
        $byPlan[$plan] = ['n' => 0, 'sum' => 0.0];
    }
    $byPlan[$plan]['n']++;
    $byPlan[$plan]['sum'] += $amt;
    if (!empty($p['member_id'])) {
        $uniqueMembers[(int) $p['member_id']] = true;
    }
}

$avg = $total > 0 ? $sum / $total : 0.0;
$payersCount = count($uniqueMembers);

// Plan más rentable
$topPlanName = 'Sin datos';
$topPlanSum = 0.0;
foreach ($byPlan as $pName => $pData) {
    if ($pData['sum'] >= $topPlanSum) {
        $topPlanSum = $pData['sum'];
        $topPlanName = $pName;
    }
}

// Participación porcentual por método
$pctCash = $sum > 0 ? round(($byMethod['cash']['sum'] / $sum) * 100) : 0;
$pctCard = $sum > 0 ? round(($byMethod['card']['sum'] / $sum) * 100) : 0;
$pctTransfer = $sum > 0 ? max(0, 100 - $pctCash - $pctCard) : 0;

// Serie temporal mensual para curva SVG (últimos 6 meses con datos)
ksort($byMonth);
$chartSeries = array_slice($byMonth, -6, null, true);
if (empty($chartSeries)) {
    $chartSeries = [$thisMonth => 0.0];
}
$maxVal = max(1.0, max($chartSeries));
$chartPoints = [];
$chartLabels = [];
$cKeys = array_keys($chartSeries);
$cCount = count($cKeys);
$svgW = 540;
$svgH = 110;
$padX = 24;
$padTop = 18;
$padBot = 24;
$plotW = $svgW - $padX * 2;
$plotH = $svgH - $padTop - $padBot;

foreach ($cKeys as $idx => $ym) {
    $val = (float) $chartSeries[$ym];
    $x = $cCount > 1 ? ($padX + ($idx / ($cCount - 1)) * $plotW) : ($svgW / 2);
    $y = $padTop + $plotH - (($val / $maxVal) * ($plotH - 6));
    $mIdx = (int) substr($ym, 5, 2) - 1;
    $lbl = ($months[$mIdx] ?? $ym);
    $chartPoints[] = ['x' => round($x, 1), 'y' => round($y, 1), 'val' => $val, 'label' => ucfirst($lbl)];
}

// Construir ruta suave (Catmull/Bezier cuadrática)
$linePath = '';
$areaPath = '';
if (count($chartPoints) === 1) {
    $pt = $chartPoints[0];
    $linePath = "M {$padX},{$pt['y']} L " . ($svgW - $padX) . ",{$pt['y']}";
    $areaPath = $linePath . " L " . ($svgW - $padX) . "," . ($padTop + $plotH) . " L {$padX}," . ($padTop + $plotH) . " Z";
} else {
    $linePath = "M {$chartPoints[0]['x']},{$chartPoints[0]['y']}";
    for ($i = 1; $i < count($chartPoints); $i++) {
        $prev = $chartPoints[$i - 1];
        $curr = $chartPoints[$i];
        $cx = round(($prev['x'] + $curr['x']) / 2, 1);
        $linePath .= " C {$cx},{$prev['y']} {$cx},{$curr['y']} {$curr['x']},{$curr['y']}";
    }
    $first = $chartPoints[0];
    $last = $chartPoints[count($chartPoints) - 1];
    $baseY = $padTop + $plotH;
    $areaPath = $linePath . " L {$last['x']},{$baseY} L {$first['x']},{$baseY} Z";
}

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

$firstPay = !empty($payments) ? $payments[0] : null;
?>

<div class="pay-hub" data-pay-root>
    <!-- Encabezado Hero -->
    <header class="module-hero">
        <div class="module-hero-left">
            <span class="module-hero-icon" aria-hidden="true">
                <svg><use href="/assets/img/icons.svg?v=13#i-payments"/></svg>
            </span>
            <div>
                <h2 class="module-hero-title">
                    Pagos y <span>Membresías</span>
                    <span class="count-pill" data-pay-visible-count><?php echo $total; ?></span>
                </h2>
                <p class="module-hero-sub">Tesorería FitLife · Recaudación en vivo, métodos y comprobantes digitales</p>
            </div>
        </div>

        <div class="module-hero-right">
            <label class="search-box">
                <input type="search" class="search-input" placeholder="Buscar socio, plan o nota..." data-pay-search aria-label="Filtrar pagos">
                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-search"/></svg>
            </label>

            <div class="view-toggle" role="group" aria-label="Modo de vista">
                <button type="button" class="view-toggle-btn is-active" data-pay-view="ledger" aria-pressed="true">Ledger</button>
                <button type="button" class="view-toggle-btn" data-pay-view="cards" aria-pressed="false">Tarjetas</button>
            </div>

            <?php if (Auth::can('payment', 'create')): ?>
                <a href="/index.php?controller=payment&action=create" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-plus"/></svg>
                    </span>
                    Registrar Pago
                </a>
            <?php endif; ?>
        </div>
        <span class="module-hero-line" aria-hidden="true"></span>
    </header>

    <!-- Dock interactivo de filtros por método -->
    <section class="pay-method-dock" role="group" aria-label="Filtrar pagos por método">
        <button type="button" class="pay-method-btn is-active" data-pay-method="all" aria-pressed="true">
            <span class="pay-mb-left">
                <span class="pay-mb-ico" aria-hidden="true"><svg><use href="/assets/img/icons.svg?v=13#i-payments"/></svg></span>
                <span>
                    <span class="pay-mb-label">Todos los cobros</span>
                    <span class="pay-mb-count"><?php echo $total; ?></span>
                </span>
            </span>
            <span class="pay-mb-sum"><?php echo $money($sum); ?></span>
        </button>

        <?php foreach ($methodText as $mKey => $mLabel): ?>
            <button type="button" class="pay-method-btn" data-pay-method="<?php echo $e($mKey); ?>" aria-pressed="false">
                <span class="pay-mb-left">
                    <span class="pay-mb-ico is-<?php echo $e($mKey); ?>" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#<?php echo $e($methodIcon[$mKey]); ?>"/></svg>
                    </span>
                    <span>
                        <span class="pay-mb-label"><?php echo $e($mLabel); ?></span>
                        <span class="pay-mb-count"><?php echo $byMethod[$mKey]['n']; ?></span>
                    </span>
                </span>
                <span class="pay-mb-sum"><?php echo $money($byMethod[$mKey]['sum']); ?></span>
            </button>
        <?php endforeach; ?>
    </section>

    <!-- Workspace Inferior: Ledger / Tarjetas + Inspector de Comprobante en Vivo -->
    <section class="pay-workspace">
        <div class="pay-ledger-panel">
            <div class="pay-ledger-head">
                <h3 class="pay-ledger-title">Historial de Transacciones</h3>
                <span class="pay-ledger-hint">Haz clic en cualquier pago para ver su comprobante digital</span>
            </div>

            <!-- VISTA 1: LEDGER TABULAR -->
            <div data-pay-panel="ledger">
                <div class="table-scroll">
                    <table class="table member-table pay-table">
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
                                <?php foreach ($payments as $idx => $p): ?>
                                    <?php
                                    $pid = (int) $p['id'];
                                    $code = 'PAY-' . str_pad((string) $pid, 4, '0', STR_PAD_LEFT);
                                    $meth = (string) ($p['payment_method'] ?? 'cash');
                                    $methLbl = $methodText[$meth] ?? $meth;
                                    $dateFmt = $fmtDate($p['payment_date']);
                                    $amtFmt = $money($p['amount']);
                                    $note = trim((string) ($p['notes'] ?? ''));
                                    $searchBlob = strtolower($p['member_name'] . ' ' . $p['member_email'] . ' ' . $p['membership_type_name'] . ' ' . $methLbl . ' ' . $note . ' ' . $code);
                                    ?>
                                    <tr data-pay-row
                                        class="<?php echo $idx === 0 ? 'is-selected' : ''; ?>"
                                        data-pay-id="<?php echo $pid; ?>"
                                        data-method="<?php echo $e($meth); ?>"
                                        data-search="<?php echo $e($searchBlob); ?>"
                                        data-tx-code="<?php echo $e($code); ?>"
                                        data-tx-amount="<?php echo $e($amtFmt); ?>"
                                        data-tx-member="<?php echo $e($p['member_name']); ?>"
                                        data-tx-email="<?php echo $e($p['member_email']); ?>"
                                        data-tx-plan="<?php echo $e($p['membership_type_name']); ?>"
                                        data-tx-date="<?php echo $e($dateFmt); ?>"
                                        data-tx-method="<?php echo $e($methLbl); ?>"
                                        data-tx-note="<?php echo $e($note); ?>">
                                        <td>
                                            <div class="member-cell">
                                                <span class="member-avatar" aria-hidden="true"><?php echo $e($initials($p['member_name'])); ?></span>
                                                <span class="member-id">
                                                    <span class="member-name"><?php echo $e($p['member_name']); ?></span>
                                                    <span class="member-email"><?php echo $e($p['member_email']); ?></span>
                                                </span>
                                            </div>
                                        </td>
                                        <td><span class="spec-tag"><?php echo $e($p['membership_type_name']); ?></span></td>
                                        <td class="member-date"><time datetime="<?php echo $e($p['payment_date']); ?>"><?php echo $e($dateFmt); ?></time></td>
                                        <td>
                                            <span class="method-pill method-<?php echo $e($meth); ?>">
                                                <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#<?php echo $e($methodIcon[$meth] ?? 'i-dollar'); ?>"/></svg>
                                                <?php echo $e($methLbl); ?>
                                            </span>
                                        </td>
                                        <td class="num pay-amount"><?php echo $e($amtFmt); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="no-results" data-pay-ledger-empty hidden>
                                    <td colspan="5" class="text-center">Ningún pago coincide con los filtros actuales.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VISTA 2: TARJETAS DE TRANSACCIÓN -->
            <div data-pay-panel="cards" hidden>
                <?php if (empty($payments)): ?>
                    <div class="cards-empty">Todavía no hay pagos registrados.</div>
                <?php else: ?>
                    <div class="pay-cards-grid">
                        <?php foreach ($payments as $idx => $p): ?>
                            <?php
                            $pid = (int) $p['id'];
                            $code = 'PAY-' . str_pad((string) $pid, 4, '0', STR_PAD_LEFT);
                            $meth = (string) ($p['payment_method'] ?? 'cash');
                            $methLbl = $methodText[$meth] ?? $meth;
                            $dateFmt = $fmtDate($p['payment_date']);
                            $amtFmt = $money($p['amount']);
                            $note = trim((string) ($p['notes'] ?? ''));
                            $searchBlob = strtolower($p['member_name'] . ' ' . $p['member_email'] . ' ' . $p['membership_type_name'] . ' ' . $methLbl . ' ' . $note . ' ' . $code);
                            ?>
                            <article class="pay-tx-card<?php echo $idx === 0 ? ' is-selected' : ''; ?>"
                                     data-pay-card
                                     data-pay-id="<?php echo $pid; ?>"
                                     data-method="<?php echo $e($meth); ?>"
                                     data-search="<?php echo $e($searchBlob); ?>"
                                     data-tx-code="<?php echo $e($code); ?>"
                                     data-tx-amount="<?php echo $e($amtFmt); ?>"
                                     data-tx-member="<?php echo $e($p['member_name']); ?>"
                                     data-tx-email="<?php echo $e($p['member_email']); ?>"
                                     data-tx-plan="<?php echo $e($p['membership_type_name']); ?>"
                                     data-tx-date="<?php echo $e($dateFmt); ?>"
                                     data-tx-method="<?php echo $e($methLbl); ?>"
                                     data-tx-note="<?php echo $e($note); ?>">
                                <div class="pay-tx-top">
                                    <div class="member-cell">
                                        <span class="member-avatar" aria-hidden="true"><?php echo $e($initials($p['member_name'])); ?></span>
                                        <span class="member-id">
                                            <span class="member-name"><?php echo $e($p['member_name']); ?></span>
                                            <span class="member-email"><?php echo $e($code); ?></span>
                                        </span>
                                    </div>
                                    <span class="pay-tx-amt"><?php echo $e($amtFmt); ?></span>
                                </div>

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                    <span class="spec-tag"><?php echo $e($p['membership_type_name']); ?></span>
                                    <span class="method-pill method-<?php echo $e($meth); ?>">
                                        <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#<?php echo $e($methodIcon[$meth] ?? 'i-dollar'); ?>"/></svg>
                                        <?php echo $e($methLbl); ?>
                                    </span>
                                </div>

                                <div class="pay-tx-foot">
                                    <span><?php echo $e($dateFmt); ?></span>
                                    <span><?php echo $note !== '' ? $e($note) : 'Membresía confirmada'; ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="cards-empty" data-pay-cards-empty hidden>Ningún pago coincide con los filtros actuales.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Inspector Lateral de Comprobante Digital en Vivo -->
        <aside class="pay-ticket" aria-label="Comprobante digital del pago seleccionado">
            <div class="pay-ticket-head">
                <span class="pass-brand">
                    <img src="/assets/img/logo.svg" alt="" width="22" height="22">
                    Comprobante Digital
                </span>
                <span class="pay-ticket-id" data-tk-code>
                    <?php echo $firstPay ? 'PAY-' . str_pad((string) (int) $firstPay['id'], 4, '0', STR_PAD_LEFT) : 'PAY-0000'; ?>
                </span>
            </div>

            <div class="pay-ticket-hero">
                <span class="pay-ticket-k">Monto Liquidado</span>
                <span class="pay-ticket-amount" data-tk-amount>
                    <?php echo $firstPay ? $money($firstPay['amount']) : '$0,00'; ?>
                </span>
                <span class="pay-ticket-status">● Pago verificado</span>
            </div>

            <dl class="receipt-lines">
                <div><dt>Socio</dt><dd data-tk-member><?php echo $firstPay ? $e($firstPay['member_name']) : '—'; ?></dd></div>
                <div><dt>Correo</dt><dd data-tk-email style="font-size:12px;color:var(--ink-2);"><?php echo $firstPay ? $e($firstPay['member_email']) : '—'; ?></dd></div>
                <div><dt>Membresía</dt><dd data-tk-plan><?php echo $firstPay ? $e($firstPay['membership_type_name']) : '—'; ?></dd></div>
                <div><dt>Fecha</dt><dd data-tk-date><?php echo $firstPay ? $e($fmtDate($firstPay['payment_date'])) : '—'; ?></dd></div>
                <div><dt>Método</dt><dd data-tk-method><?php echo $firstPay ? $e($methodText[$firstPay['payment_method']] ?? $firstPay['payment_method']) : '—'; ?></dd></div>
            </dl>

            <p class="pay-ticket-note" data-tk-note>
                <?php
                $firstNote = $firstPay ? trim((string) ($firstPay['notes'] ?? '')) : '';
                echo $firstNote !== '' ? $e($firstNote) : 'Sin observaciones adicionales registradas.';
                ?>
            </p>

            <div class="pass-barcode" aria-hidden="true">
                <?php for ($b = 0; $b < 28; $b++): ?><span></span><?php endfor; ?>
            </div>

            <div class="pay-ticket-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-pay-print>Imprimir Ticket</button>
                <?php if (Auth::can('payment', 'create')): ?>
                    <a href="/index.php?controller=payment&action=create" class="btn btn-primary btn-sm">+ Nuevo Cobro</a>
                <?php endif; ?>
            </div>
        </aside>
    </section>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
