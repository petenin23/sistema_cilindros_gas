<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar que el usuario tiene rol de administrador
if ($_SESSION['rol'] != 'admin') {
    header('Location: /sistema_cilindros_gas/index.php');
    exit();
}

$usuario = null;
$titulo = "Agregar Usuario";
$editar = false;

// Verificar si estamos editando un usuario existente
if (isset($_GET['editar'])) {
    $id_editar = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id_editar]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($usuario) {
        $titulo = "Editar Usuario";
        $editar = true;
    }
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $rol = $_POST['rol'];
    
    // Validaciones básicas
    $errores = [];
    
    if (empty($username)) {
        $errores[] = "El nombre de usuario es obligatorio.";
    }
    
    if (empty($nombre)) {
        $errores[] = "El nombre completo es obligatorio.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El email no es válido.";
    }
    
    if (!$editar && empty($_POST['password'])) {
        $errores[] = "La contraseña es obligatoria para nuevos usuarios.";
    }
    
    // Verificar si el username ya existe (excepto para el usuario actual)
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? AND id != ?");
    $id_actual = $editar ? $usuario['id'] : 0;
    $stmt->execute([$username, $id_actual]);
    
    if ($stmt->fetch()) {
        $errores[] = "El nombre de usuario ya está en uso.";
    }
    
    // Si no hay errores, procesar
    if (empty($errores)) {
        if ($editar) {
            // Actualizar usuario existente
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre = ?, email = ?, rol = ?, password = ? WHERE id = ?");
                $stmt->execute([$username, $nombre, $email, $rol, $password, $usuario['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre = ?, email = ?, rol = ? WHERE id = ?");
                $stmt->execute([$username, $nombre, $email, $rol, $usuario['id']]);
            }
            
            $mensaje_exito = "Usuario actualizado correctamente.";
        } else {
            // Crear nuevo usuario
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nombre, email, rol) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $nombre, $email, $rol]);
            
            $mensaje_exito = "Usuario creado correctamente.";
        }
        
        // Redirigir a la gestión de usuarios
        header("Location: gestion_usuarios.php?exito=1");
        exit();
    }
}

// Si hay errores, mostrarlos
if (!empty($errores)) {
    $mensaje_error = implode("<br>", $errores);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?> - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="header-page">
            <h1><?php echo $titulo; ?></h1>
            <a href="gestion_usuarios.php" class="btn btn-secondary">Volver</a>
        </div>

        <?php if (isset($mensaje_error)): ?>
            <div class="alert alert-error"><?php echo $mensaje_error; ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <div class="form-group">
                <label for="username">Nombre de usuario:</label>
                <input type="text" id="username" name="username" required 
                       value="<?php echo $editar ? htmlspecialchars($usuario['username']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="nombre">Nombre completo:</label>
                <input type="text" id="nombre" name="nombre" required 
                       value="<?php echo $editar ? htmlspecialchars($usuario['nombre']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo $editar ? htmlspecialchars($usuario['email']) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="rol">Rol:</label>
                <select id="rol" name="rol" required>
                    <option value="usuario" <?php echo ($editar && $usuario['rol'] == 'usuario') ? 'selected' : ''; ?>>Usuario</option>
                    <option value="admin" <?php echo ($editar && $usuario['rol'] == 'admin') ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">
                    <?php echo $editar ? 'Nueva contraseña (dejar en blanco para no cambiar)' : 'Contraseña:' ?>
                </label>
                <input type="password" id="password" name="password" <?php echo $editar ? '' : 'required'; ?>>
            </div>
            
            <button type="submit" class="btn btn-primary"><?php echo $editar ? 'Actualizar' : 'Crear'; ?> Usuario</button>
            <a href="gestion_usuarios.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>