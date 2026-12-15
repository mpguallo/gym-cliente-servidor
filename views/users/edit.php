<?php
/**
 * Vista: Editar Usuario (solo administrador)
 *
 * CLIENTE: Formulario que envía los datos al SERVIDOR por POST. La contraseña viaja solo en
 * esa petición; el SERVIDOR la guarda como hash y nunca la devuelve.
 */
require_once __DIR__ . '/../layouts/header.php';

$val = function ($f) use ($user) { return (isset($_POST[$f]) && is_string($_POST[$f])) ? $_POST[$f] : ($user[$f] ?? ''); };
$isSelf = (int) $user['id'] === (int) $currentId;
$roleVal = $val('role');
$statusVal = $val('status');
?>

<div class="page-header">
    <div class="page-header-left">
        <a class="back-link" href="/index.php?controller=user&action=index">← Volver a Usuarios</a>
        <h2>Editar Usuario</h2>
        <p class="page-subtitle">Cambia los datos, el rol o la contraseña de <?php echo htmlspecialchars($user['name']); ?></p>
    </div>
</div>

<div class="member-form-layout">
    <form method="POST" action="/index.php?controller=user&action=update" class="form form-wide" autocomplete="off">
        <input type="hidden" name="id" value="<?php echo (int) $user['id']; ?>">

        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nombre *</label>
                <input type="text" id="name" name="name" required maxlength="100"
                       value="<?php echo htmlspecialchars($val('name')); ?>"
                       class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
                <?php if (isset($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['name']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico *</label>
                <input type="email" id="email" name="email" required maxlength="100"
                       value="<?php echo htmlspecialchars($val('email')); ?>"
                       class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['email']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group form-span-2">
                <label for="password">Nueva contraseña <span class="field-hint">(déjala vacía para no cambiarla)</span></label>
                <input type="password" id="password" name="password" maxlength="72" autocomplete="new-password"
                       placeholder="Mínimo 8 caracteres, con letras y números"
                       class="<?php echo isset($errors['password']) ? 'error' : ''; ?>">
                <?php if (isset($errors['password'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['password']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="role">Rol *</label>
                <select id="role" name="role" required data-role-select <?php echo $isSelf ? 'disabled' : ''; ?>
                        class="<?php echo isset($errors['role']) ? 'error' : ''; ?>">
                    <option value="receptionist" <?php echo $roleVal === 'receptionist' ? 'selected' : ''; ?>>Recepcionista</option>
                    <option value="admin" <?php echo $roleVal === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                </select>
                <?php if (isset($errors['role'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['role']); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Estado *</label>
                <select id="status" name="status" required <?php echo $isSelf ? 'disabled' : ''; ?>
                        class="<?php echo isset($errors['status']) ? 'error' : ''; ?>">
                    <option value="active" <?php echo $statusVal === 'active' ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactive" <?php echo $statusVal === 'inactive' ? 'selected' : ''; ?>>Inactivo</option>
                </select>
                <?php if (isset($errors['status'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors['status']); ?></span>
                <?php endif; ?>
            </div>
                <?php if ($isSelf): ?>
                    <input type="hidden" name="role" value="admin">
                    <input type="hidden" name="status" value="active">
                <?php endif; ?>
            <?php if ($isSelf): ?>
                <p class="field-note form-span-2">Esta es tu cuenta: no puedes quitarte el rol de administrador ni desactivarla.</p>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
            <a href="/index.php?controller=user&action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <aside class="member-pass" aria-label="Permisos del rol">
        <div class="pass-top">
            <span class="pass-brand">
                <img src="/assets/img/logo.svg" alt="" width="24" height="24">
                Permisos del rol
            </span>
        </div>

        <div class="role-desc" data-role-desc="admin" <?php echo $roleVal === 'admin' ? '' : 'hidden'; ?>>
            <h3>Administrador</h3>
            <ul>
                <li>Crea, edita y elimina en todos los módulos</li>
                <li>Gestiona los usuarios y sus roles</li>
                <li>Administra catálogos: clases, instructores, servicios, productos, rutinas y dietas</li>
            </ul>
        </div>
        <div class="role-desc" data-role-desc="receptionist" <?php echo $roleVal === 'receptionist' ? '' : 'hidden'; ?>>
            <h3>Recepcionista</h3>
            <ul>
                <li>Registra y edita miembros, pagos, accesos y casilleros</li>
                <li>Solo consulta clases, instructores, servicios, productos, rutinas y dietas</li>
                <li>No elimina registros ni gestiona usuarios</li>
            </ul>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
