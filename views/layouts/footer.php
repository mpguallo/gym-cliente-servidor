<?php if (!(defined('PARTIAL_RESPONSE') && PARTIAL_RESPONSE)): ?>
        </div></main>
    </div>

    <?php if (!$guest): ?>
    <?php $dockCurrent = $_GET['controller'] ?? 'dashboard'; ?>
    <nav class="mobile-dock" aria-label="Navegación rápida móvil">
        <a href="/index.php?controller=dashboard&action=index" class="<?php echo $dockCurrent === 'dashboard' ? 'is-active' : ''; ?>">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-today"/></svg>
            <span>Inicio</span>
        </a>
        <a href="/index.php?controller=class&action=index" class="<?php echo $dockCurrent === 'class' ? 'is-active' : ''; ?>">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-routines"/></svg>
            <span>Clases</span>
        </a>
        <a href="/index.php?controller=access&action=create" class="dock-fab" aria-label="Registrar acceso">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-plus"/></svg>
        </a>
        <a href="/index.php?controller=diet&action=index" class="<?php echo $dockCurrent === 'diet' ? 'is-active' : ''; ?>">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-diet"/></svg>
            <span>Dieta</span>
        </a>
        <a href="/index.php?controller=member&action=index" class="<?php echo $dockCurrent === 'member' ? 'is-active' : ''; ?>">
            <svg aria-hidden="true"><use href="/assets/img/icons.svg#i-members"/></svg>
            <span>Socios</span>
        </a>
    </nav>
    <?php endif; ?>

    <script src="/assets/js/main.js?v=29"></script>
</body>
</html>
<?php endif; ?>
