<?php
/**
 * Vista genérica: formulario de creación / edición
 *
 * CLIENTE: Captura los datos y los envía al SERVIDOR por POST.
 * Los errores de validación los calcula el SERVIDOR y se muestran aquí.
 */

require_once __DIR__ . '/../layouts/header.php';

$route = $module['route'];
$action = $isEdit ? 'update' : 'store';

/** Valor del campo ya formateado para el input HTML. */
$inputValue = function (array $field) use ($row) {
    $value = $row[$field['name']] ?? '';
    if ($value === null) {
        return '';
    }
    if ($field['type'] === 'datetime-local' && $value !== '') {
        return date('Y-m-d\TH:i', strtotime($value));
    }
    if ($field['type'] === 'time' && $value !== '') {
        return substr($value, 0, 5);
    }
    return $value;
};
?>

<h2><?php echo $isEdit ? 'Editar' : 'Nuevo'; ?>: <?php echo htmlspecialchars($module['singular']); ?></h2>

<form method="POST" action="/index.php?controller=<?php echo $route; ?>&action=<?php echo $action; ?>" class="form">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
    <?php endif; ?>

    <?php foreach ($module['fields'] as $field): ?>
        <?php
        $name = $field['name'];
        $required = !empty($field['required']);
        $value = $inputValue($field);
        $hasError = isset($errors[$name]);
        ?>
        <div class="form-group">
            <label for="<?php echo $name; ?>"><?php echo htmlspecialchars($field['label']); ?><?php echo $required ? ' *' : ''; ?></label>

            <?php if ($field['type'] === 'select'): ?>
                <?php $options = isset($field['ref']) ? $module['refOptions'][$name] : $field['options']; ?>
                <select id="<?php echo $name; ?>" name="<?php echo $name; ?>" <?php echo $required ? 'required' : ''; ?>
                        class="<?php echo $hasError ? 'error' : ''; ?>">
                    <option value=""><?php echo $required ? 'Seleccione...' : '— Ninguno —'; ?></option>
                    <?php foreach ($options as $optValue => $optLabel): ?>
                        <option value="<?php echo htmlspecialchars((string) $optValue); ?>"
                                <?php echo ((string) $value === (string) $optValue) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($optLabel); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

            <?php elseif ($field['type'] === 'textarea'): ?>
                <textarea id="<?php echo $name; ?>" name="<?php echo $name; ?>" rows="3"
                          <?php echo $required ? 'required' : ''; ?>
                          class="<?php echo $hasError ? 'error' : ''; ?>"><?php echo htmlspecialchars((string) $value); ?></textarea>

            <?php else: ?>
                <input type="<?php echo htmlspecialchars($field['type']); ?>" id="<?php echo $name; ?>" name="<?php echo $name; ?>"
                       value="<?php echo htmlspecialchars((string) $value); ?>"
                       <?php echo $required ? 'required' : ''; ?>
                       <?php echo isset($field['min']) ? 'min="' . $field['min'] . '"' : ''; ?>
                       <?php echo isset($field['max']) ? 'max="' . $field['max'] . '"' : ''; ?>
                       <?php echo isset($field['step']) ? 'step="' . $field['step'] . '"' : ''; ?>
                       <?php echo $field['type'] === 'text' ? 'maxlength="' . ($field['maxlength'] ?? 100) . '"' : ''; ?>
                       class="<?php echo $hasError ? 'error' : ''; ?>">
            <?php endif; ?>

            <?php if ($hasError): ?>
                <span class="error-message"><?php echo htmlspecialchars($errors[$name]); ?></span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Actualizar' : 'Guardar'; ?></button>
        <a href="/index.php?controller=<?php echo $route; ?>&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
