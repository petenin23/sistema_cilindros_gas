<?php
session_start();

// Verificar que la sesión tenga user_id y que sea un valor esperado (entero, por ejemplo)
if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    session_destroy(); // Destruir sesión sospechosa
    header('Location: login.php');
    exit();
}

// Opcional: Validar contra la base de datos que el user_id sigue activo
// (útil si quieres invalidar sesiones cuando un usuario es desactivado)
?>