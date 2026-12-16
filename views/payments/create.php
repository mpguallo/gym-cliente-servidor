<?php
/**
 * Vista: Registrar Pago + Comprobante FitLife en Vivo
 *
 * CLIENTE: Formulario que captura el pago y lo envía al SERVIDOR por POST.
 * El recibo de la derecha se actualiza en tiempo real mientras se llena el formulario.
 */

require_once __DIR__ . '/../layouts/header.php';

$postMethod = $_POST['payment_method'] ?? 'cash';
?>

<header class="module-hero">
    <div class="module-hero-left">
        <span class="module-hero-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#i-payments"/></svg>
        </span>
        <div>
            <a class="back-link" href="/index.php?controller=payment&action=index">← Volver a Pagos</a>
            <h2 class="module-hero-title">Registrar <span>Pago</span></h2>
            <p class="module-hero-sub">Cobra una membresía y verifica el comprobante digital antes de guardar</p>
        </div>
    </div>
    <span class="module-hero-line" aria-hidden="true"></span>
</header>

<div class="member-form-layout" data-receipt-form>
    <form method="POST" action="/index.php?controller=payment&action=store" class="form form-wide">
        <div class="form-grid">
            <div class="form-group form-span-2">
                <label for="member_id">Miembro *</label>
                <select id="member_id" name="member_id" required
                        class="<?php echo isset($errors['member_id']) ? 'error' : ''; ?>">
                    <option value="">Seleccione un miembro</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?php echo (int) $member['id']; ?>" data-name="<?php echo htmlspecialchars($member['name']); ?>"
                                <?php echo (isset($_POST['member_id']) && $_POST['member_id'] == $member['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($member['name'] . ' - ' . $member['email']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['member_id'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['member_id']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="membership_type_id">Tipo de membresía *</label>
                <select id="membership_type_id" name="membership_type_id" required
                        class="<?php echo isset($errors['membership_type_id']) ? 'error' : ''; ?>">
                    <option value="">Seleccione un tipo</option>
                    <?php foreach ($membershipTypes as $type): ?>
                        <option value="<?php echo (int) $type['id']; ?>"
                                data-price="<?php echo htmlspecialchars((string) $type['price']); ?>"
                                data-name="<?php echo htmlspecialchars($type['name']); ?>"
                                <?php echo (isset($_POST['membership_type_id']) && $_POST['membership_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['name'] . ' - $' . number_format($type['price'], 2)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['membership_type_id'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['membership_type_id']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="amount">Monto (USD) *</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0" required placeholder="0.00"
                       value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>"
                       class="<?php echo isset($errors['amount']) ? 'error' : ''; ?>">
                <?php if (isset($errors['amount'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['amount']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="payment_date">Fecha de pago *</label>
                <input type="date" id="payment_date" name="payment_date" required
                       value="<?php echo htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')); ?>"
                       class="<?php echo isset($errors['payment_date']) ? 'error' : ''; ?>">
                <?php if (isset($errors['payment_date'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['payment_date']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="payment_method">Método de pago *</label>
                <select id="payment_method" name="payment_method" required style="display:none;">
                    <option value="cash" <?php echo $postMethod === 'cash' ? 'selected' : ''; ?>>Efectivo</option>
                    <option value="card" <?php echo $postMethod === 'card' ? 'selected' : ''; ?>>Tarjeta</option>
                    <option value="transfer" <?php echo $postMethod === 'transfer' ? 'selected' : ''; ?>>Transferencia</option>
                </select>
                <div class="pay-method-picker" role="group" aria-label="Elegir método de pago">
                    <button type="button" class="pay-pick-card<?php echo $postMethod === 'cash' ? ' is-active' : ''; ?>" data-pay-pick="cash">
                        <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-dollar"/></svg>
                        Efectivo
                    </button>
                    <button type="button" class="pay-pick-card<?php echo $postMethod === 'card' ? ' is-active' : ''; ?>" data-pay-pick="card">
                        <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-payments"/></svg>
                        Tarjeta
                    </button>
                    <button type="button" class="pay-pick-card<?php echo $postMethod === 'transfer' ? ' is-active' : ''; ?>" data-pay-pick="transfer">
                        <svg aria-hidden="true"><use href="/assets/img/icons.svg?v=13#i-arrow-up-right"/></svg>
                        Transferencia
                    </button>
                </div>
            </div>

            <div class="form-group form-span-2">
                <label for="notes">Notas</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Opcional: referencia de la transferencia, descuento, etc."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Confirmar y Registrar Pago</button>
            <a href="/index.php?controller=payment&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <!-- Comprobante en vivo -->
    <aside class="pay-ticket" aria-label="Vista previa del recibo">
        <div class="pay-ticket-head">
            <span class="pass-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                Recibo FitLife
            </span>
            <span class="badge badge-inactive">Por registrar</span>
        </div>

        <div class="pay-ticket-hero">
            <span class="pay-ticket-k">Total a cobrar</span>
            <span class="pay-ticket-amount" data-rc-amount>$0,00</span>
            <span class="pay-ticket-status" style="color:var(--ink-3);">Vista previa en vivo</span>
        </div>

        <dl class="receipt-lines">
            <div><dt>Miembro</dt><dd data-rc-member>Sin seleccionar</dd></div>
            <div><dt>Membresía</dt><dd data-rc-type>Sin seleccionar</dd></div>
            <div><dt>Fecha</dt><dd data-rc-date>—</dd></div>
            <div><dt>Método</dt><dd data-rc-method>Efectivo</dd></div>
        </dl>

        <div class="pass-barcode" aria-hidden="true">
            <?php for ($b = 0; $b < 28; $b++): ?><span></span><?php endfor; ?>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
