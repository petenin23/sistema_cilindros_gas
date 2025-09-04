<?php
require_once 'includes/auth_check.php';
require_once 'database/conexion.php';

// Obtener datos del usuario actual
$stmt = $pdo->prepare("SELECT id, username, nombre, rol, email FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$mensaje = '';
$error = '';

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    try {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($nombre)) {
            throw new Exception("El nombre completo es obligatorio.");
        }
        
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El email no es válido.");
        }
        
        // Actualizar perfil
        $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
        $stmt->execute([$nombre, $email, $_SESSION['user_id']]);
        
        // Actualizar sesión
        $_SESSION['nombre'] = $nombre;
        $usuario['nombre'] = $nombre;
        $usuario['email'] = $email;
        
        // Registrar en logs
        $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
        $stmt_log->execute([
            $_SESSION['user_id'],
            'ACTUALIZAR_PERFIL',
            "Usuario actualizó su nombre y/o email"
        ]);
        
        $mensaje = "Perfil actualizado correctamente.";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_password'])) {
    try {
        $password_actual = $_POST['password_actual'] ?? '';
        $nuevo_password = $_POST['nuevo_password'] ?? '';
        $confirmar_password = $_POST['confirmar_password'] ?? '';
        
        if (empty($password_actual)) {
            throw new Exception("Debe ingresar su contraseña actual.");
        }
        
        if (empty($nuevo_password)) {
            throw new Exception("Debe ingresar una nueva contraseña.");
        }
        
        if ($nuevo_password !== $confirmar_password) {
            throw new Exception("Las nuevas contraseñas no coinciden.");
        }
        
        if (strlen($nuevo_password) < 8) {
            throw new Exception("La nueva contraseña debe tener al menos 8 caracteres.");
        }
        
        // Verificar contraseña actual
        $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($password_actual, $user['password'])) {
            throw new Exception("La contraseña actual es incorrecta.");
        }
        
        // Actualizar contraseña
        $password_hash = password_hash($nuevo_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->execute([$password_hash, $_SESSION['user_id']]);
        
        // Registrar en logs
        $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
        $stmt_log->execute([
            $_SESSION['user_id'],
            'CAMBIAR_PASSWORD',
            "Usuario cambió su contraseña"
        ]);
        
        $mensaje = "Contraseña actualizada correctamente. Por seguridad, deberá iniciar sesión nuevamente.";
        
        // Cerrar sesión y redirigir a login
        session_unset();
        session_destroy();
        header('Location: login.php?mensaje=' . urlencode($mensaje));
        exit();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-title {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #3498db;
        }
        
        .profile-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #3498db;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-section {
            margin-bottom: 40px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #e74c3c;
        }
        
        .section-title {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-note {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="container">
        <div class="profile-container">
            <h1 class="form-title">Mi Perfil</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($mensaje): ?>
                <div class="alert alert-success">
                    <strong>¡Éxito!</strong> <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <!-- Información actual del usuario -->
            <div class="profile-info">
                <h3>Información Actual</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Usuario:</span>
                        <div><?php echo htmlspecialchars($usuario['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nombre Completo:</span>
                        <div><?php echo htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Rol:</span>
                        <div><?php echo htmlspecialchars($usuario['rol'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <div><?php echo !empty($usuario['email']) ? htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') : 'No especificado'; ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Formulario para actualizar perfil -->
            <div class="form-section">
                <h3 class="section-title">Actualizar Información Personal</h3>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo:</label>
                        <input type="text" id="nombre" name="nombre" 
                               value="<?php echo htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8'); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email (opcional):</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($usuario['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="ejemplo@correo.com">
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" name="actualizar_perfil" class="btn btn-primary">Actualizar Perfil</button>
                        <a href="dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
                    </div>
                </form>
            </div>
            
            <!-- Formulario para cambiar contraseña -->
            <div class="form-section">
                <h3 class="section-title">Cambiar Contraseña</h3>
                
                <div class="password-note">
                    <strong>🔒 Seguridad:</strong> Por su seguridad, al cambiar la contraseña deberá iniciar sesión nuevamente.
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="password_actual">Contraseña Actual:</label>
                        <input type="password" id="password_actual" name="password_actual" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nuevo_password">Nueva Contraseña:</label>
                        <input type="password" id="nuevo_password" name="nuevo_password" 
                               minlength="8" required>
                        <small>Debe tener al menos 8 caracteres</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmar_password">Confirmar Nueva Contraseña:</label>
                        <input type="password" id="confirmar_password" name="confirmar_password" 
                               minlength="8" required>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" name="cambiar_password" class="btn btn-danger">Cambiar Contraseña</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>