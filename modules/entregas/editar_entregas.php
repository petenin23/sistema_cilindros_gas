<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar permisos (solo admin o supervisor pueden editar)
if (!in_array($_SESSION['rol'], ['admin', 'supervisor'])) {
    header('Location: historial_entregas.php');
    exit();
}

// Validar ID de entrega
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: historial_entregas.php');
    exit();
}

$id_entrega = (int)$_GET['id'];

// Obtener datos actuales de la entrega
$stmt = $pdo->prepare("SELECT e.*, 
                              b.id as beneficiario_id, b.cedula, b.nombres, b.apellidos,
                              m.numero as manzana_numero,
                              tc.id as tipo_cilindro_id_actual, tc.capacidad, tc.descripcion as tipo_cilindro
                       FROM entregas e
                       INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                       INNER JOIN manzanas m ON b.manzana_id = m.id
                       INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                       WHERE e.id = ?");
$stmt->execute([$id_entrega]);
$entrega = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entrega) {
    header('Location: historial_entregas.php');
    exit();
}

// Obtener listas para selects
$tipos_cilindro = $pdo->query("SELECT * FROM tipos_cilindro ORDER BY capacidad")->fetchAll();

// Variables para el formulario
$errores = [];
$exito = isset($_GET['exito']) && $_GET['exito'] == '1';
$datos_form = [
    'fecha_entrega' => $entrega['fecha_entrega'],
    'tipo_cilindro_id' => $entrega['tipo_cilindro_id_actual'],
    'cantidad' => $entrega['cantidad'],
    'observaciones' => $entrega['observaciones']
];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha_entrega = trim($_POST['fecha_entrega'] ?? '');
    $tipo_cilindro_id = $_POST['tipo_cilindro_id'] ?? '';
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $observaciones = trim($_POST['observaciones'] ?? '');

    // Validaciones
    if (empty($fecha_entrega)) {
        $errores[] = "La fecha de entrega es obligatoria.";
    } elseif (!strtotime($fecha_entrega)) {
        $errores[] = "La fecha de entrega no es válida.";
    }

    if (empty($tipo_cilindro_id) || !is_numeric($tipo_cilindro_id)) {
        $errores[] = "Debe seleccionar un tipo de cilindro válido.";
    } else {
        $tipo_cilindro_id = (int)$tipo_cilindro_id;
        // Verificar que exista
        $stmt_check = $pdo->prepare("SELECT id FROM tipos_cilindro WHERE id = ?");
        $stmt_check->execute([$tipo_cilindro_id]);
        if (!$stmt_check->fetch()) {
            $errores[] = "El tipo de cilindro seleccionado no existe.";
        }
    }

    if ($cantidad < 1) {
        $errores[] = "La cantidad debe ser al menos 1.";
    }

    // Si no hay errores, actualizar
    if (empty($errores)) {
        try {
            $stmt_update = $pdo->prepare("UPDATE entregas 
                                         SET tipo_cilindro_id = ?, fecha_entrega = ?, cantidad = ?, observaciones = ?, usuario_modificacion_id = ?, fecha_modificacion = NOW()
                                         WHERE id = ?");
            $stmt_update->execute([
                $tipo_cilindro_id,
                $fecha_entrega,
                $cantidad,
                $observaciones,
                $_SESSION['user_id'],
                $id_entrega
            ]);

            // Log de auditoría
            $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
            $stmt_log->execute([
                $_SESSION['user_id'],
                'EDITAR_ENTREGA',
                "Entrega ID: $id_entrega, Fecha: $fecha_entrega, Cantidad: $cantidad, Tipo: $tipo_cilindro_id"
            ]);

            // Redirigir con éxito
            header("Location: editar_entrega.php?id=$id_entrega&exito=1");
            exit();
        } catch (PDOException $e) {
            error_log("Error al actualizar entrega ID $id_entrega: " . $e->getMessage());
            $errores[] = "Error al actualizar la entrega. Intente nuevamente.";
        }
    } else {
        // Conservar valores para el formulario
        $datos_form = [
            'fecha_entrega' => $fecha_entrega,
            'tipo_cilindro_id' => $tipo_cilindro_id,
            'cantidad' => $cantidad,
            'observaciones' => $observaciones
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Entrega - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .form-container {
            max-width: 700px;
            margin: 20px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        
        .form-title {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e74c3c;
        }
        
        .beneficiario-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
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
            margin-top: 25px;
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
        
        @media (max-width: 768px) {
            .btn-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="form-container">
            <h1 class="form-title">Editar Entrega #<?php echo htmlspecialchars($entrega['id'], ENT_QUOTES, 'UTF-8'); ?></h1>
            
            <!-- Información del beneficiario -->
            <div class="beneficiario-info">
                <h3>Beneficiario: <?php echo htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><strong>Cédula:</strong> <?php echo htmlspecialchars($entrega['cedula'], ENT_QUOTES, 'UTF-8'); ?> | <strong>Manzana:</strong> Mz. <?php echo htmlspecialchars($entrega['manzana_numero'], ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            
            <?php if ($exito): ?>
                <div class="alert alert-success">
                    <strong>¡Éxito!</strong> La entrega ha sido actualizada correctamente.
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <strong>Errores:</strong>
                    <ul>
                        <?php foreach ($errores as $error): ?>
                            <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="fecha_entrega">Fecha de Entrega:</label>
                    <input type="date" id="fecha_entrega" name="fecha_entrega" 
                           value="<?php echo htmlspecialchars($datos_form['fecha_entrega'], ENT_QUOTES, 'UTF-8'); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="tipo_cilindro_id">Tipo de Cilindro:</label>
                    <select id="tipo_cilindro_id" name="tipo_cilindro_id" required>
                        <option value="">Seleccione un tipo</option>
                        <?php foreach ($tipos_cilindro as $tipo): ?>
                            <option value="<?php echo htmlspecialchars($tipo['id'], ENT_QUOTES, 'UTF-8'); ?>" 
                                <?php echo ($datos_form['tipo_cilindro_id'] == $tipo['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tipo['descripcion'] . ' (' . $tipo['capacidad'] . ' Kg)', ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="cantidad">Cantidad:</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" 
                           value="<?php echo htmlspecialchars($datos_form['cantidad'], ENT_QUOTES, 'UTF-8'); ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="observaciones">Observaciones:</label>
                    <textarea id="observaciones" name="observaciones" rows="3"
                              placeholder="Ingrese observaciones sobre esta entrega"><?php 
                        echo htmlspecialchars($datos_form['observaciones'], ENT_QUOTES, 'UTF-8'); 
                    ?></textarea>
                </div>
                
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">Actualizar Entrega</button>
                    <a href="detalle_entrega.php?id=<?php echo $id_entrega; ?>" class="btn btn-secondary">Ver Detalle</a>
                    <a href="historial_entregas.php" class="btn btn-light">Cancelar</a>
                </div>
            </form>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        form.addEventListener('submit', function(e) {
            const fecha = document.getElementById('fecha_entrega').value;
            const tipo = document.getElementById('tipo_cilindro_id').value;
            const cantidad = parseInt(document.getElementById('cantidad').value);
            
            if (!fecha) {
                alert('La fecha de entrega es obligatoria.');
                e.preventDefault();
                return;
            }
            if (!tipo) {
                alert('Debe seleccionar un tipo de cilindro.');
                e.preventDefault();
                return;
            }
            if (isNaN(cantidad) || cantidad < 1) {
                alert('La cantidad debe ser al menos 1.');
                e.preventDefault();
                return;
            }
        });
    });
    </script>
</body>
</html>