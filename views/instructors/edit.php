<?php
/**
 * Vista: Editar Instructor
 *
 * CLIENTE: Formulario que muestra datos del SERVIDOR y permite editarlos.
 * Si la validación falla, se conservan los valores que el usuario acaba de escribir.
 */

require_once __DIR__ . '/../layouts/header.php';

// Tras un error de validación se muestran los datos enviados; si no, los de la base de datos
$value = function ($field) use ($instructor) {
    return $_POST[$field] ?? ($instructor[$field] ?? '');
};
$currentStatus = $value('status');
?>

<h2>Editar Instructor</h2>

<form method="POST" action="/index.php?controller=instructor&action=update" class="form">
    <input type="hidden" name="id" value="<?php echo (int) $instructor['id']; ?>">

    <div class="form-group">
        <label for="name">Nombre *</label>
        <input type="text" id="name" name="name" required maxlength="100"
               value="<?php echo htmlspecialchars($value('name')); ?>"
               class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
        <?php if (isset($errors['name'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="email">Email *</label>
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
        <label for="specialization">Especialidad</label>
        <input type="text" id="specialization" name="specialization" maxlength="100"
               value="<?php echo htmlspecialchars($value('specialization')); ?>"
               class="<?php echo isset($errors['specialization']) ? 'error' : ''; ?>">
        <?php if (isset($errors['specialization'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['specialization']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="hire_date">Fecha de Contratación *</label>
        <input type="date" id="hire_date" name="hire_date" required
               value="<?php echo htmlspecialchars($value('hire_date')); ?>"
               class="<?php echo isset($errors['hire_date']) ? 'error' : ''; ?>">
        <?php if (isset($errors['hire_date'])): ?>
            <span class="error-message"><?php echo htmlspecialchars($errors['hire_date']); ?></span>
        <?php endif; ?>
    </div>

    <div class="form-group">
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

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar</button>
        <a href="/index.php?controller=instructor&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
