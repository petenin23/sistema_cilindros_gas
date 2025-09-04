<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar que el usuario tenga permisos para ver reportes
if (!in_array($_SESSION['rol'], ['admin', 'supervisor', 'reportes'])) {
    header('Location: ../entregas/historial_entregas.php');
    exit();
}

// Obtener parámetros de filtrado
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$manzana_id = isset($_GET['manzana_id']) ? $_GET['manzana_id'] : '';
$beneficiario_id = isset($_GET['beneficiario_id']) ? $_GET['beneficiario_id'] : '';

// Validar fechas
if (!strtotime($fecha_inicio)) $fecha_inicio = date('Y-m-01');
if (!strtotime($fecha_fin)) $fecha_fin = date('Y-m-d');
if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
    $temp = $fecha_inicio;
    $fecha_inicio = $fecha_fin;
    $fecha_fin = $temp;
}

// Validar IDs
if (!empty($manzana_id) && !is_numeric($manzana_id)) $manzana_id = '';
if (!empty($beneficiario_id) && !is_numeric($beneficiario_id)) $beneficiario_id = '';

// Verificar si es exportación
$exportar = isset($_GET['exportar']) ? $_GET['exportar'] : '';

// Construir la consulta base
$sql = "SELECT e.id, e.fecha_entrega, e.cantidad, e.observaciones,
               b.cedula, b.nombres, b.apellidos, 
               m.numero as manzana_numero, m.descripcion as manzana_desc,
               tc.capacidad, tc.descripcion as tipo_cilindro,
               u.nombre as usuario_nombre
        FROM entregas e
        INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
        INNER JOIN manzanas m ON b.manzana_id = m.id
        INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
        INNER JOIN usuarios u ON e.usuario_id = u.id
        WHERE e.fecha_entrega BETWEEN :fecha_inicio AND :fecha_fin";

$params = [':fecha_inicio' => $fecha_inicio, ':fecha_fin' => $fecha_fin];

// Añadir filtros adicionales
if (!empty($manzana_id)) {
    $sql .= " AND b.manzana_id = :manzana_id";
    $params[':manzana_id'] = $manzana_id;
}

if (!empty($beneficiario_id)) {
    $sql .= " AND e.beneficiario_id = :beneficiario_id";
    $params[':beneficiario_id'] = $beneficiario_id;
}

$sql .= " ORDER BY e.fecha_entrega DESC, e.id DESC";

// Si es exportación, obtener todos los registros
if ($exportar) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Si no es exportación, aplicar paginación
    $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    $por_pagina = 20;
    $offset = ($pagina - 1) * $por_pagina;
    
    $sql_paginado = $sql . " LIMIT :limit OFFSET :offset";
    $params_paginado = $params + [':limit' => $por_pagina, ':offset' => $offset];
    
    $stmt = $pdo->prepare($sql_paginado);
    $stmt->execute($params_paginado);
    $entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Contar total para paginador
    $count_sql = "SELECT COUNT(*) FROM entregas e
                  INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                  WHERE e.fecha_entrega BETWEEN :fecha_inicio AND :fecha_fin";
    
    $count_params = [':fecha_inicio' => $fecha_inicio, ':fecha_fin' => $fecha_fin];
    
    if (!empty($manzana_id)) {
        $count_sql .= " AND b.manzana_id = :manzana_id";
        $count_params[':manzana_id'] = $manzana_id;
    }
    
    if (!empty($beneficiario_id)) {
        $count_sql .= " AND e.beneficiario_id = :beneficiario_id";
        $count_params[':beneficiario_id'] = $beneficiario_id;
    }
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($count_params);
    $total_entregas = $count_stmt->fetchColumn();
    $total_paginas = ceil($total_entregas / $por_pagina);
}

// Calcular totales
$total_cilindros = 0;
$tipos_resumen = [];
foreach ($entregas as $entrega) {
    $total_cilindros += $entrega['cantidad'];
    $tipo_key = $entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)';
    if (!isset($tipos_resumen[$tipo_key])) {
        $tipos_resumen[$tipo_key] = 0;
    }
    $tipos_resumen[$tipo_key] += $entrega['cantidad'];
}

