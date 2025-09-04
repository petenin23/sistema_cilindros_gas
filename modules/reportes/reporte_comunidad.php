<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Obtener parámetros de filtro
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

$stmt = $pdo->prepare("SELECT m.numero as manzana, 
                              tc.capacidad, 
                              COUNT(e.id) as cantidad,
                              SUM(e.cantidad) as total_cilindros
                       FROM entregas e
                       INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                       INNER JOIN manzanas m ON b.manzana_id = m.id
                       INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                       WHERE e.fecha_entrega BETWEEN ? AND ?
                       GROUP BY m.numero, tc.capacidad
                       ORDER BY m.numero, tc.capacidad");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar por manzana para el resumen
$resumen_manzanas = [];
foreach ($entregas as $entrega) {
    $manzana = $entrega['manzana'];
    if (!isset($resumen_manzanas[$manzana])) {
        $resumen_manzanas[$manzana] = [
            '10kg' => 0,
            '18kg' => 0,
            '27kg' => 0,
            '43kg' => 0,
            'total' => 0
        ];
    }
    
    $key = $entrega['capacidad'] . 'kg';
    $resumen_manzanas[$manzana][$key] = $entrega['total_cilindros'];
    $resumen_manzanas[$manzana]['total'] += $entrega['total_cilindros'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de la Comunidad</title>
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <h1>Reporte de Entregas - Comunidad Completa</h1>
        
        <div class="filters">
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                </div>
                <div class="form-group">
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                </div>
                <button type="submit" class="btn btn-primary">Filtrar</button>
                <a href="generar_reporte.php?type=comunidad&fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" 
                   class="btn btn-info" target="_blank">Exportar PDF</a>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Manzana</th>
                        <th>10 Kg</th>
                        <th>18 Kg</th>
                        <th>27 Kg</th>
                        <th>43 Kg</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resumen_manzanas as $manzana => $totales): ?>
                    <tr>
                        <td><?php echo $manzana; ?></td>
                        <td><?php echo $totales['10kg']; ?></td>
                        <td><?php echo $totales['18kg']; ?></td>
                        <td><?php echo $totales['27kg']; ?></td>
                        <td><?php echo $totales['43kg']; ?></td>
                        <td><strong><?php echo $totales['total']; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>TOTAL GENERAL</th>
                        <th><?php echo array_sum(array_column($resumen_manzanas, '10kg')); ?></th>
                        <th><?php echo array_sum(array_column($resumen_manzanas, '18kg')); ?></th>
                        <th><?php echo array_sum(array_column($resumen_manzanas, '27kg')); ?></th>
                        <th><?php echo array_sum(array_column($resumen_manzanas, '43kg')); ?></th>
                        <th><?php echo array_sum(array_column($resumen_manzanas, 'total')); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>