<?php
/**
 * Vista genérica: lista de registros de un módulo
 *
 * CLIENTE: Muestra los datos recibidos del SERVIDOR. Se arma a partir de la
 * definición de campos del modelo ($module['fields']).
 */

require_once __DIR__ . '/../layouts/header.php';

$route = $module['route'];
$listFields = array_filter($module['fields'], function ($f) {
    return ($f['list'] ?? true) !== false;
});

/** Texto a mostrar para el valor de un campo en la tabla. */
$display = function (array $field, array $row) {
    $name = $field['name'];
    $value = $row[$name] ?? null;
    if ($value === null || $value === '') {
        return '—';
    }
    if (isset($field['ref'])) {
        return $row[$name . '_label'] ?? '—';
    }
    if (isset($field['options'])) {
        return $field['options'][$value] ?? $value;
    }
    if (($field['format'] ?? '') === 'money') {
        return '$' . number_format((float) $value, 2);
    }
    if ($field['type'] === 'datetime-local') {
        return date('d/m/Y H:i', strtotime($value));
    }
    if ($field['type'] === 'date') {
        return date('d/m/Y', strtotime($value));
    }
    if ($field['type'] === 'time') {
        return substr($value, 0, 5);
    }
    return $value;
};
?>

<h2>Gestión de <?php echo htmlspecialchars($module['title']); ?></h2>

<div class="actions">
    <a href="/index.php?controller=<?php echo $route; ?>&action=create" class="btn btn-primary">➕ Nuevo: <?php echo htmlspecialchars($module['singular']); ?></a>
</div>

<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <?php foreach ($listFields as $field): ?>
                <th><?php echo htmlspecialchars($field['label']); ?></th>
            <?php endforeach; ?>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="<?php echo count($listFields) + 2; ?>" class="text-center">No hay registros</td>
            </tr>
        <?php else: ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['id']); ?></td>
                    <?php foreach ($listFields as $field): ?>
                        <td>
                            <?php $text = htmlspecialchars((string) $display($field, $row)); ?>
                            <?php if (!empty($field['badge'])): ?>
                                <span class="badge badge-<?php echo htmlspecialchars((string) $row[$field['name']]); ?>"><?php echo $text; ?></span>
                            <?php else: ?>
                                <?php echo $text; ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="actions-cell">
                        <a href="/index.php?controller=<?php echo $route; ?>&action=edit&id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-secondary">Editar</a>
                        <!-- Eliminar usa POST: el SERVIDOR rechaza borrados por GET -->
                        <form method="POST" action="/index.php?controller=<?php echo $route; ?>&action=delete" class="inline-form"
                              onsubmit="return confirm('¿Está seguro de eliminar este registro?')">
                            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
