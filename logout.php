<?php
session_start();

// Eliminar todas las variables de sesión
$_SESSION = array();

// Si se está usando una cookie para la sesión, eliminarla
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000, // Fecha en el pasado → elimina la cookie
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Finalmente, destruir la sesión
session_destroy();

// Redirigir
header('Location: login.php');
exit();
?>