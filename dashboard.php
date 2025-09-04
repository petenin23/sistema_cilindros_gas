<?php
require_once 'includes/auth_check.php';
require_once 'database/conexion.php';

// Verificar que el usuario tenga permisos para ver el dashboard
if (!in_array($_SESSION['rol'], ['admin', 'supervisor', 'operador'])) {
    header('Location: index.php');
    exit();
}

// Calcular fechas para estadísticas
$hoy = date('Y-m-d');
$primer_dia_mes = date('Y-m-01');
$ultimo_dia_mes = date('Y-m-t');
$primer_dia_ano = date('Y-01-01');
$ultimo_dia_ano = date('Y-12-31');

// 1. Estadísticas generales
$stats = [
    'total_beneficiarios' => 0,
    'total_entregas' => 0,
    'total_cilindros' => 0,
    'entregas_mes' => 0,
    'cilindros_mes' => 0,
    'entregas_hoy' => 0,
    'cilindros_hoy' => 0
];

// Total de beneficiarios
$stmt = $pdo->query("SELECT COUNT(*) FROM beneficiarios");
$stats['total_beneficiarios'] = $stmt->fetchColumn();

// Total de entregas (histórico)
$stmt = $pdo->query("SELECT COUNT(*) FROM entregas");
$stats['total_entregas'] = $stmt->fetchColumn();

// Total de cilindros entregados (histórico)
$stmt = $pdo->query("SELECT SUM(cantidad) FROM entregas");
$stats['total_cilindros'] = $stmt->fetchColumn() ?: 0;

// Entregas este mes
$stmt = $pdo->prepare("SELECT COUNT(*), SUM(cantidad) FROM entregas WHERE fecha_entrega BETWEEN ? AND ?");
$stmt->execute([$primer_dia_mes, $ultimo_dia_mes]);
$result = $stmt->fetch();

if ($result && isset($result[0])) {
    $stats['entregas_mes'] = (int)$result[0];
    $stats['cilindros_mes'] = $result[1] !== null ? (int)$result[1] : 0;
} else {
    $stats['entregas_mes'] = 0;
    $stats['cilindros_mes'] = 0;
}

// Entregas hoy
$stmt = $pdo->prepare("SELECT COUNT(*), SUM(cantidad) FROM entregas WHERE fecha_entrega = ?");
$stmt->execute([$hoy]);
$result = $stmt->fetch();

if ($result && isset($result[0])) {
    $stats['entregas_hoy'] = (int)$result[0];
    $stats['cilindros_hoy'] = $result[1] !== null ? (int)$result[1] : 0;
} else {
    $stats['entregas_hoy'] = 0;
    $stats['cilindros_hoy'] = 0;
}

// 2. Datos para gráficos

// Entregas por mes (últimos 6 meses)
$meses_labels = [];
$meses_data = [];
for ($i = 5; $i >= 0; $i--) {
    $mes = date('Y-m', strtotime("-$i months"));
    $mes_nombre = date('M Y', strtotime($mes));
    $meses_labels[] = $mes_nombre;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM entregas WHERE DATE_FORMAT(fecha_entrega, '%Y-%m') = ?");
    $stmt->execute([$mes]);
    $meses_data[] = $stmt->fetchColumn();
}

