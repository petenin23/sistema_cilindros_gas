<?php
require_once 'database/conexion.php';

// Hashear la contraseña "admin123"
$password = password_hash('admin123', PASSWORD_DEFAULT);

// Actualizar la contraseña del admin
$stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE username = 'admin'");
if ($stmt->execute([$password])) {
    echo "Contraseña restablecida correctamente. Ahora puedes iniciar sesión con admin/admin123";
} else {
    echo "Error al restablecer la contraseña";
}
?>