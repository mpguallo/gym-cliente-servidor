<?php
/**
 * Vista: Crear Miembro + Vista previa en vivo del Pase Digital FitLife
 */

require_once __DIR__ . '/../layouts/header.php';

$nameVal = $_POST['name'] ?? '';
$emailVal = $_POST['email'] ?? '';
$phoneVal = $_POST['phone'] ?? '';
$dateVal = $_POST['registration_date'] ?? date('Y-m-d');
?>

<div class="page-header">
    <div class="page-header-left">
        <a class="back-link" href="/index.php?controller=member&action=index">← Volver a Miembros</a>
        <h2>Nuevo Miembro</h2>
        <p class="page-subtitle">Registra un nuevo socio y previsualiza su pase digital FitLife</p>
    </div>
</div>

<div class="member-form-layout" data-member-pass-form>
    <form method="POST" action="/index.php?controller=member&action=store" class="form form-wide">
        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nombre completo *</label>
                <input type="text" id="name" name="name" required placeholder="Ej: Sofía Ramírez"
                       value="<?php echo htmlspecialchars($nameVal); ?>"
                       class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
                <?php if (isset($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico *</label>
                <input type="email" id="email" name="email" required placeholder="socio@email.com"
                       value="<?php echo htmlspecialchars($emailVal); ?>"
                       class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['email']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Teléfono</label>
                <input type="tel" id="phone" name="phone" placeholder="0987654321"
                       value="<?php echo htmlspecialchars($phoneVal); ?>">
            </div>

            <div class="form-group">
                <label for="registration_date">Fecha de inscripción *</label>
                <input type="date" id="registration_date" name="registration_date" required
                       value="<?php echo htmlspecialchars($dateVal); ?>"
                       class="<?php echo isset($errors['registration_date']) ? 'error' : ''; ?>">
                <?php if (isset($errors['registration_date'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['registration_date']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Guardar Miembro</button>
            <a href="/index.php?controller=member&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <!-- Pase Digital FitLife (vista previa en vivo) -->
    <aside class="member-pass" aria-label="Vista previa del pase digital">
        <div class="pass-top">
            <span class="pass-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                FitLife Pass
            </span>
            <span class="badge badge-success" data-pass-badge>Activo</span>
        </div>

        <div class="pass-identity">
            <span class="pass-avatar" data-pass-avatar aria-hidden="true">NM</span>
            <div class="member-id">
                <span class="pass-name" data-pass-name><?php echo htmlspecialchars($nameVal ?: 'Nuevo Socio'); ?></span>
                <span class="pass-email" data-pass-email><?php echo htmlspecialchars($emailVal ?: 'socio@email.com'); ?></span>
            </div>
        </div>

        <div class="pass-details">
            <div>
                <span class="member-meta-lbl">Teléfono</span>
                <span class="member-meta-val member-phone" data-pass-phone><?php echo htmlspecialchars($phoneVal ?: '—'); ?></span>
            </div>
            <div>
                <span class="member-meta-lbl">Ingreso</span>
                <span class="member-meta-val" data-pass-date><?php echo htmlspecialchars($dateVal); ?></span>
            </div>
        </div>

        <div class="pass-barcode" aria-hidden="true">
            <?php for ($b = 0; $b < 28; $b++): ?><span></span><?php endfor; ?>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
