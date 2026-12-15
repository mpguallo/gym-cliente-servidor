<?php
/**
 * Vista: Editar Instructor + vista previa en vivo de la tarjeta de coach
 *
 * CLIENTE: Formulario que captura datos y los envía al SERVIDOR por POST.
 * Si la validación falla, se conservan los valores que el usuario acaba de escribir.
 */

require_once __DIR__ . '/../layouts/header.php';

$value = function ($field) use ($instructor) {
    return $_POST[$field] ?? ($instructor[$field] ?? '');
};
$currentStatus = $value('status');
$statusLabel = ['active' => 'Activo', 'inactive' => 'Inactivo'][$currentStatus] ?? 'Activo';
$statusBadge = $currentStatus === 'inactive' ? 'inactive' : 'success';

$initials = function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name));
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    $pick = function ($w) {
        if ($w === '') { return ''; }
        return function_exists('mb_substr') ? mb_strtoupper(mb_substr($w, 0, 1)) : strtoupper(substr($w, 0, 1));
    };
    $res = $pick($first) . $pick($last);
    return $res !== '' ? $res : 'IN';
};
$nameVal = $value('name');
$specVal = $value('specialization');
?>

<div class="page-header">
    <div class="page-header-left">
        <a class="back-link" href="/index.php?controller=instructor&action=index">← Volver a Instructores</a>
        <h2>Editar Instructor</h2>
        <p class="page-subtitle">Actualiza los datos o la disponibilidad de <?php echo htmlspecialchars($instructor['name']); ?></p>
    </div>
</div>

<div class="member-form-layout" data-member-pass-form>
    <form method="POST" action="/index.php?controller=instructor&action=update" class="form form-wide">
        <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nombre completo *</label>
                <input type="text" id="name" name="name" required maxlength="100"
                       value="<?php echo htmlspecialchars($value('name')); ?>"
                       class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
                <?php if (isset($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico *</label>
                <input type="email" id="email" name="email" required maxlength="100"
                       value="<?php echo htmlspecialchars($value('email')); ?>"
                       class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['email']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Teléfono</label>
                <input type="tel" id="phone" name="phone" maxlength="20"
                       value="<?php echo htmlspecialchars($value('phone')); ?>"
                       class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
                <?php if (isset($errors['phone'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['phone']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="hire_date">Fecha de contratación *</label>
                <input type="date" id="hire_date" name="hire_date" required
                       value="<?php echo htmlspecialchars($value('hire_date')); ?>"
                       class="<?php echo isset($errors['hire_date']) ? 'error' : ''; ?>">
                <?php if (isset($errors['hire_date'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['hire_date']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group form-span-2">
                <label for="specialization">Especialidad</label>
                <input type="text" id="specialization" name="specialization" maxlength="100"
                       placeholder="Ej: Yoga, CrossFit, Pilates"
                       value="<?php echo htmlspecialchars($specVal); ?>"
                       class="<?php echo isset($errors['specialization']) ? 'error' : ''; ?>">
                <?php if (isset($errors['specialization'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['specialization']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group form-span-2">
                <label for="status">Estado *</label>
                <select id="status" name="status" required
                        class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
                    <option value="active" <?php echo $currentStatus === 'active' ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactive" <?php echo $currentStatus === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                </select>
                <?php if (isset($errors['status'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Instructor</button>
            <a href="/index.php?controller=instructor&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <!-- Tarjeta de coach (vista previa en vivo, se actualiza en el navegador) -->
    <aside class="member-pass" aria-label="Vista previa de la tarjeta del instructor">
        <div class="pass-top">
            <span class="pass-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                <?php echo 'COACH #' . str_pad((string) (int) $instructor['id'], 3, '0', STR_PAD_LEFT); ?>
            </span>
            <span class="badge badge-<?php echo $statusBadge; ?>" data-pass-badge><?php echo $statusLabel; ?></span>
        </div>

        <div class="pass-identity">
            <span class="pass-avatar" data-pass-avatar data-default="IN" aria-hidden="true"><?php echo htmlspecialchars($nameVal !== '' ? $initials($nameVal) : 'IN'); ?></span>
            <div class="member-id">
                <span class="pass-name" data-pass-name data-default="Nuevo Instructor"><?php echo htmlspecialchars($nameVal !== '' ? $nameVal : 'Nuevo Instructor'); ?></span>
                <span class="pass-email" data-pass-email data-default="coach@email.com"><?php echo htmlspecialchars($value('email') !== '' ? $value('email') : 'coach@email.com'); ?></span>
            </div>
        </div>

        <div class="spec-row">
            <span class="spec-tag <?php echo $specVal === '' ? 'is-empty' : ''; ?>" data-pass-spec data-pass-spec-empty="Sin especialidad"><?php echo htmlspecialchars($specVal !== '' ? $specVal : 'Sin especialidad'); ?></span>
        </div>

        <div class="pass-details">
            <div>
                <span class="member-meta-lbl">Teléfono</span>
                <span class="member-meta-val member-phone" data-pass-phone><?php echo htmlspecialchars($value('phone') !== '' ? $value('phone') : '—'); ?></span>
            </div>
            <div>
                <span class="member-meta-lbl">Contratación</span>
                <span class="member-meta-val" data-pass-date><?php echo htmlspecialchars($value('hire_date')); ?></span>
            </div>
        </div>

        <div class="pass-barcode" aria-hidden="true">
            <?php for ($b = 0; $b < 28; $b++): ?><span></span><?php endfor; ?>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
