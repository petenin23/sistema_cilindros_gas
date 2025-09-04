<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Validar y sanitizar parámetros
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
if (!strtotime($fecha_inicio)) $fecha_inicio = date('Y-m-01');

$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');
if (!strtotime($fecha_fin)) $fecha_fin = date('Y-m-d');

// Asegurar orden de fechas
if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
    $temp = $fecha_inicio;
    $fecha_inicio = $fecha_fin;
    $fecha_fin = $temp;
}

$manzana_id = isset($_GET['manzana_id']) ? $_GET['manzana_id'] : '';
if (!empty($manzana_id) && !is_numeric($manzana_id)) $manzana_id = '';

$beneficiario_id = isset($_GET['beneficiario_id']) ? $_GET['beneficiario_id'] : '';
if (!empty($beneficiario_id) && !is_numeric($beneficiario_id)) $beneficiario_id = '';

// Paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 20;
$offset = ($pagina - 1) * $por_pagina;

// Construir consulta
$sql = "SELECT e.*, 
               b.cedula, b.nombres, b.apellidos, 
               m.numero as manzana_numero,
               tc.capacidad,
               u.nombre as usuario_nombre
        FROM entregas e
        INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
        INNER JOIN manzanas m ON b.manzana_id = m.id
        INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
        INNER JOIN usuarios u ON e.usuario_id = u.id
        WHERE e.fecha_entrega BETWEEN :fecha_inicio AND :fecha_fin";

$params = [':fecha_inicio' => $fecha_inicio, ':fecha_fin' => $fecha_fin];

if (!empty($manzana_id)) {
    $sql .= " AND b.manzana_id = :manzana_id";
    $params[':manzana_id'] = $manzana_id;
}

if (!empty($beneficiario_id)) {
    $sql .= " AND e.beneficiario_id = :beneficiario_id";
    $params[':beneficiario_id'] = $beneficiario_id;
}

$sql .= " ORDER BY e.fecha_entrega DESC, e.id DESC LIMIT :limit OFFSET :offset";
$params[':limit'] = $por_pagina;
$params[':offset'] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Contar total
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

// Obtener listas para filtros
$manzanas = $pdo->query("SELECT * FROM manzanas ORDER BY numero")->fetchAll();
$beneficiarios = $pdo->query("SELECT id, cedula, nombres, apellidos FROM beneficiarios ORDER BY apellidos, nombres")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Entregas - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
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
        
        .actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
        }
        
        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <h1>Historial de Entregas</h1>
        
        <div class="actions">
            <a href="nueva_entrega.php" class="btn btn-primary">Nueva Entrega</a>
            <a href="reporte_entregas.php" class="btn btn-info">Generar Reporte</a>
        </div>
        
        <div class="filters">
            <h3>Filtrar Entregas</h3>
            <form method="GET" class="filter-form">
                <div class="form-group">
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                </div>
                
                <div class="form-group">
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                </div>
                
                <div class="form-group">
                    <label for="manzana_id">Manzana:</label>
                    <select id="manzana_id" name="manzana_id">
                        <option value="">Todas las manzanas</option>
                        <?php foreach ($manzanas as $manzana): ?>
                            <option value="<?php echo $manzana['id']; ?>" 
                                <?php echo ($manzana_id == $manzana['id']) ? 'selected' : ''; ?>>
                                Manzana <?php echo $manzana['numero']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="beneficiario_id">Beneficiario:</label>
                    <select id="beneficiario_id" name="beneficiario_id">
                        <option value="">Todos los beneficiarios</option>
                        <?php foreach ($beneficiarios as $benef): ?>
                            <option value="<?php echo $benef['id']; ?>" 
                                <?php echo ($beneficiario_id == $benef['id']) ? 'selected' : ''; ?>>
                                <?php echo $benef['cedula'] . ' - ' . $benef['nombres'] . ' ' . $benef['apellidos']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="historial_entregas.php" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Beneficiario</th>
                        <th>Manzana</th>
                        <th>Cilindro</th>
                        <th>Cantidad</th>
                        <th>Registrado por</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($entregas) > 0): ?>
                        <?php foreach ($entregas as $entrega): ?>
                            <tr>
                                <td><?php echo $entrega['id']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($entrega['fecha_entrega'])); ?></td>
                                <td>
                                    <?php echo $entrega['cedula']; ?><br>
                                    <small><?php echo $entrega['nombres'] . ' ' . $entrega['apellidos']; ?></small>
                                </td>
                                <td>Mz. <?php echo $entrega['manzana_numero']; ?></td>
                                <td><?php echo $entrega['capacidad']; ?> Kg</td>
                                <td><?php echo $entrega['cantidad']; ?></td>
                                <td><?php echo $entrega['usuario_nombre']; ?></td>
                                <td>
                                    <a href="detalle_entrega.php?id=<?php echo $entrega['id']; ?>" class="btn btn-sm btn-info">Ver</a>
                                    <a href="editar_entrega.php?id=<?php echo $entrega['id']; ?>" class="btn btn-sm btn-edit">Editar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center">No se encontraron entregas</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (count($entregas) > 0): ?>
            <div class="summary">
                <p><strong>Total de entregas:</strong> <?php echo count($entregas); ?></p>
            </div>
        <?php endif; ?>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>