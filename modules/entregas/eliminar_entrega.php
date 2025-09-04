<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar permisos (solo admin o supervisor pueden eliminar)
if (!in_array($_SESSION['rol'], ['admin', 'supervisor'])) {
    header('Location: historial_entregas.php');
    exit();
}

// Verificar si se proporciona un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: historial_entregas.php');
    exit();
}

$id_entrega = (int)$_GET['id'];

// Obtener información de la entrega ANTES de eliminarla (para el log)
$stmt_info = $pdo->prepare("SELECT e.id, b.cedula, b.nombres, b.apellidos, e.cantidad, tc.capacidad
                           FROM entregas e
                           INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                           INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                           WHERE e.id = ?");
$stmt_info->execute([$id_entrega]);
$entrega = $stmt_info->fetch(PDO::FETCH_ASSOC);

if (!$entrega) {
    header('Location: historial_entregas.php');
    exit();
}

// Eliminar la entrega
try {
    $stmt_delete = $pdo->prepare("DELETE FROM entregas WHERE id = ?");
    $stmt_delete->execute([$id_entrega]);
    
    // Registrar en logs de auditoría
    $detalle_log = "Entrega ID: $id_entrega, Beneficiario: {$entrega['cedula']} {$entrega['nombres']} {$entrega['apellidos']}, Cantidad: {$entrega['cantidad']} de {$entrega['capacidad']} Kg";
    
    $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
    $stmt_log->execute([
        $_SESSION['user_id'],
        'ELIMINAR_ENTREGA',
        $detalle_log
    ]);
    
    // Redirigir con mensaje de éxito
    $_SESSION['mensaje_exito'] = "La entrega #{$id_entrega} ha sido eliminada correctamente.";
    header('Location: historial_entregas.php');
    exit();
    
} catch (PDOException $e) {
    error_log("Error al eliminar entrega ID $id_entrega: " . $e->getMessage());
    $_SESSION['mensaje_error'] = "Error al eliminar la entrega. Intente nuevamente.";
    header('Location: historial_entregas.php');
    exit();
}
?>