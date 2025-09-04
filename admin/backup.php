<?php
require_once '../includes/auth_check.php';
require_once '../database/conexion.php';

// Solo administradores pueden acceder
if ($_SESSION['rol'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$mensaje = '';
$error = '';
$backup_generado = false;

// Si se solicita generar backup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_backup'])) {
    try {
        $tipo_backup = $_POST['tipo_backup'] ?? 'completo';
        $nombre_tablas = $_POST['tablas'] ?? [];
        
        // Si no se seleccionaron tablas, tomar todas
        if (empty($nombre_tablas)) {
            $stmt = $pdo->query("SHOW TABLES");
            $nombre_tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        
        // Generar nombre de archivo
        $nombre_archivo = 'backup_sistema_cilindros_gas_' . date('Y-m-d_H-i-s') . '.sql';
        $ruta_archivo = sys_get_temp_dir() . '/' . $nombre_archivo;
        
        $archivo = fopen($ruta_archivo, 'w');
        if (!$archivo) {
            throw new Exception('No se pudo crear el archivo temporal.');
        }
        
        // Escribir cabecera
        fwrite($archivo, "-- Backup generado el " . date('d/m/Y H:i:s') . "\n");
        fwrite($archivo, "-- Usuario: " . $_SESSION['username'] . "\n");
        fwrite($archivo, "-- Tipo: " . ($tipo_backup === 'completo' ? 'Estructura + Datos' : 'Solo Estructura') . "\n\n");
        
        // Para cada tabla seleccionada
        foreach ($nombre_tablas as $tabla) {
            // Obtener estructura de la tabla
            $create_table = $pdo->query("SHOW CREATE TABLE `$tabla`")->fetch(PDO::FETCH_NUM);
            fwrite($archivo, "--\n-- Estructura para tabla `$tabla`\n--\n\n");
            fwrite($archivo, $create_table[1] . ";\n\n");
            
            // Si es backup completo, agregar datos
            if ($tipo_backup === 'completo') {
                fwrite($archivo, "--\n-- Datos para tabla `$tabla`\n--\n\n");
                $stmt = $pdo->query("SELECT * FROM `$tabla`");
                $columnas = $stmt->columnCount();
                
                while ($fila = $stmt->fetch(PDO::FETCH_NUM)) {
                    $valores = [];
                    for ($i = 0; $i < $columnas; $i++) {
                        $valores[] = $fila[$i] === null ? 'NULL' : "'" . addslashes($fila[$i]) . "'";
                    }
                    fwrite($archivo, "INSERT INTO `$tabla` VALUES (" . implode(', ', $valores) . ");\n");
                }
                fwrite($archivo, "\n");
            }
        }
        
        fclose($archivo);
        
        // Registrar en logs
        $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
        $stmt_log->execute([
            $_SESSION['user_id'],
            'GENERAR_BACKUP',
            "Tipo: $tipo_backup, Tablas: " . implode(', ', $nombre_tablas)
        ]);
        
        $backup_generado = true;
        $ruta_descarga = $ruta_archivo;
        $nombre_para_descarga = $nombre_archivo;
        
        // Forzar descarga
        if (isset($_POST['descargar'])) {
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $nombre_para_descarga . '"');
            header('Content-Length: ' . filesize($ruta_descarga));
            readfile($ruta_descarga);
            unlink($ruta_descarga); // Eliminar archivo temporal
            exit();
        }
        
        $mensaje = "Backup generado correctamente. Puedes descargarlo ahora.";
        
    } catch (Exception $e) {
        $error = "Error al generar el backup: " . $e->getMessage();
        error_log($error);
    }
}

// Obtener lista de tablas para el select
$stmt_tablas = $pdo->query("SHOW TABLES");
$tablas = $stmt_tablas->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generar Backup - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .backup-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-title {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #e74c3c;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin: 15px 0;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .table-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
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
        
        .security-note {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin: 25px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <main class="container">
        <div class="backup-container">
            <h1 class="form-title">Generar Backup de la Base de Datos</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>Error:</strong> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($mensaje): ?>
                <div class="alert alert-success">
                    <strong>¡Éxito!</strong> <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <?php if ($backup_generado): ?>
                    <div style="text-align: center; margin: 20px 0;">
                        <form method="POST" style="display: inline-block;">
                            <input type="hidden" name="ruta_backup" value="<?php echo htmlspecialchars($ruta_descarga, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="nombre_backup" value="<?php echo htmlspecialchars($nombre_para_descarga, ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" name="descargar" class="btn btn-success">Descargar Backup Ahora</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div class="security-note">
                <strong>⚠️ Importante:</strong> Esta funcionalidad solo debe ser usada por administradores del sistema. 
                Los backups contienen información sensible y deben almacenarse en un lugar seguro.
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Tipo de Backup:</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="tipo_completo" name="tipo_backup" value="completo" checked>
                            <label for="tipo_completo">Estructura + Datos</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="tipo_estructura" name="tipo_backup" value="estructura">
                            <label for="tipo_estructura">Solo Estructura (sin datos)</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Seleccionar Tablas (dejar vacío para todas):</label>
                    <div class="tables-grid">
                        <?php foreach ($tablas as $tabla): ?>
                            <div class="table-item">
                                <input type="checkbox" id="tabla_<?php echo htmlspecialchars($tabla, ENT_QUOTES, 'UTF-8'); ?>" 
                                       name="tablas[]" value="<?php echo htmlspecialchars($tabla, ENT_QUOTES, 'UTF-8'); ?>">
                                <label for="tabla_<?php echo htmlspecialchars($tabla, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($tabla, ENT_QUOTES, 'UTF-8'); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" name="generar_backup" class="btn btn-primary">Generar Backup</button>
                    <a href="../dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
                </div>
            </form>
        </div>
    </main>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Seleccionar/deseleccionar todas las tablas
        const selectAll = document.createElement('button');
        selectAll.textContent = 'Seleccionar Todas';
        selectAll.className = 'btn btn-info';
        selectAll.style.marginBottom = '15px';
        
        const tableItems = document.querySelectorAll('.table-item');
        if (tableItems.length > 0) {
            tableItems[0].parentNode.insertBefore(selectAll, tableItems[0]);
        }
        
        let allSelected = false;
        selectAll.addEventListener('click', function(e) {
            e.preventDefault();
            allSelected = !allSelected;
            tableItems.forEach(item => {
                const checkbox = item.querySelector('input[type="checkbox"]');
                checkbox.checked = allSelected;
            });
            selectAll.textContent = allSelected ? 'Deseleccionar Todas' : 'Seleccionar Todas';
        });
    });
    </script>
</body>
</html>