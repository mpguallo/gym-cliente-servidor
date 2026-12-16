<?php
/**
 * Vista genérica: formulario de creación / edición (Glassmorphism + Vista previa en vivo).
 *
 * CLIENTE: Captura los datos y los envía al SERVIDOR por POST.
 * Los errores de validación los calcula el SERVIDOR y se muestran aquí.
 */

require_once __DIR__ . '/../layouts/header.php';

$e = function ($v) { return htmlspecialchars((string) $v); };
$route = $module['route'];
$action = $isEdit ? 'update' : 'store';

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

$iconMap = [
    'locker' => 'i-lockers',
    'diet' => 'i-diet',
    'routine' => 'i-routines',
    'access' => 'i-access',
    'service' => 'i-services',
    'product' => 'i-products',
];
$modIcon = $iconMap[$route] ?? 'i-bars';

// Datos iniciales para vista previa de Casillero
$lkNum = trim((string) ($row['number'] ?? '')) ?: 'A-01';
$lkLoc = trim((string) ($row['location'] ?? '')) ?: 'Sin ubicación';
$lkStatus = (string) ($row['status'] ?? 'available');
$lkStatusLabels = ['available' => 'Disponible', 'occupied' => 'Ocupado', 'maintenance' => 'Mantenimiento'];
$lkMemberId = (string) ($row['member_id'] ?? '');
$lkMemberName = $lkMemberId !== '' && isset($module['refOptions']['member_id'][$lkMemberId])
    ? $module['refOptions']['member_id'][$lkMemberId]
    : '';
$lkDate = !empty($row['assigned_date']) ? date('d/m/Y', strtotime($row['assigned_date'])) : '—';

// Datos iniciales para vista previa de Dieta
$mealPhotos = [
    'breakfast' => '/assets/img/meal-breakfast.jpg',
    'snack_am' => '/assets/img/meal-snack.jpg',
    'lunch' => '/assets/img/meal-lunch.jpg',
    'snack_pm' => '/assets/img/meal-snack.jpg',
    'dinner' => '/assets/img/meal-dinner.jpg',
];
$dietMeal = (string) ($row['meal_type'] ?? 'breakfast');
$dietPhoto = $mealPhotos[$dietMeal] ?? '/assets/img/meal-breakfast.jpg';
$dietCal = (string) ($row['calories'] ?? '0');
$dietDesc = trim((string) ($row['description'] ?? '')) ?: 'Describe los ingredientes o porciones del menú...';
?>

<header class="module-hero">
    <div class="module-hero-left">
        <span class="module-hero-icon" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#<?php echo $modIcon; ?>"/></svg>
        </span>
        <div>
            <a class="back-link" href="/index.php?controller=<?php echo $e($route); ?>&action=index">← Volver a <?php echo $e($module['title']); ?></a>
            <h2 class="module-hero-title"><?php echo $isEdit ? 'Editar' : 'Nuevo'; ?> <span><?php echo $e($module['singular']); ?></span></h2>
            <p class="module-hero-sub">
                <?php echo $isEdit ? 'Actualiza la información y verifica los cambios en la vista previa' : 'Completa los campos para registrar un nuevo elemento en ' . $e($module['title']); ?>
            </p>
        </div>
    </div>
    <span class="module-hero-line" aria-hidden="true"></span>
</header>