// Entregas por manzana (top 5)
$stmt = $pdo->query("
    SELECT m.numero, m.descripcion, COUNT(e.id) as total_entregas
    FROM manzanas m
    LEFT JOIN beneficiarios b ON m.id = b.manzana_id
    LEFT JOIN entregas e ON b.id = e.beneficiario_id
    GROUP BY m.id, m.numero, m.descripcion
    ORDER BY total_entregas DESC
    LIMIT 5
");
$manzanas_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Entregas por tipo de cilindro
$stmt = $pdo->query("
    SELECT tc.descripcion, tc.capacidad, COUNT(e.id) as total_entregas, SUM(e.cantidad) as total_cilindros
    FROM tipos_cilindro tc
    LEFT JOIN entregas e ON tc.id = e.tipo_cilindro_id
    GROUP BY tc.id, tc.descripcion, tc.capacidad
    ORDER BY total_cilindros DESC
");
$tipos_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Actividad reciente (últimas 5 entregas)
$stmt = $pdo->query("
    SELECT e.id, e.fecha_entrega, e.cantidad,
           b.nombres, b.apellidos, b.cedula,
           tc.descripcion as tipo_cilindro, tc.capacidad,
           u.nombre as usuario_nombre
    FROM entregas e
    INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
    INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
    INNER JOIN usuarios u ON e.usuario_id = u.id
    ORDER BY e.fecha_entrega DESC, e.id DESC
    LIMIT 5
");
$ultimas_entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Beneficiarios recientes (últimos 5 registrados)
$stmt = $pdo->query("
    SELECT id, cedula, nombres, apellidos, fecha_registro, manzana_id
    FROM beneficiarios
    ORDER BY fecha_registro DESC
    LIMIT 5
");
$ultimos_beneficiarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener nombres de manzanas para beneficiarios
$manzanas_dict = [];
$stmt_manzanas = $pdo->query("SELECT id, numero FROM manzanas");
while ($row = $stmt_manzanas->fetch(PDO::FETCH_ASSOC)) {
    $manzanas_dict[$row['id']] = $row['numero'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="css/styles.css">
    <!-- Chart.js para gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-title {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
            margin: 10px 0;
        }
        
        .stat-comparison {
            font-size: 14px;
            color: #27ae60;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        
        .recent-activity {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .activity-title {
            font-size: 18px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
        }
        
        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-time {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .activity-description {
            font-size: 14px;
            color: #2c3e50;
        }
        
        .activity-highlight {
            font-weight: bold;
            color: #3498db;
        }
        
        .section-title {
            font-size: 24px;
            color: #2c3e50;
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
        }
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            .stat-value {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="container">
        <div class="dashboard-container">
            <h1 class="section-title">Dashboard - Resumen del Sistema</h1>
            
            <!-- Estadísticas principales -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-title">Total Beneficiarios</div>
                    <div class="stat-value"><?php echo number_format($stats['total_beneficiarios']); ?></div>
                    <div class="stat-comparison">Registrados en el sistema</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Total Entregas</div>
                    <div class="stat-value"><?php echo number_format($stats['total_entregas']); ?></div>
                    <div class="stat-comparison">Histórico completo</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Cilindros Entregados</div>
                    <div class="stat-value"><?php echo number_format($stats['total_cilindros']); ?></div>
                    <div class="stat-comparison">En total</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Entregas este Mes</div>
                    <div class="stat-value"><?php echo number_format($stats['entregas_mes']); ?></div>
                    <div class="stat-comparison"><?php echo number_format($stats['cilindros_mes']); ?> cilindros</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-title">Entregas Hoy</div>
                    <div class="stat-value"><?php echo number_format($stats['entregas_hoy']); ?></div>
                    <div class="stat-comparison"><?php echo number_format($stats['cilindros_hoy']); ?> cilindros</div>
                </div>
            </div>
            
            <!-- Gráficos -->
            <h2 class="section-title">Análisis Gráfico</h2>
            
            <div class="charts-grid">
                <div class="chart-container">
                    <h3 class="chart-title">Entregas por Mes (Últimos 6 meses)</h3>
                    <canvas id="chartMeses" height="300"></canvas>
                </div>
                
                <div class="chart-container">
                    <h3 class="chart-title">Entregas por Manzana (Top 5)</h3>
                    <canvas id="chartManzanas" height="300"></canvas>
                </div>
            </div>
            
            <div class="charts-grid">
                <div class="chart-container">
                    <h3 class="chart-title">Distribución por Tipo de Cilindro</h3>
                    <canvas id="chartTipos" height="300"></canvas>
                </div>
            </div>
            
            <!-- Actividad reciente -->
            <h2 class="section-title">Actividad Reciente</h2>
            
            <div class="recent-activity">
                <h3 class="activity-title">Últimas Entregas</h3>
                <ul class="activity-list">
                    <?php if (count($ultimas_entregas) > 0): ?>
                        <?php foreach ($ultimas_entregas as $entrega): ?>
                            <li class="activity-item">
                                <div class="activity-time"><?php echo date('d/m/Y H:i', strtotime($entrega['fecha_entrega'])); ?></div>
                                <div class="activity-description">
                                    Entrega #<?php echo $entrega['id']; ?> a 
                                    <span class="activity-highlight"><?php echo htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos'], ENT_QUOTES, 'UTF-8'); ?></span> 
                                    (<?php echo htmlspecialchars($entrega['cedula'], ENT_QUOTES, 'UTF-8'); ?>) - 
                                    <?php echo $entrega['cantidad']; ?> <?php echo $entrega['cantidad'] == 1 ? 'cilindro' : 'cilindros'; ?> de 
                                    <?php echo htmlspecialchars($entrega['tipo_cilindro'], ENT_QUOTES, 'UTF-8'); ?> 
                                    registrada por <?php echo htmlspecialchars($entrega['usuario_nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="activity-item">
                            <div class="activity-description">No hay entregas registradas aún.</div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="recent-activity">
                <h3 class="activity-title">Últimos Beneficiarios Registrados</h3>
                <ul class="activity-list">
                    <?php if (count($ultimos_beneficiarios) > 0): ?>
                        <?php foreach ($ultimos_beneficiarios as $beneficiario): ?>
                            <li class="activity-item">
                                <div class="activity-time"><?php echo date('d/m/Y H:i', strtotime($beneficiario['fecha_registro'])); ?></div>
                                <div class="activity-description">
                                    <span class="activity-highlight"><?php echo htmlspecialchars($beneficiario['nombres'] . ' ' . $beneficiario['apellidos'], ENT_QUOTES, 'UTF-8'); ?></span> 
                                    (C.I. <?php echo htmlspecialchars($beneficiario['cedula'], ENT_QUOTES, 'UTF-8'); ?>) - 
                                    Manzana <?php echo htmlspecialchars($manzanas_dict[$beneficiario['manzana_id']] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="activity-item">
                            <div class="activity-description">No hay beneficiarios registrados aún.</div>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </main>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gráfico de entregas por mes
        const ctxMeses = document.getElementById('chartMeses').getContext('2d');
        new Chart(ctxMeses, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($meses_labels); ?>,
                datasets: [{
                    label: 'Entregas por mes',
                    data: <?php echo json_encode($meses_data); ?>,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.2)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Gráfico de entregas por manzana
        const ctxManzanas = document.getElementById('chartManzanas').getContext('2d');
        new Chart(ctxManzanas, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($m) { return 'Mz. ' . $m['numero'] . ' - ' . $m['descripcion']; }, $manzanas_data)); ?>,
                datasets: [{
                    label: 'Entregas por manzana',
                    data: <?php echo json_encode(array_column($manzanas_data, 'total_entregas')); ?>,
                    backgroundColor: '#3498db',
                    borderColor: '#2980b9',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Gráfico de distribución por tipo de cilindro
        const ctxTipos = document.getElementById('chartTipos').getContext('2d');
        new Chart(ctxTipos, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_map(function($t) { return $t['descripcion'] . ' (' . $t['capacidad'] . ' Kg)'; }, $tipos_data)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($tipos_data, 'total_cilindros')); ?>,
                    backgroundColor: [
                        '#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6', '#1abc9c', '#34495e'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    });
    </script>
</body>
</html>