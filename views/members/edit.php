<?php
/**
 * Vista: Editar Miembro + Vista previa en vivo del Pase Digital FitLife
 */

require_once __DIR__ . '/../layouts/header.php';

$statusLabel = ['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspendido'][$member['status']] ?? 'Activo';
$statusBadge = ['active' => 'success', 'inactive' => 'inactive', 'suspended' => 'suspended'][$member['status']] ?? 'success';
$parts = preg_split('/\s+/u', trim((string) $member['name']));
$init = '';
foreach (array_slice($parts, 0, 2) as $p) {
    if ($p !== '') {
        $init .= function_exists('mb_substr') ? mb_strtoupper(mb_substr($p, 0, 1)) : strtoupper(substr($p, 0, 1));
    }
}
?>

<div class="page-header">
    <div class="page-header-left">
        <a class="back-link" href="/index.php?controller=member&action=index">← Volver a Miembros</a>
        <h2>Editar Miembro</h2>
        <p class="page-subtitle">Actualiza los datos de contacto o estado de <?php echo htmlspecialchars($member['name']); ?></p>
    </div>
</div>

<div class="member-form-layout" data-member-pass-form>
    <form method="POST" action="/index.php?controller=member&action=update" class="form form-wide">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($member['id']); ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nombre completo *</label>
                <input type="text" id="name" name="name" required
                       value="<?php echo htmlspecialchars($member['name']); ?>"
                       class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
                <?php if (isset($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico *</label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($member['email']); ?>"
                       class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['email']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Teléfono</label>
                <input type="tel" id="phone" name="phone"
                       value="<?php echo htmlspecialchars($member['phone'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="registration_date">Fecha de inscripción *</label>
                <input type="date" id="registration_date" name="registration_date" required
                       value="<?php echo htmlspecialchars($member['registration_date']); ?>"
                       class="<?php echo isset($errors['registration_date']) ? 'error' : ''; ?>">
                <?php if (isset($errors['registration_date'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['registration_date']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group form-span-2">
                <label for="status">Estado de membresía *</label>
                <select id="status" name="status" required>
                    <option value="active" <?php echo $member['status'] === 'active' ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactive" <?php echo $member['status'] === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                    <option value="suspended" <?php echo $member['status'] === 'suspended' ? 'selected' : ''; ?>>Suspendido</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Miembro</button>
            <a href="/index.php?controller=member&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <!-- Pase Digital FitLife (vista previa en vivo) -->
    <aside class="member-pass" aria-label="Vista previa del pase digital">
        <div class="pass-top">
            <span class="pass-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                SOCIO #<?php echo str_pad((string) (int) $member['id'], 3, '0', STR_PAD_LEFT); ?>
            </span>
            <span class="badge badge-<?php echo $statusBadge; ?>" data-pass-badge><?php echo $statusLabel; ?></span>
        </div>

        <div class="pass-identity">
            <span class="pass-avatar" data-pass-avatar aria-hidden="true"><?php echo htmlspecialchars($init ?: 'M'); ?></span>
            <div class="member-id">
                <span class="pass-name" data-pass-name><?php echo htmlspecialchars($member['name']); ?></span>
                <span class="pass-email" data-pass-email><?php echo htmlspecialchars($member['email']); ?></span>
            </div>
        </div>

        <div class="pass-details">
            <div>
                <span class="member-meta-lbl">Teléfono</span>
                <span class="member-meta-val member-phone" data-pass-phone><?php echo htmlspecialchars($member['phone'] ?: '—'); ?></span>
            </div>
            <div>
                <span class="member-meta-lbl">Ingreso</span>
                <span class="member-meta-val" data-pass-date><?php echo htmlspecialchars($member['registration_date']); ?></span>
            </div>
        </div>

        <div class="pass-barcode" aria-hidden="true">
            <?php for ($b = 0; $b < 28; $b++): ?><span></span><?php endfor; ?>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
