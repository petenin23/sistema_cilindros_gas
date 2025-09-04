<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Validar ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: historial_entregas.php');
    exit();
}

$id_entrega = (int)$_GET['id'];

// Obtener entrega
$stmt = $pdo->prepare("SELECT e.*, 
                              b.cedula, b.nombres, b.apellidos, b.telefono, b.direccion, b.familiares,
                              m.numero as manzana_numero, m.descripcion as manzana_desc,
                              tc.capacidad, tc.descripcion as tipo_cilindro,
                              u.nombre as usuario_nombre, u.username
                       FROM entregas e
                       INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                       INNER JOIN manzanas m ON b.manzana_id = m.id
                       INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                       INNER JOIN usuarios u ON e.usuario_id = u.id
                       WHERE e.id = ?");
$stmt->execute([$id_entrega]);
$entrega = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entrega) {
    header('Location: historial_entregas.php');
    exit();
}

// Log de visualización (opcional)
$stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
$stmt_log->execute([
    $_SESSION['user_id'],
    'VER_DETALLE_ENTREGA',
    "Entrega ID: $id_entrega"
]);
?>

<!-- ... resto del HTML ... -->



<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Entrega - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .detail-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 900px;
            margin: 0 auto;
        }
        
        .detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #3498db;
        }
        
        .detail-section {
            margin-bottom: 25px;
        }
        
        .detail-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .detail-item {
            margin-bottom: 12px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .detail-value {
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 4px;
            border-left: 3px solid #3498db;
        }
        
        .observations {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border-left: 3px solid #3498db;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 768px) {
            .detail-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="detail-container">
            <div class="detail-header">
                <h1>Detalle de Entrega #<?php echo $entrega['id']; ?></h1>
                <span class="badge badge-success">Completada</span>
            </div>
            
            <div class="detail-section">
                <h3>Información de la Entrega</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Fecha de Entrega:</div>
                        <div class="detail-value"><?php echo date('d/m/Y', strtotime($entrega['fecha_entrega'])); ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Tipo de Cilindro:</div>
                        <div class="detail-value"><?php echo $entrega['tipo_cilindro']; ?> (<?php echo $entrega['capacidad']; ?> Kg)</div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Cantidad:</div>
                        <div class="detail-value"><?php echo $entrega['cantidad']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Registrado por:</div>
                        <div class="detail-value"><?php echo $entrega['usuario_nombre']; ?> (<?php echo $entrega['username']; ?>)</div>
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h3>Información del Beneficiario</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Cédula:</div>
                        <div class="detail-value"><?php echo $entrega['cedula']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Nombre Completo:</div>
                        <div class="detail-value"><?php echo $entrega['nombres'] . ' ' . $entrega['apellidos']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Teléfono:</div>
                        <div class="detail-value"><?php echo $entrega['telefono'] ?: 'No especificado'; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">N° de Familiares:</div>
                        <div class="detail-value"><?php echo $entrega['familiares']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Manzana:</div>
                        <div class="detail-value">Manzana <?php echo $entrega['manzana_numero']; ?> - <?php echo $entrega['manzana_desc']; ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Dirección:</div>
                        <div class="detail-value"><?php echo $entrega['direccion'] ?: 'No especificada'; ?></div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($entrega['observaciones'])): ?>
                <div class="detail-section">
                    <h3>Observaciones</h3>
                    <div class="observations">
                        <?php echo nl2br(htmlspecialchars($entrega['observaciones'])); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="historial_entregas.php" class="btn btn-secondary">Volver al Historial</a>
                <a href="editar_entrega.php?id=<?php echo $entrega['id']; ?>" class="btn btn-edit">Editar Entrega</a>
                <a href="imprimir_entrega.php?id=<?php echo $entrega['id']; ?>" class="btn btn-info" target="_blank">Imprimir</a>
                <?php if ($_SESSION['rol'] == 'admin'): ?>
                    <a href="eliminar_entrega.php?id=<?php echo $entrega['id']; ?>" class="btn btn-danger" 
                       onclick="return confirm('¿Está seguro de que desea eliminar esta entrega?');">Eliminar</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="detail-value">
    <?php 
    $fecha_formateada = '';
    if ($entrega['fecha_entrega'] && strtotime($entrega['fecha_entrega'])) {
        $fecha_formateada = date('d/m/Y', strtotime($entrega['fecha_entrega']));
    } else {
        $fecha_formateada = 'Fecha no válida';
    }
    echo htmlspecialchars($fecha_formateada, ENT_QUOTES, 'UTF-8'); 
    ?>
</div>

<!-- En todas las salidas, aplica htmlspecialchars -->
<div class="detail-value"><?php echo htmlspecialchars($entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)', ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['cantidad'], ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['usuario_nombre'] . ' (' . $entrega['username'] . ')', ENT_QUOTES, 'UTF-8'); ?></div>

<!-- En la sección de beneficiario -->
<div class="detail-value"><?php echo htmlspecialchars($entrega['cedula'], ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos'], ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['telefono'] ?: 'No especificado', ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['familiares'], ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars('Manzana ' . $entrega['manzana_numero'] . ' - ' . $entrega['manzana_desc'], ENT_QUOTES, 'UTF-8'); ?></div>
<div class="detail-value"><?php echo htmlspecialchars($entrega['direccion'] ?: 'No especificada', ENT_QUOTES, 'UTF-8'); ?></div>

<!-- Observaciones ya están bien -->
<?php if (!empty($entrega['observaciones'])): ?>
    <div class="detail-section">
        <h3>Observaciones</h3>
        <div class="observations">
            <?php echo nl2br(htmlspecialchars($entrega['observaciones'], ENT_QUOTES, 'UTF-8')); ?>
        </div>
    </div>
<?php endif; ?>

<!-- Botones de acción -->
<div class="actions">
    <?php
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'historial_entregas.php';
    ?>
    <a href="<?php echo htmlspecialchars($referer, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-secondary">Volver</a>
    <a href="editar_entrega.php?id=<?php echo (int)$entrega['id']; ?>" class="btn btn-edit">Editar Entrega</a>
    <button onclick="window.print()" class="btn btn-info">Imprimir</button>
    <?php if (in_array($_SESSION['rol'], ['admin', 'supervisor'])): ?>
        <a href="eliminar_entrega.php?id=<?php echo (int)$entrega['id']; ?>" class="btn btn-danger" 
           onclick="return confirm('¿Está seguro de que desea eliminar esta entrega? Esta acción no se puede deshacer.');">Eliminar</a>
    <?php endif; ?>
</div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>