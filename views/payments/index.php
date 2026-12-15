<?php
/**
 * Vista: Lista de Pagos
 * 
 * CLIENTE: Muestra los pagos recibidos del SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <h2>Pagos <span class="count-pill"><?php echo count($payments); ?></span></h2>
        <p class="page-subtitle">Historial de cobros y membresías registradas</p>
    </div>
    <div class="page-toolbar">
        <label class="search-box">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-search"/></svg>
            <input type="search" class="search-input" placeholder="Buscar pago o miembro..." data-table-search aria-label="Filtrar pagos">
        </label>
        <a href="/index.php?controller=payment&action=create" class="btn btn-primary">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
            Registrar Pago
        </a>
    </div>
</div>

<div class="table-card"><div class="table-scroll">
<table class="table" data-searchable-table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Miembro</th>
            <th>Email</th>
            <th>Tipo Membresía</th>
            <th>Monto</th>
            <th>Fecha Pago</th>
            <th>Método</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($payments)): ?>
            <tr>
                <td colspan="7" class="text-center">No hay pagos registrados</td>
            </tr>
        <?php else: ?>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><?php echo htmlspecialchars($payment['id']); ?></td>
                    <td><?php echo htmlspecialchars($payment['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($payment['member_email']); ?></td>
                    <td><?php echo htmlspecialchars($payment['membership_type_name']); ?></td>
                    <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                    <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
</div></div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>




