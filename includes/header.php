<?php
// Mostrar mensajes flash si existen
if (isset($_SESSION['mensaje_exito'])) {
    $mensaje_exito = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
}

if (isset($_SESSION['mensaje_error'])) {
    $mensaje_error = $_SESSION['mensaje_error'];
    unset($_SESSION['mensaje_error']);
}
?>
<header class="header">
    <div class="header-content">
        <h1>Sistema de Control de Gas comunidad 23 de Enero</h1>
        <nav class="main-nav">
            <ul>
                <li><a href="/sistema_cilindros_gas/index.php">Inicio</a></li>
        <li><a href="/sistema_cilindros_gas/modules/entregas/nueva_entrega.php">Nueva Entrega</a></li>
        <li><a href="/sistema_cilindros_gas/modules/beneficiarios/gestion_beneficiarios.php">Beneficiarios</a></li>
        <li><a href="/sistema_cilindros_gas/modules/reportes/reporte_comunidad.php">Reportes</a></li>
        <?php if ($_SESSION['rol'] == 'admin'): ?>
            <li><a href="/sistema_cilindros_gas/modules/usuarios/gestion_usuarios.php">Usuarios</a></li>
        <?php endif; ?>
        <li><a href="/sistema_cilindros_gas/logout.php">Cerrar Sesión (<?php echo $_SESSION['nombre']; ?>)</a></li>
            </ul>
        </nav>
        <button class="mobile-menu-btn">☰</button>
    </div>
</header>
<?php if (isset($mensaje_exito)): ?>
    <div class="alert alert-success" style="margin: 20px; padding: 15px; border-radius: 5px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
        <strong>¡Éxito!</strong> <?php echo htmlspecialchars($mensaje_exito, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>

<?php if (isset($mensaje_error)): ?>
    <div class="alert alert-error" style="margin: 20px; padding: 15px; border-radius: 5px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;">
        <strong>Error:</strong> <?php echo htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>