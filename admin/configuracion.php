<?php
require_once '../includes/auth_check.php';
require_once '../database/conexion.php';

// Solo administradores pueden acceder
if ($_SESSION['rol'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Obtener configuración actual
$stmt = $pdo->query("SELECT * FROM configuracion_sistema ORDER BY id DESC LIMIT 1");
$config = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$config) {
    // Si no existe, crear registro por defecto
    $stmt = $pdo->prepare("INSERT INTO configuracion_sistema (nombre_institucion, actualizado_por) VALUES (?, ?)");
    $stmt->execute(['Sistema de Control de Cilindros de Gas', $_SESSION['user_id']]);
    
    $stmt = $pdo->query("SELECT * FROM configuracion_sistema ORDER BY id DESC LIMIT 1");
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
}

$mensaje = '';
$error = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_configuracion'])) {
    try {
        // Recoger y validar datos
        $nombre_institucion = trim($_POST['nombre_institucion'] ?? '');
        $telefono_institucion = trim($_POST['telefono_institucion'] ?? '');
        $email_institucion = trim($_POST['email_institucion'] ?? '');
        $direccion_institucion = trim($_POST['direccion_institucion'] ?? '');
        $logo_url = trim($_POST['logo_url'] ?? '');
        $tiempo_sesion = (int)($_POST['tiempo_sesion'] ?? 30);
        $intentos_login = (int)($_POST['intentos_login'] ?? 3);
        $notificaciones_activas = isset($_POST['notificaciones_activas']) ? 1 : 0;
        
        // Validaciones
        if (empty($nombre_institucion)) {
            throw new Exception("El nombre de la institución es obligatorio.");
        }
        
        if (!empty($email_institucion) && !filter_var($email_institucion, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El email institucional no es válido.");
        }
        
        if ($tiempo_sesion < 5 || $tiempo_sesion > 1440) {
            throw new Exception("El tiempo de sesión debe estar entre 5 y 1440 minutos.");
        }
        
        if ($intentos_login < 1 || $intentos_login > 10) {
            throw new Exception("Los intentos de login deben estar entre 1 y 10.");
        }
        
        // Actualizar configuración
        $stmt = $pdo->prepare("
            UPDATE configuracion_sistema 
            SET nombre_institucion = ?, 
                telefono_institucion = ?, 
                email_institucion = ?, 
                direccion_institucion = ?, 
                logo_url = ?, 
                tiempo_sesion_minutos = ?, 
                intentos_login_max = ?, 
                notificaciones_activas = ?, 
                actualizado_por = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $nombre_institucion,
            $telefono_institucion,
            $email_institucion,
            $direccion_institucion,
            $logo_url,
            $tiempo_sesion,
            $intentos_login,
            $notificaciones_activas,
            $_SESSION['user_id'],
            $config['id']
        ]);
        
        // Registrar en logs
        $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
        $stmt_log->execute([
            $_SESSION['user_id'],
            'ACTUALIZAR_CONFIGURACION',
            "Configuración del sistema actualizada por " . $_SESSION['username']
        ]);
        
        $mensaje = "Configuración actualizada correctamente.";
        $config = [
            'nombre_institucion' => $nombre_institucion,
            'telefono_institucion' => $telefono_institucion,
            'email_institucion' => $email_institucion,
            'direccion_institucion' => $direccion_institucion,
            'logo_url' => $logo_url,
            'tiempo_sesion_minutos' => $tiempo_sesion,
            'intentos_login_max' => $intentos_login,
            'notificaciones_activas' => $notificaciones_activas
        ];
        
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
    <title>Configuración del Sistema - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .config-container {
            max-width: 900px;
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
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #3498db;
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
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .security-note {
            background: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            margin: 25px 0;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="config-container">
            <h1 class="form-title">Configuración del Sistema</h1>
            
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
            
            <div class="security-note">
                <strong>ℹ️ Nota:</strong> Estos parámetros afectan a todo el sistema. Realiza cambios con precaución.
            </div>
            
            <form method="POST" action="">
                <div class="form-section">
                    <h3 class="section-title">Información de la Institución</h3>
                    
                    <div class="form-group">
                        <label for="nombre_institucion">Nombre de la Institución:</label>
                        <input type="text" id="nombre_institucion" name="nombre_institucion" 
                               value="<?php echo htmlspecialchars($config['nombre_institucion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono_institucion">Teléfono de la Institución:</label>
                        <input type="text" id="telefono_institucion" name="telefono_institucion" 
                               value="<?php echo htmlspecialchars($config['telefono_institucion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email_institucion">Email de la Institución:</label>
                        <input type="email" id="email_institucion" name="email_institucion" 
                               value="<?php echo htmlspecialchars($config['email_institucion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="direccion_institucion">Dirección de la Institución:</label>
                        <textarea id="direccion_institucion" name="direccion_institucion" rows="3"
                                  placeholder="Ingrese la dirección completa"><?php 
                            echo htmlspecialchars($config['direccion_institucion'] ?? '', ENT_QUOTES, 'UTF-8'); 
                        ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="logo_url">URL del Logo (opcional):</label>
                        <input type="url" id="logo_url" name="logo_url" 
                               value="<?php echo htmlspecialchars($config['logo_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="https://ejemplo.com/logo.png">
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 class="section-title">Configuración de Seguridad</h3>
                    
                    <div class="form-group">
                        <label for="tiempo_sesion">Tiempo de Sesión (minutos):</label>
                        <input type="number" id="tiempo_sesion" name="tiempo_sesion" min="5" max="1440"
                               value="<?php echo htmlspecialchars($config['tiempo_sesion_minutos'] ?? 30, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                        <small>Entre 5 minutos y 24 horas (1440 minutos)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="intentos_login">Intentos Máximos de Login:</label>
                        <input type="number" id="intentos_login" name="intentos_login" min="1" max="10"
                               value="<?php echo htmlspecialchars($config['intentos_login_max'] ?? 3, ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                        <small>Entre 1 y 10 intentos</small>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="notificaciones_activas" name="notificaciones_activas"
                                   <?php echo (!empty($config['notificaciones_activas'])) ? 'checked' : ''; ?>>
                            <label for="notificaciones_activas">Activar notificaciones del sistema</label>
                        </div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" name="guardar_configuracion" class="btn btn-primary">Guardar Configuración</button>
                    <a href="../dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
                </div>
            </form>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>