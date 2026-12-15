<?php
/**
 * Vista: Crear Instructor
 *
 * CLIENTE: Formulario que captura datos y los envía al SERVIDOR por POST.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Instructor</h2>

<form method="POST" action="/index.php?controller=instructor&action=store" class="form">
    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100"
               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required maxlength="100"
               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
               class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
        <?php if (isset($errors['email'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['email']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="phone">Teléfono</label>
        <input type="tel" id="phone" name="phone" maxlength="20"
               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
               class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
        <?php if (isset($errors['phone'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['phone']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="specialization">Especialidad</label>
        <input type="text" id="specialization" name="specialization" maxlength="100"
               placeholder="Ej: Yoga, CrossFit, Pilates"
               value="<?php echo htmlspecialchars($_POST['specialization'] ?? ''); ?>"
               class="<?php echo isset($errors['specialization']) ? 'error' : ''; ?>">
        <?php if (isset($errors['specialization'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['specialization']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="hire_date">Fecha de Contratación *</label>
        <input type="date" id="hire_date" name="hire_date" required
               value="<?php echo htmlspecialchars($_POST['hire_date'] ?? date('Y-m-d')); ?>"
               class="<?php echo isset($errors['hire_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['hire_date'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['hire_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar</button>
        <a href="/index.php?controller=instructor&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
