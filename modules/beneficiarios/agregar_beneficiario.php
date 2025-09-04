<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Verificar mensaje de éxito
$exito = isset($_GET['exito']) && $_GET['exito'] == '1';

// Obtener manzanas
$stmt_manzanas = $pdo->query("SELECT * FROM manzanas ORDER BY numero");
$manzanas = $stmt_manzanas->fetchAll(PDO::FETCH_ASSOC);

// Inicializar variables
$errores = [];

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cedula = trim($_POST['cedula'] ?? '');
    $nombres = trim($_POST['nombres'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $manzana_id = $_POST['manzana_id'] ?? '';
    $familiares = isset($_POST['familiares']) ? (int)$_POST['familiares'] : 0;

    // Validaciones
    if (empty($cedula)) {
        $errores[] = "La cédula es obligatoria.";
    } elseif (!preg_match('/^\d{8,10}$/', $cedula)) {
        $errores[] = "La cédula debe tener entre 8 y 10 dígitos numéricos.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM beneficiarios WHERE cedula = ?");
        $stmt->execute([$cedula]);
        if ($stmt->fetch()) {
            $errores[] = "Ya existe un beneficiario con esta cédula.";
        }
    }

    if (empty($nombres)) $errores[] = "Los nombres son obligatorios.";
    if (empty($apellidos)) $errores[] = "Los apellidos son obligatorios.";
    if (empty($manzana_id)) {
        $errores[] = "Debe seleccionar una manzana.";
    } else {
        // Validar que la manzana exista
        $manzana_valida = false;
        foreach ($manzanas as $m) {
            if ($m['id'] == $manzana_id) {
                $manzana_valida = true;
                break;
            }
        }
        if (!$manzana_valida) {
            $errores[] = "La manzana seleccionada no es válida.";
        }
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO beneficiarios (cedula, nombres, apellidos, telefono, direccion, manzana_id, familiares) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cedula, $nombres, $apellidos, $telefono, $direccion, $manzana_id, $familiares]);

            // Redirigir con mensaje de éxito
            header('Location: agregar_beneficiario.php?exito=1');
            exit();
        } catch (PDOException $e) {
            error_log("Error al insertar beneficiario: " . $e->getMessage());
            $errores[] = "Error al guardar el beneficiario. Intente nuevamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Beneficiario - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-title {
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.5);
        }
        
        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .required::after {
            content: " *";
            color: #e74c3c;
        }
        
        @media (max-width: 768px) {
            .form-container {
                padding: 15px;
            }
            
            .btn-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <div class="form-container">
            <h1 class="form-title">Agregar Nuevo Beneficiario</h1>
            
            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <strong>Errores:</strong>
                    <ul>
                        <?php foreach ($errores as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($exito): ?>
                <div class="alert alert-success">
                    <strong>¡Éxito!</strong> El beneficiario ha sido agregado correctamente.
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="cedula" class="required">Cédula:</label>
                    <input type="text" id="cedula" name="cedula" required 
                           value="<?php echo isset($cedula) ? htmlspecialchars($cedula) : ''; ?>"
                           placeholder="Ingrese el número de cédula">
                </div>
                
                <div class="form-group">
                    <label for="nombres" class="required">Nombres:</label>
                    <input type="text" id="nombres" name="nombres" required 
                           value="<?php echo isset($nombres) ? htmlspecialchars($nombres) : ''; ?>"
                           placeholder="Ingrese los nombres">
                </div>
                
                <div class="form-group">
                    <label for="apellidos" class="required">Apellidos:</label>
                    <input type="text" id="apellidos" name="apellidos" required 
                           value="<?php echo isset($apellidos) ? htmlspecialchars($apellidos) : ''; ?>"
                           placeholder="Ingrese los apellidos">
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono:</label>
                    <input type="tel" id="telefono" name="telefono" 
                           value="<?php echo isset($telefono) ? htmlspecialchars($telefono) : ''; ?>"
                           placeholder="Ingrese el número de teléfono">
                </div>
                
                <div class="form-group">
                    <label for="direccion">Dirección:</label>
                    <textarea id="direccion" name="direccion" rows="3" 
                              placeholder="Ingrese la dirección completa"><?php echo isset($direccion) ? htmlspecialchars($direccion) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="manzana_id" class="required">Manzana:</label>
                    <select id="manzana_id" name="manzana_id" required>
                        <option value="">Seleccione una manzana</option>
                        <?php foreach ($manzanas as $manzana): ?>
                            <option value="<?php echo $manzana['id']; ?>" 
                                <?php echo (isset($manzana_id) && $manzana_id == $manzana['id']) ? 'selected' : ''; ?>>
                                Manzana <?php echo $manzana['numero']; ?> - <?php echo $manzana['descripcion']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="familiares">Número de familiares:</label>
                    <input type="number" id="familiares" name="familiares" min="0" 
                           value="<?php echo isset($familiares) ? $familiares : 0; ?>"
                           placeholder="Ingrese el número de familiares">
                </div>
                
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">Guardar Beneficiario</button>
                    <a href="gestion_beneficiarios.php" class="btn btn-secondary">Volver al Listado</a>
                    <button type="reset" class="btn btn-warning">Limpiar Formulario</button>
                </div>
            </form>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
    
    <script>
        // Validación básica del formulario
        document.addEventListener('DOMContentLoaded', function() {
            const formulario = document.querySelector('form');
            
            formulario.addEventListener('submit', function(e) {
                let valido = true;
                const cedula = document.getElementById('cedula').value.trim();
                const nombres = document.getElementById('nombres').value.trim();
                const apellidos = document.getElementById('apellidos').value.trim();
                const manzana = document.getElementById('manzana_id').value;
                
                if (cedula === '') {
                    alert('La cédula es obligatoria');
                    valido = false;
                } else if (nombres === '') {
                    alert('Los nombres son obligatorios');
                    valido = false;
                } else if (apellidos === '') {
                    alert('Los apellidos son obligatorios');
                    valido = false;
                } else if (manzana === '') {
                    alert('Debe seleccionar una manzana');
                    valido = false;
                }
                
                if (!valido) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>