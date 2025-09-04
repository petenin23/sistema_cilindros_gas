<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Obtener manzanas
$stmt_manzanas = $pdo->query("SELECT * FROM manzanas ORDER BY numero");
$manzanas = $stmt_manzanas->fetchAll(PDO::FETCH_ASSOC);

// Validar ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gestion_beneficiarios.php');
    exit();
}

$id_beneficiario = (int)$_GET['id'];

// Obtener beneficiario
$stmt = $pdo->prepare("SELECT * FROM beneficiarios WHERE id = ?");
$stmt->execute([$id_beneficiario]);
$beneficiario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$beneficiario) {
    header('Location: gestion_beneficiarios.php');
    exit();
}

// Verificar mensaje de éxito
$exito = isset($_GET['exito']) && $_GET['exito'] == '1';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cedula = trim($_POST['cedula'] ?? '');
    $nombres = trim($_POST['nombres'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $manzana_id = $_POST['manzana_id'] ?? '';
    $familiares = isset($_POST['familiares']) ? (int)$_POST['familiares'] : 0;

    $errores = [];

    // Validaciones
    if (empty($cedula)) {
        $errores[] = "La cédula es obligatoria.";
    } elseif (!preg_match('/^\d{8,10}$/', $cedula)) {
        $errores[] = "La cédula debe tener entre 8 y 10 dígitos numéricos.";
    } else {
        $stmt_check = $pdo->prepare("SELECT id FROM beneficiarios WHERE cedula = ? AND id != ?");
        $stmt_check->execute([$cedula, $id_beneficiario]);
        if ($stmt_check->fetch()) {
            $errores[] = "Ya existe otro beneficiario con esta cédula.";
        }
    }

    if (empty($nombres)) $errores[] = "Los nombres son obligatorios.";
    if (empty($apellidos)) $errores[] = "Los apellidos son obligatorios.";

    if (empty($manzana_id)) {
        $errores[] = "Debe seleccionar una manzana.";
    } else {
        $manzana_valida = false;
        foreach ($manzanas as $m) {
            if ($m['id'] == $manzana_id) {
                $manzana_valida = true;
                break;
            }
        }
        if (!$manzana_valida) {
            $errores[] = "La manzana seleccionada no es válida.";
        }
    }

    if (empty($errores)) {
        try {
            $stmt_update = $pdo->prepare("UPDATE beneficiarios SET cedula = ?, nombres = ?, apellidos = ?, telefono = ?, direccion = ?, manzana_id = ?, familiares = ? WHERE id = ?");
            $stmt_update->execute([$cedula, $nombres, $apellidos, $telefono, $direccion, $manzana_id, $familiares, $id_beneficiario]);

            // Registrar en log
            $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
            $stmt_log->execute([
                $_SESSION['user_id'],
                'ACTUALIZAR_BENEFICIARIO',
                "ID: $id_beneficiario, Cédula: $cedula, Nombre: $nombres $apellidos",
            ]);

            // Redirigir con mensaje de éxito
            header("Location: editar_beneficiario.php?id=$id_beneficiario&exito=1");
            exit();
        } catch (PDOException $e) {
            error_log("Error al actualizar beneficiario ID $id_beneficiario: " . $e->getMessage());
            $errores[] = "Error al actualizar el beneficiario. Intente nuevamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Beneficiario - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-title {
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .required::after {
            content: " *";
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="form-container">
            <h1 class="form-title">Editar Beneficiario</h1>
            
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <strong>Errores:</strong>
                    <ul>
                        <?php foreach ($errores as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($exito): ?>
                <div class="alert alert-success">
                    <strong>¡Éxito!</strong> El beneficiario ha sido actualizado correctamente.
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="cedula" class="required">Cédula:</label>
                    <input type="text" id="cedula" name="cedula" required 
                           value="<?php echo htmlspecialchars($beneficiario['cedula']); ?>"
                           placeholder="Ingrese el número de cédula">
                </div>
                
                <div class="form-group">
                    <label for="nombres" class="required">Nombres:</label>
                    <input type="text" id="nombres" name="nombres" required 
                           value="<?php echo htmlspecialchars($beneficiario['nombres']); ?>"
                           placeholder="Ingrese los nombres">
                </div>
                
                <div class="form-group">
                    <label for="apellidos" class="required">Apellidos:</label>
                    <input type="text" id="apellidos" name="apellidos" required 
                           value="<?php echo htmlspecialchars($beneficiario['apellidos']); ?>"
                           placeholder="Ingrese los apellidos">
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono:</label>
                    <input type="tel" id="telefono" name="telefono" 
                           value="<?php echo htmlspecialchars($beneficiario['telefono']); ?>"
                           placeholder="Ingrese el número de teléfono">
                </div>
                
                <div class="form-group">
                    <label for="direccion">Dirección:</label>
                    <textarea id="direccion" name="direccion" rows="3" 
                              placeholder="Ingrese la dirección completa"><?php echo htmlspecialchars($beneficiario['direccion']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="manzana_id" class="required">Manzana:</label>
                    <select id="manzana_id" name="manzana_id" required>
                        <option value="">Seleccione una manzana</option>
                        <?php foreach ($manzanas as $manzana): ?>
                            <option value="<?php echo $manzana['id']; ?>" 
                                <?php echo ($beneficiario['manzana_id'] == $manzana['id']) ? 'selected' : ''; ?>>
                                Manzana <?php echo $manzana['numero']; ?> - <?php echo $manzana['descripcion']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="familiares">Número de familiares:</label>
                    <input type="number" id="familiares" name="familiares" min="0" 
                           value="<?php echo $beneficiario['familiares']; ?>"
                           placeholder="Ingrese el número de familiares">
                </div>
                
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">Actualizar Beneficiario</button>
                    <a href="gestion_beneficiarios.php" class="btn btn-secondary">Volver al Listado</a>
                    <a href="detalle_beneficiario.php?id=<?php echo $id_beneficiario; ?>" class="btn btn-info">Ver Detalles</a>
                </div>
            </form>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>