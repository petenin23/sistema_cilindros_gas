<?php
require_once '../includes/auth_check.php';
require_once '../database/conexion.php';

// Verificar permisos (solo roles administrativos)
if (!in_array($_SESSION['rol'], ['admin', 'supervisor', 'auditor'])) {
    header('Location: ../dashboard.php');
    exit();
}

// Obtener parámetros de filtrado
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-d', strtotime('-30 days'));
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
$usuario_id = isset($_GET['usuario_id']) ? $_GET['usuario_id'] : '';
$accion = isset($_GET['accion']) ? $_GET['accion'] : '';
$exportar = isset($_GET['exportar']) ? $_GET['exportar'] : '';

// Validar fechas
if (!strtotime($fecha_inicio)) $fecha_inicio = date('Y-m-d', strtotime('-30 days'));
if (!strtotime($fecha_fin)) $fecha_fin = date('Y-m-d');
if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
    $temp = $fecha_inicio;
    $fecha_inicio = $fecha_fin;
    $fecha_fin = $temp;
}

// Validar usuario_id
if (!empty($usuario_id) && !is_numeric($usuario_id)) $usuario_id = '';

// Obtener lista de usuarios para filtro
$stmt_usuarios = $pdo->query("SELECT id, username, nombre FROM usuarios ORDER BY nombre");
$usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

// Obtener acciones únicas para filtro
$stmt_acciones = $pdo->query("SELECT DISTINCT accion FROM logs_acciones ORDER BY accion");
$acciones = $stmt_acciones->fetchAll(PDO::FETCH_COLUMN);

// Construir consulta base
$sql = "SELECT l.*, u.username, u.nombre as nombre_usuario
        FROM logs_acciones l
        INNER JOIN usuarios u ON l.usuario_id = u.id
        WHERE DATE(l.fecha) BETWEEN :fecha_inicio AND :fecha_fin";

$params = [':fecha_inicio' => $fecha_inicio, ':fecha_fin' => $fecha_fin];

// Añadir filtros adicionales
if (!empty($usuario_id)) {
    $sql .= " AND l.usuario_id = :usuario_id";
    $params[':usuario_id'] = $usuario_id;
}

if (!empty($accion)) {
    $sql .= " AND l.accion = :accion";
    $params[':accion'] = $accion;
}

$sql .= " ORDER BY l.fecha DESC";

// Si es exportación, obtener todos los registros
if ($exportar) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Si no es exportación, aplicar paginación
    $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    $por_pagina = 20;
    $offset = ($pagina - 1) * $por_pagina;
    
    $sql_paginado = $sql . " LIMIT :limit OFFSET :offset";
    $params_paginado = $params + [':limit' => $por_pagina, ':offset' => $offset];
    
    $stmt = $pdo->prepare($sql_paginado);
    $stmt->execute($params_paginado);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Contar total para paginador
    $count_sql = "SELECT COUNT(*) FROM logs_acciones l
                  WHERE DATE(l.fecha) BETWEEN :fecha_inicio AND :fecha_fin";
    
    $count_params = [':fecha_inicio' => $fecha_inicio, ':fecha_fin' => $fecha_fin];
    
    if (!empty($usuario_id)) {
        $count_sql .= " AND l.usuario_id = :usuario_id";
        $count_params[':usuario_id'] = $usuario_id;
    }
    
    if (!empty($accion)) {
        $count_sql .= " AND l.accion = :accion";
        $count_params[':accion'] = $accion;
    }
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($count_params);
    $total_logs = $count_stmt->fetchColumn();
    $total_paginas = ceil($total_logs / $por_pagina);
}

// Registrar consulta de logs (meta-auditoría)
$stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
$stmt_log->execute([
    $_SESSION['user_id'],
    'CONSULTAR_LOGS',
    "Filtros: fecha_inicio=$fecha_inicio, fecha_fin=$fecha_fin, usuario_id=$usuario_id, accion=$accion"
]);

// Si es exportación, generar archivo
if ($exportar === 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="logs_sistema_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Fecha y Hora</th><th>Usuario</th><th>Acción</th><th>Detalle</th></tr>";
    
    foreach ($logs as $log) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($log['id']) . "</td>";
        echo "<td>" . htmlspecialchars($log['fecha']) . "</td>";
        echo "<td>" . htmlspecialchars($log['nombre_usuario'] . ' (' . $log['username'] . ')') . "</td>";
        echo "<td>" . htmlspecialchars($log['accion']) . "</td>";
        echo "<td>" . htmlspecialchars($log['detalle']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit();
}

if ($exportar === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="logs_sistema_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Fecha y Hora', 'Usuario', 'Acción', 'Detalle']);
    
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['id'],
            $log['fecha'],
            $log['nombre_usuario'] . ' (' . $log['username'] . ')',
            $log['accion'],
            $log['detalle']
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Actividades - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .logs-container {
            max-width: 1400px;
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
        
        .log-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }
        
        .log-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .log-date {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .log-user {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .log-action {
            background: #e8f4fd;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: bold;
            color: #2980b9;
        }
        
        .log-detail {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            font-family: monospace;
            white-space: pre-wrap;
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
        
        .summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #3498db;
            text-align: center;
            font-weight: bold;
            color: #2c3e50;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            .export-buttons {
                flex-direction: column;
            }
            .log-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="logs-container">
            <h1>Registro de Actividades del Sistema</h1>
            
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
                        <label for="usuario_id">Usuario:</label>
                        <select id="usuario_id" name="usuario_id">
                            <option value="">Todos los usuarios</option>
                            <?php foreach ($usuarios as $usuario): ?>
                                <option value="<?php echo htmlspecialchars($usuario['id'], ENT_QUOTES, 'UTF-8'); ?>" 
                                    <?php echo ($usuario_id == $usuario['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($usuario['nombre'] . ' (' . $usuario['username'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="accion">Acción:</label>
                        <select id="accion" name="accion">
                            <option value="">Todas las acciones</option>
                            <?php foreach ($acciones as $act): ?>
                                <option value="<?php echo htmlspecialchars($act, ENT_QUOTES, 'UTF-8'); ?>" 
                                    <?php echo ($accion == $act) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($act, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="logs.php" class="btn btn-secondary">Limpiar</a>
                    </div>
                </form>
            </div>
            
            <div class="export-buttons">
                <a href="?<?php echo http_build_query(array_merge($_GET, ['exportar' => 'excel'])); ?>" class="btn btn-success">Exportar a Excel</a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['exportar' => 'csv'])); ?>" class="btn btn-info">Exportar a CSV</a>
            </div>
            
            <?php if (isset($total_logs)): ?>
                <div class="summary">
                    Mostrando <?php echo count($logs); ?> de <?php echo $total_logs; ?> registros encontrados
                </div>
            <?php endif; ?>
            
            <?php if (count($logs) > 0): ?>
                <?php foreach ($logs as $log): ?>
                    <div class="log-item">
                        <div class="log-header">
                            <div>
                                <span class="log-user"><?php echo htmlspecialchars($log['nombre_usuario'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="log-action"><?php echo htmlspecialchars($log['accion'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="log-date">
                                <?php echo date('d/m/Y H:i:s', strtotime($log['fecha'])); ?>
                            </div>
                        </div>
                        <div class="log-detail">
                            <?php echo htmlspecialchars($log['detalle'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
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
                    No se encontraron registros con los filtros seleccionados.
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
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