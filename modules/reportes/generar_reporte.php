<?php
require_once 'includes/config_sistema.php';
$config = getConfiguracionSistema($pdo);
echo $config['nombre_institucion'];
?>
<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Obtener parámetros
$type = isset($_GET['type']) ? $_GET['type'] : '';
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$manzana_id = isset($_GET['manzana_id']) ? $_GET['manzana_id'] : '';

// Validar tipo de reporte
if (!in_array($type, ['comunidad', 'manzana'])) {
    die("Tipo de reporte no válido");
}

// Generar reporte según el tipo
if ($type == 'comunidad') {
    generar_reporte_comunidad($format, $fecha_inicio, $fecha_fin);
} elseif ($type == 'manzana') {
    generar_reporte_manzana($format, $manzana_id, $fecha_inicio, $fecha_fin);
}

function generar_reporte_comunidad($format, $fecha_inicio, $fecha_fin) {
    global $pdo;
    
    // Obtener datos del reporte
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
    
    // Configurar headers según el formato
    if ($format == 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="reporte_comunidad_' . date('Y-m-d') . '.pdf"');
        
        // Generar contenido PDF (simplificado - en producción usarías una librería como TCPDF)
        echo generar_pdf_comunidad($resumen_manzanas, $fecha_inicio, $fecha_fin);
    } else {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="reporte_comunidad_' . date('Y-m-d') . '.xls"');
        
        // Generar contenido Excel
        echo generar_excel_comunidad($resumen_manzanas, $fecha_inicio, $fecha_fin);
    }
}