<div class="crud-form-layout" data-crud-preview-root="<?php echo $e($route); ?>">
    <form method="POST" action="/index.php?controller=<?php echo $e($route); ?>&action=<?php echo $action; ?>" class="form form-shell">
        <div class="form-shell-top">
            <span class="plan-pill">
                <span class="plan-pill-ico" aria-hidden="true">
                    <svg><use href="/assets/img/icons.svg?v=13#<?php echo $modIcon; ?>"/></svg>
                </span>
                Datos de <?php echo $e($module['singular']); ?>
            </span>
            <?php if ($isEdit): ?>
                <span class="id-pill">ID #<?php echo (int) $row['id']; ?></span>
            <?php else: ?>
                <span class="count-pill">Nuevo registro</span>
            <?php endif; ?>
        </div>

        <div class="form-shell-body">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
            <?php endif; ?>

            <div class="form-grid">
                <?php foreach ($module['fields'] as $field): ?>
                    <?php
                    $name = $field['name'];
                    $required = !empty($field['required']);
                    $value = $inputValue($field);
                    $hasError = isset($errors[$name]);
                    $span2 = ($field['type'] === 'textarea');
                    ?>
                    <div class="form-group<?php echo $span2 ? ' form-span-2' : ''; ?>">
                        <label for="<?php echo $e($name); ?>"><?php echo $e($field['label']); ?><?php echo $required ? ' *' : ''; ?></label>

                        <?php if ($field['type'] === 'select'): ?>
                            <?php $options = isset($field['ref']) ? $module['refOptions'][$name] : $field['options']; ?>
                            <select id="<?php echo $e($name); ?>" name="<?php echo $e($name); ?>" <?php echo $required ? 'required' : ''; ?>
                                    class="<?php echo $hasError ? 'error' : ''; ?>">
                                <option value=""><?php echo $required ? 'Seleccione...' : '— Ninguno —'; ?></option>
                                <?php foreach ($options as $optValue => $optLabel): ?>
                                    <option value="<?php echo $e($optValue); ?>"
                                            <?php echo ((string) $value === (string) $optValue) ? 'selected' : ''; ?>>
                                        <?php echo $e($optLabel); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        <?php elseif ($field['type'] === 'textarea'): ?>
                            <textarea id="<?php echo $e($name); ?>" name="<?php echo $e($name); ?>" rows="3"
                                      <?php echo $required ? 'required' : ''; ?>
                                      class="<?php echo $hasError ? 'error' : ''; ?>"><?php echo $e($value); ?></textarea>

                        <?php else: ?>
                            <input type="<?php echo $e($field['type']); ?>" id="<?php echo $e($name); ?>" name="<?php echo $e($name); ?>"
                                   value="<?php echo $e($value); ?>"
                                   <?php echo $required ? 'required' : ''; ?>
                                   <?php echo isset($field['min']) ? 'min="' . $field['min'] . '"' : ''; ?>
                                   <?php echo isset($field['max']) ? 'max="' . $field['max'] . '"' : ''; ?>
                                   <?php echo isset($field['step']) ? 'step="' . $field['step'] . '"' : ''; ?>
                                   <?php echo $field['type'] === 'text' ? 'maxlength="' . ($field['maxlength'] ?? 100) . '"' : ''; ?>
                                   class="<?php echo $hasError ? 'error' : ''; ?>">
                        <?php endif; ?>

                        <?php if ($hasError): ?>
                            <span class="error-message"><?php echo $e($errors[$name]); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-neon-pill">
                    <span class="btn-neon-plus" aria-hidden="true">
                        <svg><use href="/assets/img/icons.svg?v=13#i-shield"/></svg>
                    </span>
                    <?php echo $isEdit ? 'Guardar Cambios' : 'Crear ' . $e($module['singular']); ?>
                </button>
                <a href="/index.php?controller=<?php echo $e($route); ?>&action=index" class="btn btn-secondary">Cancelar</a>
            </div>
        </div>
    </form>

    <!-- Panel Derecho: Vista Previa Interactiva en Vivo -->
    <aside class="crud-preview-card" aria-label="Vista previa en vivo">
        <div class="preview-head">
            <span class="preview-eyebrow">Vista Previa en Vivo</span>
            <?php if ($route === 'locker'): ?>
                <span class="badge badge-<?php echo $e($lkStatus); ?>" data-lp-badge><?php echo $e($lkStatusLabels[$lkStatus] ?? $lkStatus); ?></span>
            <?php else: ?>
                <span class="count-pill"><?php echo $e($module['title']); ?></span>
            <?php endif; ?>
        </div>

        <?php if ($route === 'locker'): ?>
            <div class="locker-unit locker-preview-unit is-<?php echo $e($lkStatus); ?>" data-lp-unit>
                <div class="locker-door">
                    <div class="door-vents" aria-hidden="true"><span></span><span></span><span></span></div>
                    <span class="door-code" data-lp-code><?php echo $e($lkNum); ?></span>
                    <div class="door-hardware" aria-hidden="true">
                        <span class="keypad-chip">
                            <span class="keypad-led"></span>
                            <span data-lp-led-text><?php echo $lkStatus === 'occupied' ? 'PIN' : ($lkStatus === 'maintenance' ? 'MANT' : 'LIBRE'); ?></span>
                        </span>
                    </div>
                    <span class="door-hazard" data-lp-hazard <?php echo $lkStatus === 'maintenance' ? '' : 'hidden'; ?> aria-hidden="true"></span>
                </div>
                <div class="locker-info">
                    <span class="locker-owner-name" data-lp-owner><?php echo $e($lkMemberName ?: ($lkStatus === 'available' ? 'Sin asignar' : ($lkStatus === 'maintenance' ? 'Fuera de servicio' : 'Sin socio'))); ?></span>
                    <span class="locker-subline" data-lp-loc><?php echo $e($lkLoc); ?></span>
                </div>
            </div>

            <div class="preview-kv">
                <div>
                    <span class="preview-kv-lbl">Ubicación</span>
                    <span class="preview-kv-val" data-lp-kv-loc><?php echo $e($lkLoc); ?></span>
                </div>
                <div>
                    <span class="preview-kv-lbl">Asignación</span>
                    <span class="preview-kv-val" data-lp-kv-date><?php echo $e($lkDate); ?></span>
                </div>
            </div>

            <p class="preview-tip">Cambia el código, estado o miembro en el formulario para ver cómo se reflejará inmediatamente en el mapa 3D de casilleros.</p>

        <?php elseif ($route === 'diet'): ?>
            <div class="preview-meal-hero">
                <img class="meal-thumb" data-dp-photo src="<?php echo $e($dietPhoto); ?>" alt="">
                <div>
                    <span class="day-pill" data-dp-day>Día</span>
                    <div style="margin-top:6px;font-weight:700;color:#fff;" data-dp-meal>Comida</div>
                </div>
            </div>
            <div class="preview-desc-box" data-dp-desc><?php echo $e($dietDesc); ?></div>
            <div class="preview-kv">
                <div>
                    <span class="preview-kv-lbl">Miembro</span>
                    <span class="preview-kv-val" data-dp-member>Sin seleccionar</span>
                </div>
                <div>
                    <span class="preview-kv-lbl">Calorías</span>
                    <span class="preview-kv-val" data-dp-cal><?php echo $e($dietCal ?: '0'); ?> kcal</span>
                </div>
            </div>
            <p class="preview-tip">La combinación de miembro, día y tipo de comida es única para evitar duplicados en el plan semanal.</p>

        <?php else: ?>
            <div class="summary-card" style="padding:14px 16px;">
                <span class="summary-ico" aria-hidden="true">
                    <svg><use href="/assets/img/icons.svg?v=13#<?php echo $modIcon; ?>"/></svg>
                </span>
                <div class="summary-body">
                    <span class="summary-title" data-gp-title><?php echo $e($module['singular']); ?></span>
                    <span class="summary-lbl" data-gp-sub><?php echo $e($module['title']); ?> · FitLife</span>
                </div>
            </div>
            <p class="preview-tip">Los campos marcados con <strong>*</strong> son obligatorios. La validación se confirma directamente en el servidor antes de guardar en PostgreSQL.</p>
        <?php endif; ?>
    </aside>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
