<nav class="navbar">
    <div class="navbar-container">
        <a href="dashboard.php" class="navbar-brand">
            🏥 Sistema Médico
        </a>
        
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="citas.php">Citas</a></li>
            <?php if (isDoctor() || isAdmin()): ?>
                <li><a href="historial.php">Historiales</a></li>
                <li><a href="reportes.php">Reportes</a></li>
            <?php else: ?>
                <li><a href="historial.php">Mi Historial</a></li>
            <?php endif; ?>
            <li><a href="logout.php">Cerrar Sesión</a></li>
        </ul>
    </div>
</nav>