function generar_reporte_manzana($format, $manzana_id, $fecha_inicio, $fecha_fin) {
    global $pdo;
    
    // Obtener información de la manzana
    $stmt = $pdo->prepare("SELECT * FROM manzanas WHERE id = ?");
    $stmt->execute([$manzana_id]);
    $manzana = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$manzana) {
        die("Manzana no encontrada");
    }
    
    // Obtener entregas por tipo de cilindro
    $stmt = $pdo->prepare("SELECT tc.capacidad, COUNT(e.id) as cantidad, SUM(e.cantidad) as total_cilindros
                          FROM entregas e
                          INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                          INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                          WHERE b.manzana_id = ? AND e.fecha_entrega BETWEEN ? AND ?
                          GROUP BY tc.capacidad
                          ORDER BY tc.capacidad");
    $stmt->execute([$manzana_id, $fecha_inicio, $fecha_fin]);
    $reporte_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener beneficiarios con sus entregas
    $stmt = $pdo->prepare("SELECT b.cedula, b.nombres, b.apellidos, 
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
    
    // Configurar headers según el formato
    if ($format == 'pdf') {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="reporte_manzana_' . $manzana['numero'] . '_' . date('Y-m-d') . '.pdf"');
        
        // Generar contenido PDF (simplificado)
        echo generar_pdf_manzana($manzana, $reporte_data, $beneficiarios, $fecha_inicio, $fecha_fin);
    } else {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="reporte_manzana_' . $manzana['numero'] . '_' . date('Y-m-d') . '.xls"');
        
        // Generar contenido Excel
        echo generar_excel_manzana($manzana, $reporte_data, $beneficiarios, $fecha_inicio, $fecha_fin);
    }
}

function generar_pdf_comunidad($resumen_manzanas, $fecha_inicio, $fecha_fin) {
    // En una implementación real, usarías una librería como TCPDF o Dompdf
    // Esta es una simulación básica
    
    $html = '<h1>Reporte de Entregas - Comunidad Completa</h1>';
    $html .= '<p>Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($fecha_fin)) . '</p>';
    $html .= '<table border="1" cellpadding="5">';
    $html .= '<tr><th>Manzana</th><th>10 Kg</th><th>18 Kg</th><th>27 Kg</th><th>43 Kg</th><th>Total</th></tr>';
    
    foreach ($resumen_manzanas as $manzana => $totales) {
        $html .= '<tr>';
        $html .= '<td>' . $manzana . '</td>';
        $html .= '<td>' . $totales['10kg'] . '</td>';
        $html .= '<td>' . $totales['18kg'] . '</td>';
        $html .= '<td>' . $totales['27kg'] . '</td>';
        $html .= '<td>' . $totales['43kg'] . '</td>';
        $html .= '<td><strong>' . $totales['total'] . '</strong></td>';
        $html .= '</tr>';
    }
    
    $html .= '</table>';
    $html .= '<p>Reporte generado el: ' . date('d/m/Y H:i:s') . '</p>';
    
    return $html;
}

function generar_excel_comunidad($resumen_manzanas, $fecha_inicio, $fecha_fin) {
    $output = "Reporte de Entregas - Comunidad Completa\n";
    $output .= "Período: " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "\n\n";
    $output .= "Manzana\t10 Kg\t18 Kg\t27 Kg\t43 Kg\tTotal\n";
    
    foreach ($resumen_manzanas as $manzana => $totales) {
        $output .= $manzana . "\t";
        $output .= $totales['10kg'] . "\t";
        $output .= $totales['18kg'] . "\t";
        $output .= $totales['27kg'] . "\t";
        $output .= $totales['43kg'] . "\t";
        $output .= $totales['total'] . "\n";
    }
    
    $output .= "\nReporte generado el: " . date('d/m/Y H:i:s');
    
    return $output;
}

function generar_pdf_manzana($manzana, $reporte_data, $beneficiarios, $fecha_inicio, $fecha_fin) {
    $html = '<h1>Reporte de Entregas - Manzana ' . $manzana['numero'] . '</h1>';
    $html .= '<p>Descripción: ' . $manzana['descripcion'] . '</p>';
    $html .= '<p>Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($fecha_fin)) . '</p>';
    
    $html .= '<h2>Resumen por Tipo de Cilindro</h2>';
    $html .= '<table border="1" cellpadding="5">';
    $html .= '<tr><th>Tipo</th><th>Entregas</th><th>Total Cilindros</th></tr>';
    
    $total_entregas = 0;
    $total_cilindros = 0;
    
    foreach ($reporte_data as $item) {
        $html .= '<tr>';
        $html .= '<td>' . $item['capacidad'] . ' Kg</td>';
        $html .= '<td>' . $item['cantidad'] . '</td>';
        $html .= '<td>' . $item['total_cilindros'] . '</td>';
        $html .= '</tr>';
        
        $total_entregas += $item['cantidad'];
        $total_cilindros += $item['total_cilindros'];
    }
    
    $html .= '<tr><td><strong>Total</strong></td><td><strong>' . $total_entregas . '</strong></td><td><strong>' . $total_cilindros . '</strong></td></tr>';
    $html .= '</table>';
    
    $html .= '<h2>Detalle por Beneficiario</h2>';
    $html .= '<table border="1" cellpadding="5">';
    $html .= '<tr><th>Cédula</th><th>Beneficiario</th><th>10 Kg</th><th>18 Kg</th><th>27 Kg</th><th>43 Kg</th><th>Total</th></tr>';
    
    foreach ($beneficiarios as $beneficiario) {
        $html .= '<tr>';
        $html .= '<td>' . $beneficiario['cedula'] . '</td>';
        $html .= '<td>' . $beneficiario['nombres'] . ' ' . $beneficiario['apellidos'] . '</td>';
        $html .= '<td>' . ($beneficiario['cilindros_10kg'] ?: '0') . '</td>';
        $html .= '<td>' . ($beneficiario['cilindros_18kg'] ?: '0') . '</td>';
        $html .= '<td>' . ($beneficiario['cilindros_27kg'] ?: '0') . '</td>';
        $html .= '<td>' . ($beneficiario['cilindros_43kg'] ?: '0') . '</td>';
        $html .= '<td>' . $beneficiario['total_entregas'] . '</td>';
        $html .= '</tr>';
    }
    
    $html .= '</table>';
    $html .= '<p>Reporte generado el: ' . date('d/m/Y H:i:s') . '</p>';
    
    return $html;
}

function generar_excel_manzana($manzana, $reporte_data, $beneficiarios, $fecha_inicio, $fecha_fin) {
    $output = "Reporte de Entregas - Manzana " . $manzana['numero'] . "\n";
    $output .= "Descripción: " . $manzana['descripcion'] . "\n";
    $output .= "Período: " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin)) . "\n\n";
    
    $output .= "Resumen por Tipo de Cilindro\n";
    $output .= "Tipo\tEntregas\tTotal Cilindros\n";
    
    $total_entregas = 0;
    $total_cilindros = 0;
    
    foreach ($reporte_data as $item) {
        $output .= $item['capacidad'] . " Kg\t";
        $output .= $item['cantidad'] . "\t";
        $output .= $item['total_cilindros'] . "\n";
        
        $total_entregas += $item['cantidad'];
        $total_cilindros += $item['total_cilindros'];
    }
    
    $output .= "Total\t" . $total_entregas . "\t" . $total_cilindros . "\n\n";
    
    $output .= "Detalle por Beneficiario\n";
    $output .= "Cédula\tBeneficiario\t10 Kg\t18 Kg\t27 Kg\t43 Kg\tTotal\n";
    
    foreach ($beneficiarios as $beneficiario) {
        $output .= $beneficiario['cedula'] . "\t";
        $output .= $beneficiario['nombres'] . " " . $beneficiario['apellidos'] . "\t";
        $output .= ($beneficiario['cilindros_10kg'] ?: '0') . "\t";
        $output .= ($beneficiario['cilindros_18kg'] ?: '0') . "\t";
        $output .= ($beneficiario['cilindros_27kg'] ?: '0') . "\t";
        $output .= ($beneficiario['cilindros_43kg'] ?: '0') . "\t";
        $output .= $beneficiario['total_entregas'] . "\n";
    }
    
    $output .= "\nReporte generado el: " . date('d/m/Y H:i:s');
    
    return $output;
}