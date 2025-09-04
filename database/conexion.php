<?php
require_once __DIR__ . '/../config.php'; // Ajusta la ruta

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // 👈 Agrega esto
} catch (PDOException $e) {
    error_log("Error de conexión: " . $e->getMessage()); // 👈 Log en lugar de mostrar al usuario
    die("Lo sentimos, no se pudo conectar a la base de datos.");
}
?>
