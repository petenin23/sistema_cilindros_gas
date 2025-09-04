<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar si se proporciona un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de entrega no válido.");
}

$id_entrega = (int)$_GET['id'];

// Obtener los datos de la entrega
$stmt = $pdo->prepare("SELECT e.*, 
                              b.cedula, b.nombres, b.apellidos, b.telefono, b.direccion, b.familiares,
                              m.numero as manzana_numero, m.descripcion as manzana_desc,
                              tc.capacidad, tc.descripcion as tipo_cilindro,
                              u.nombre as usuario_nombre,
                              DATE(e.fecha_entrega) as fecha_formateada
                       FROM entregas e
                       INNER JOIN beneficiarios b ON e.beneficiario_id = b.id
                       INNER JOIN manzanas m ON b.manzana_id = m.id
                       INNER JOIN tipos_cilindro tc ON e.tipo_cilindro_id = tc.id
                       INNER JOIN usuarios u ON e.usuario_id = u.id
                       WHERE e.id = ?");
$stmt->execute([$id_entrega]);
$entrega = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entrega) {
    die("Entrega no encontrada.");
}

// Registrar visualización para auditoría (opcional)
$stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
$stmt_log->execute([
    $_SESSION['user_id'],
    'IMPRIMIR_ENTREGA',
    "Entrega ID: $id_entrega"
]);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Entrega #<?php echo $entrega['id']; ?></title>
    <style>
        /* Estilos para impresión */
        @media print {
            body {
                margin: 0;
                padding: 0;
                font-size: 12pt;
            }
            .no-print {
                display: none !important;
            }
            .page {
                page-break-after: always;
                width: 100%;
                padding: 20px;
            }
        }

        /* Estilos para pantalla */
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #3498db;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            margin: 0;
            color: #2c3e50;
            font-size: 24px;
        }

        .header .subtitle {
            margin: 5px 0 0;
            color: #7f8c8d;
            font-size: 16px;
        }

        .info-section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 18px;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .info-item {
            margin-bottom: 10px;
        }

        .label {
            font-weight: bold;
            display: inline-block;
            min-width: 150px;
            color: #2c3e50;
        }

        .value {
            display: inline-block;
            padding: 5px 0;
        }

        .observations {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            white-space: pre-wrap;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 14px;
            color: #7f8c8d;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .btn-print {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 20px 0;
            display: block;
            width: 200px;
            margin: 20px auto;
        }

        .btn-print:hover {
            background: #2980b9;
        }

        /* Estilos para que se vea bien en impresión */
        @media print {
            .btn-print {
                display: none;
            }
            body {
                font-size: 12pt;
            }
            .header h1 {
                font-size: 20pt;
            }
            .section-title {
                font-size: 14pt;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <button class="btn-print no-print" onclick="window.print()">Imprimir Comprobante</button>
    
    <div class="page">
        <div class="header">
            <h1>COMPROBANTE DE ENTREGA</h1>
            <div class="subtitle">Sistema de Control de Cilindros de Gas</div>
            <div>N° de Entrega: <strong><?php echo htmlspecialchars($entrega['id'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div>Fecha de Emisión: <?php echo date('d/m/Y H:i'); ?></div>
        </div>

        <div class="info-section">
            <div class="section-title">Datos de la Entrega</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="label">Fecha de Entrega:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['fecha_formateada'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Tipo de Cilindro:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['tipo_cilindro'] . ' (' . $entrega['capacidad'] . ' Kg)', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Cantidad:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['cantidad'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Registrado por:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['usuario_nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>

        <div class="info-section">
            <div class="section-title">Datos del Beneficiario</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="label">Cédula:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['cedula'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Nombre Completo:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['nombres'] . ' ' . $entrega['apellidos'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Teléfono:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['telefono'] ?: 'No especificado', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">N° de Familiares:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['familiares'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Manzana:</span>
                    <span class="value"><?php echo htmlspecialchars('Manzana ' . $entrega['manzana_numero'] . ' - ' . $entrega['manzana_desc'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Dirección:</span>
                    <span class="value"><?php echo htmlspecialchars($entrega['direccion'] ?: 'No especificada', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>

        <?php if (!empty($entrega['observaciones'])): ?>
            <div class="info-section">
                <div class="section-title">Observaciones</div>
                <div class="observations">
                    <?php echo nl2br(htmlspecialchars($entrega['observaciones'], ENT_QUOTES, 'UTF-8')); ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer">
            <p>Documento generado automáticamente por el Sistema de Control de Cilindros de Gas</p>
            <p>Fecha de impresión: <?php echo date('d/m/Y H:i:s'); ?> | Usuario: <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>

    <script>
    // Opcional: cerrar ventana después de imprimir (solo si se abre en popup)
    // window.addEventListener('afterprint', function() {
    //     window.close();
    // });
    </script>
</body>
</html>