// Si es exportación, generar archivo
if ($exportar === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="reporte_entregas_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Fecha</th><th>Beneficiario</th><th>Cédula</th><th>Manzana</th><th>Tipo Cilindro</th><th>Cantidad</th><th>Registrado por</th><th>Observaciones</th></tr>";
    
    foreach ($entregas as $entrega) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($entrega['id']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['fecha_entrega']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['cedula']) . "</td>";
        echo "<td>" . htmlspecialchars('Mz. ' . $entrega['manzana_numero']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)') . "</td>";
        echo "<td>" . htmlspecialchars($entrega['cantidad']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['usuario_nombre']) . "</td>";
        echo "<td>" . htmlspecialchars($entrega['observaciones']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit();
}

if ($exportar === 'pdf') {
    // Para PDF, necesitarías una librería como TCPDF o FPDF
    // Aquí te muestro cómo sería con TCPDF (debes instalarlo primero)
    
    require_once '../../vendor/tcpdf/tcpdf.php'; // Asegúrate de tener TCPDF instalado
    
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor($_SESSION['nombre']);
    $pdf->SetTitle('Reporte de Entregas');
    $pdf->SetSubject('Reporte de Entregas de Cilindros de Gas');
    $pdf->SetKeywords('TCPDF, PDF, reporte, entregas, cilindros, gas');
    
    $pdf->setHeaderData('', 0, 'Reporte de Entregas de Cilindros de Gas', 
                       'Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)));
    
    $pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
    $pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
    $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
    $pdf->AddPage();
    
    $html = '<h2 style="text-align:center;">Reporte de Entregas</h2>';
    $html .= '<p><strong>Período:</strong> ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)) . '</p>';
    $html .= '<p><strong>Total de entregas:</strong> ' . count($entregas) . '</p>';
    $html .= '<p><strong>Total de cilindros entregados:</strong> ' . $total_cilindros . '</p>';
    
    $html .= '<table border="1" cellpadding="5" style="width:100%; border-collapse:collapse;">';
    $html .= '<tr style="background-color:#f2f2f2;">
                <th>ID</th>
                <th>Fecha</th>
                <th>Beneficiario</th>
                <th>Cédula</th>
                <th>Manzana</th>
                <th>Tipo Cilindro</th>
                <th>Cantidad</th>
                <th>Registrado por</th>
                <th>Observaciones</th>
              </tr>';
    
    foreach ($entregas as $entrega) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($entrega['id']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['fecha_entrega']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['cedula']) . '</td>';
        $html .= '<td>' . htmlspecialchars('Mz. ' . $entrega['manzana_numero']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)') . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['cantidad']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['usuario_nombre']) . '</td>';
        $html .= '<td>' . htmlspecialchars($entrega['observaciones']) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</table>';
    
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('reporte_entregas_' . date('Y-m-d') . '.pdf', 'D');
    exit();
}

// Obtener listas para filtros
$manzanas = $pdo->query("SELECT * FROM manzanas ORDER BY numero")->fetchAll();
$beneficiarios = $pdo->query("SELECT id, cedula, nombres, apellidos FROM beneficiarios ORDER BY apellidos, nombres")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Entregas - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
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
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #3498db;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .summary-item {
            padding: 10px;
            background: white;
            border-radius: 4px;
            text-align: center;
        }
        
        .summary-label {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .types-summary {
            margin-top: 15px;
        }
        
        .types-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .type-item {
            padding: 8px;
            background: #e8f4fd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .pagination a {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #3498db;
            border-radius: 4px;
        }
        
        .pagination a.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        @media (max-width: 768px) {
            .filter-form {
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
        <div class="report-container">
            <h1>Reporte de Entregas</h1>
            
            <div class="filters">
                <h3>Filtros</h3>
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha Inicio:</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" 
                               value="<?php echo htmlspecialchars($fecha_inicio, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_fin">Fecha Fin:</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" 
                               value="<?php echo htmlspecialchars($fecha_fin, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="manzana_id">Manzana:</label>
                        <select id="manzana_id" name="manzana_id">
                            <option value="">Todas las manzanas</option>
                            <?php foreach ($manzanas as $manzana): ?>
                                <option value="<?php echo htmlspecialchars($manzana['id'], ENT_QUOTES, 'UTF-8'); ?>" 
                                    <?php echo ($manzana_id == $manzana['id']) ? 'selected' : ''; ?>>
                                    Manzana <?php echo htmlspecialchars($manzana['numero'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="beneficiario_id">Beneficiario:</label>
                        <select id="beneficiario_id" name="beneficiario_id">
                            <option value="">Todos los beneficiarios</option>
                            <?php foreach ($beneficiarios as $benef): ?>
                                <option value="<?php echo htmlspecialchars($benef['id'], ENT_QUOTES, 'UTF-8'); ?>" 
                                    <?php echo ($beneficiario_id == $benef['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($benef['cedula'] . ' - ' . $benef['nombres'] . ' ' . $benef['apellidos'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Generar Reporte</button>
                        <a href="reporte_entregas.php" class="btn btn-secondary">Limpiar</a>
                    </div>
                </form>
            </div>
            
            <div class="export-buttons">
                <a href="?<?php echo http_build_query(array_merge($_GET, ['exportar' => 'excel'])); ?>" class="btn btn-success">Exportar a Excel</a>
                <?php if (class_exists('TCPDF')): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['exportar' => 'pdf'])); ?>" class="btn btn-danger">Exportar a PDF</a>
                <?php else: ?>
                    <button class="btn btn-danger" disabled>PDF no disponible</button>
                <?php endif; ?>
            </div>
            
            <?php if (count($entregas) > 0): ?>
                <div class="summary">
                    <h3>Resumen del Reporte</h3>
                    <div class="summary-grid">
                        <div class="summary-item">
                            <div class="summary-label">Total de Entregas</div>
                            <div class="summary-value"><?php echo count($entregas); ?></div>
                        </div>
                        <div class="summary-item">
                            <div class="summary-label">Total de Cilindros</div>
                            <div class="summary-value"><?php echo $total_cilindros; ?></div>
                        </div>
                    </div>
                    
                    <div class="types-summary">
                        <h4>Distribución por Tipo de Cilindro</h4>
                        <div class="types-grid">
                            <?php foreach ($tipos_resumen as $tipo => $cantidad): ?>
                                <div class="type-item">
                                    <strong><?php echo htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo $cantidad; ?> cilindros
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Beneficiario</th>
                                <th>Cédula</th>
                                <th>Manzana</th>
                                <th>Tipo Cilindro</th>
                                <th>Cantidad</th>
                                <th>Registrado por</th>
                                <th>Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entregas as $entrega): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($entrega['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($entrega['fecha_entrega'])); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['cedula'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>Mz. <?php echo htmlspecialchars($entrega['manzana_numero'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['cantidad'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['usuario_nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($entrega['observaciones'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (isset($total_paginas) && $total_paginas > 1): ?>
                    <div class="pagination">
                        <?php if ($pagina > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])); ?>">&laquo; Anterior</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $i])); ?>" 
                               class="<?php echo $i == $pagina ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                        
                        <?php if ($pagina < $total_paginas): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])); ?>">Siguiente &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="alert alert-info">
                    No se encontraron entregas con los filtros seleccionados.
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.filter-form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const fechaInicio = document.getElementById('fecha_inicio').value;
                const fechaFin = document.getElementById('fecha_fin').value;
                
                if (fechaInicio && fechaFin && fechaInicio > fechaFin) {
                    alert('La fecha de inicio no puede ser mayor que la fecha de fin.');
                    e.preventDefault();
                }
            });
        }
    });
    </script>
</body>
</html>