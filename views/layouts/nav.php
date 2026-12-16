<?php
/**
 * Menú lateral. Se usa en la versión completa de la página (modo normal).
 * En el modo de dos nodos el Nodo 1 (cliente) tiene su propia copia de este menú.
 */
$current = $_GET['controller'] ?? 'dashboard';
$menu = [
    'Resumen' => [['dashboard', 'Dashboard', 'i-today']],
    'Personas' => [['member', 'Miembros', 'i-members'], ['instructor', 'Instructores', 'i-instructors']],
    'Actividad' => [['class', 'Clases', 'i-classes'], ['routine', 'Rutinas', 'i-routines'], ['diet', 'Dieta', 'i-diet'], ['access', 'Accesos', 'i-access']],
    'Negocio' => [['payment', 'Pagos', 'i-payments'], ['service', 'Servicios', 'i-services'], ['product', 'Productos', 'i-products'], ['locker', 'Casilleros', 'i-lockers']],
];
if (Auth::role() === 'admin') {
    $menu['Administración'] = [['user', 'Usuarios', 'i-shield']];
}
?>
<nav class="nav" id="nav" aria-label="Secciones">
<?php foreach ($menu as $group => $items): ?>
    <p class="nav-group"><?php echo $group; ?></p>
<?php foreach ($items as [$key, $label, $icon]): ?>
    <a href="/index.php?controller=<?php echo $key; ?>&action=index"
       class="nav-link<?php echo $current === $key ? ' active' : ''; ?>"
       data-controller="<?php echo $key; ?>"
       title="<?php echo $label; ?>"
       <?php echo $current === $key ? 'aria-current="page"' : ''; ?>>
        <span class="nav-ico" aria-hidden="true">
            <svg><use href="/assets/img/icons.svg?v=13#<?php echo $icon; ?>"/></svg>
        </span>
        <span class="nav-label"><?php echo $label; ?></span>
    </a>
<?php endforeach; ?>
<?php endforeach; ?>
</nav>
