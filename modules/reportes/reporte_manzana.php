<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Obtener parámetros de filtro
$manzana_id = isset($_GET['manzana_id']) ? $_GET['manzana_id'] : '';
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Obtener lista de manzanas
$manzanas = $pdo->query("SELECT * FROM manzanas ORDER BY numero")->fetchAll();

// Inicializar variables
$reporte_data = [];
$manzana_seleccionada = null;
$total_entregas = 0;

// Si se seleccionó una manzana, generar el reporte
if (!empty($manzana_id)) {
    // Obtener información de la manzana seleccionada
    $stmt = $pdo->prepare("SELECT * FROM manzanas WHERE id = ?");
    $stmt->execute([$manzana_id]);
    $manzana_seleccionada = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Obtener entregas por tipo de cilindro para la manzana seleccionada
    $stmt = $pdo->prepare("SELECT tc.capacidad, COUNT(e.id) as cantidad, SUM(e.cantidad) as total_cilindros
                          FROM entregas e
                          INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                          INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                          WHERE b.manzana_id = ? AND e.fecha_entrega BETWEEN ? AND ?
                          GROUP BY tc.capacidad
                          ORDER BY tc.capacidad");
    $stmt->execute([$manzana_id, $fecha_inicio, $fecha_fin]);
    $reporte_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular total de entregas
    foreach ($reporte_data as $item) {
        $total_entregas += $item['total_cilindros'];
    }
    
    // Obtener beneficiarios de la manzana con sus entregas
    $stmt = $pdo->prepare("SELECT b.id, b.cedula, b.nombres, b.apellidos, 
                                  COUNT(e.id) as total_entregas,
                                  SUM(CASE WHEN tc.capacidad = 10 THEN e.cantidad ELSE 0 END) as cilindros_10kg,
                                  SUM(CASE WHEN tc.capacidad = 18 THEN e.cantidad ELSE 0 END) as cilindros_18kg,
                                  SUM(CASE WHEN tc.capacidad = 27 THEN e.cantidad ELSE 0 END) as cilindros_27kg,
                                  SUM(CASE WHEN tc.capacidad = 43 THEN e.cantidad ELSE 0 END) as cilindros_43kg
                           FROM beneficiarios b
                           LEFT JOIN entregas e ON b.id = e.beneficiario_id AND e.fecha_entrega BETWEEN ? AND ?
                           LEFT JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                           WHERE b.manzana_id = ?
                           GROUP BY b.id
                           ORDER BY b.apellidos, b.nombres");
    $stmt->execute([$fecha_inicio, $fecha_fin, $manzana_id]);
    $beneficiarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte por Manzana - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .report-header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #3498db;
            margin: 10px 0;
        }
        
        .table-responsive {
            overflow-x: auto;
            margin-bottom: 20px;
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .export-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <h1>Reporte por Manzana</h1>
        
        <div class="filters">
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="manzana_id">Manzana:</label>
                    <select id="manzana_id" name="manzana_id" required>
                        <option value="">Seleccione una manzana</option>
                        <?php foreach ($manzanas as $manzana): ?>
                            <option value="<?php echo $manzana['id']; ?>" 
                                <?php echo ($manzana_id == $manzana['id']) ? 'selected' : ''; ?>>
                                Manzana <?php echo $manzana['numero']; ?> - <?php echo $manzana['descripcion']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                </div>
                
                <div class="form-group">
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Generar Reporte</button>
                    <a href="reporte_manzana.php" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>
        
        <?php if (!empty($manzana_id) && $manzana_seleccionada): ?>
            <div class="report-header">
                <h2>Manzana <?php echo $manzana_seleccionada['numero']; ?> - <?php echo $manzana_seleccionada['descripcion']; ?></h2>
                <p>Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></p>
                
                <div class="export-buttons">
                    <a href="generar_reporte.php?type=manzana&manzana_id=<?php echo $manzana_id; ?>&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" 
                       class="btn btn-info" target="_blank">Exportar a PDF</a>
                    <a href="generar_reporte.php?type=manzana&manzana_id=<?php echo $manzana_id; ?>&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>&format=excel" 
                       class="btn btn-success" target="_blank">Exportar a Excel</a>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Entregas</h3>
                    <div class="stat-number"><?php echo $total_entregas; ?></div>
                    <p>Cilindros entregados</p>
                </div>
                
                <?php foreach ($reporte_data as $item): ?>
                    <div class="stat-card">
                        <h3>Cilindros <?php echo $item['capacidad']; ?> Kg</h3>
                        <div class="stat-number"><?php echo $item['total_cilindros']; ?></div>
                        <p>Entregas: <?php echo $item['cantidad']; ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <h3>Detalle por Beneficiario</h3>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Cédula</th>
                            <th>Beneficiario</th>
                            <th>10 Kg</th>
                            <th>18 Kg</th>
                            <th>27 Kg</th>
                            <th>43 Kg</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($beneficiarios) > 0): ?>
                            <?php foreach ($beneficiarios as $beneficiario): ?>
                                <tr>
                                    <td><?php echo $beneficiario['cedula']; ?></td>
                                    <td><?php echo $beneficiario['nombres'] . ' ' . $beneficiario['apellidos']; ?></td>
                                    <td><?php echo $beneficiario['cilindros_10kg'] ?: '0'; ?></td>
                                    <td><?php echo $beneficiario['cilindros_18kg'] ?: '0'; ?></td>
                                    <td><?php echo $beneficiario['cilindros_27kg'] ?: '0'; ?></td>
                                    <td><?php echo $beneficiario['cilindros_43kg'] ?: '0'; ?></td>
                                    <td><strong><?php echo $beneficiario['total_entregas']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No hay entregas para esta manzana en el período seleccionado</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif (!empty($manzana_id)): ?>
            <div class="alert alert-error">
                No se encontró la manzana seleccionada.
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                Seleccione una manzana y período para generar el reporte.
            </div>
        <?php endif; ?>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>