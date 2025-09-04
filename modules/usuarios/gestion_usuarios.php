<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar que el usuario tiene rol de administrador
if ($_SESSION['rol'] != 'admin') {
    header('Location: /sistema_cilindros_gas/index.php');
    exit();
}

// Procesar eliminación de usuario
if (isset($_GET['eliminar'])) {
    $id_eliminar = $_GET['eliminar'];
    
    // No permitir eliminarse a sí mismo
    if ($id_eliminar != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt->execute([$id_eliminar]);
        
        if ($stmt->rowCount() > 0) {
            $mensaje_exito = "Usuario eliminado correctamente.";
        } else {
            $mensaje_error = "Error al eliminar el usuario.";
        }
    } else {
        $mensaje_error = "No puedes eliminar tu propio usuario.";
    }
}

// Obtener lista de usuarios
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY fecha_creacion DESC");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .acciones-usuario {
            display: flex;
            gap: 10px;
        }
        .btn-eliminar {
            background-color: #e74c3c;
            color: white;
        }
        .btn-eliminar:hover {
            background-color: #c0392b;
        }
        .estado-activo {
            color: #27ae60;
            font-weight: bold;
        }
        .estado-inactivo {
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="header-page">
            <h1>Gestión de Usuarios</h1>
            <a href="agregar_usuario.php" class="btn btn-primary">Agregar Usuario</a>
        </div>

        <?php if (isset($mensaje_exito)): ?>
            <div class="alert alert-success"><?php echo $mensaje_exito; ?></div>
        <?php endif; ?>

        <?php if (isset($mensaje_error)): ?>
            <div class="alert alert-error"><?php echo $mensaje_error; ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Fecha Creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usuarios) > 0): ?>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td>
                                    <?php echo htmlspecialchars($usuario['username']); ?>
                                    <?php if ($usuario['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge">(Tú)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo $usuario['rol'] == 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                        <?php echo $usuario['rol']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_creacion'])); ?></td>
                                <td class="acciones-usuario">
                                    <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                        <a href="agregar_usuario.php?editar=<?php echo $usuario['id']; ?>" class="btn btn-sm btn-edit">Editar</a>
                                        <a href="gestion_usuarios.php?eliminar=<?php echo $usuario['id']; ?>" 
                                           class="btn btn-sm btn-eliminar" 
                                           onclick="return confirm('¿Estás seguro de que deseas eliminar este usuario?');">Eliminar</a>
                                    <?php else: ?>
                                        <span class="text-muted">No editable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">No hay usuarios registrados</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>