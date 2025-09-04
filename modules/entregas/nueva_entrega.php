<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

$beneficiarios = $pdo->query("SELECT id, cedula, nombres, apellidos FROM beneficiarios ORDER BY apellidos, nombres")->fetchAll();
$tipos_cilindro = $pdo->query("SELECT * FROM tipos_cilindro")->fetchAll();

$errores = [];
$datos_form = [
    'beneficiario_id' => '',
    'tipo_cilindro_id' => '',
    'cantidad' => 1,
    'observaciones' => ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar beneficiario
    if (empty($_POST['beneficiario_id']) || !is_numeric($_POST['beneficiario_id'])) {
        $errores[] = "Debe seleccionar un beneficiario válido.";
    } else {
        $beneficiario_id = (int)$_POST['beneficiario_id'];
        $stmt_check = $pdo->prepare("SELECT id FROM beneficiarios WHERE id = ?");
        $stmt_check->execute([$beneficiario_id]);
        if (!$stmt_check->fetch()) {
            $errores[] = "El beneficiario seleccionado no existe.";
        }
    }

    // Validar tipo de cilindro
    if (empty($_POST['tipo_cilindro_id']) || !is_numeric($_POST['tipo_cilindro_id'])) {
        $errores[] = "Debe seleccionar un tipo de cilindro válido.";
    } else {
        $tipo_cilindro_id = (int)$_POST['tipo_cilindro_id'];
        $stmt_check = $pdo->prepare("SELECT id FROM tipos_cilindro WHERE id = ?");
        $stmt_check->execute([$tipo_cilindro_id]);
        if (!$stmt_check->fetch()) {
            $errores[] = "El tipo de cilindro seleccionado no existe.";
        }
    }

    // Validar cantidad
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    if ($cantidad < 1) {
        $errores[] = "La cantidad debe ser al menos 1.";
    }

    // Sanitizar observaciones
    $observaciones = trim($_POST['observaciones'] ?? '');

    // Si no hay errores, registrar entrega
    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO entregas (beneficiario_id, tipo_cilindro_id, usuario_id, fecha_entrega, cantidad, observaciones) 
                                  VALUES (?, ?, ?, CURDATE(), ?, ?)");
            $stmt->execute([$beneficiario_id, $tipo_cilindro_id, $_SESSION['user_id'], $cantidad, $observaciones]);

            // Log de auditoría
            $stmt_log = $pdo->prepare("INSERT INTO logs_acciones (usuario_id, accion, detalle, fecha) VALUES (?, ?, ?, NOW())");
            $stmt_log->execute([
                $_SESSION['user_id'],
                'REGISTRAR_ENTREGA',
                "Beneficiario ID: $beneficiario_id, Tipo: $tipo_cilindro_id, Cantidad: $cantidad"
            ]);

            header('Location: historial_entregas.php?success=1');
            exit();
        } catch (PDOException $e) {
            error_log("Error al registrar entrega: " . $e->getMessage());
            $errores[] = "Error al registrar la entrega. Intente nuevamente.";
        }
    } else {
        // Conservar valores del formulario
        $datos_form = [
            'beneficiario_id' => $_POST['beneficiario_id'] ?? '',
            'tipo_cilindro_id' => $_POST['tipo_cilindro_id'] ?? '',
            'cantidad' => $_POST['cantidad'] ?? 1,
            'observaciones' => $_POST['observaciones'] ?? ''
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Entrega</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <style>
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <h1>Registrar Nueva Entrega</h1>
        
        <?php if (!empty($errores)): ?>
            <div class="alert alert-error">
                <strong>Errores:</strong>
                <ul>
                    <?php foreach ($errores as $error): ?>
                        <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="form">
            <div class="form-group">
                <label for="beneficiario_id">Beneficiario:</label>
                <select id="beneficiario_id" name="beneficiario_id" required>
                    <option value="">Seleccione un beneficiario</option>
                    <?php foreach ($beneficiarios as $beneficiario): ?>
                    <option value="<?php echo $beneficiario['id']; ?>" 
                        <?php echo (isset($datos_form['beneficiario_id']) && $datos_form['beneficiario_id'] == $beneficiario['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($beneficiario['cedula'] . ' - ' . $beneficiario['nombres'] . ' ' . $beneficiario['apellidos']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="tipo_cilindro_id">Tipo de Cilindro:</label>
                <select id="tipo_cilindro_id" name="tipo_cilindro_id" required>
                    <option value="">Seleccione un tipo</option>
                    <?php foreach ($tipos_cilindro as $tipo): ?>
                    <option value="<?php echo $tipo['id']; ?>" 
                        <?php echo (isset($datos_form['tipo_cilindro_id']) && $datos_form['tipo_cilindro_id'] == $tipo['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($tipo['descripcion']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="cantidad">Cantidad:</label>
                <input type="number" id="cantidad" name="cantidad" min="1" 
                       value="<?php echo htmlspecialchars($datos_form['cantidad']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="observaciones">Observaciones:</label>
                <textarea id="observaciones" name="observaciones" rows="3"><?php 
                    echo htmlspecialchars($datos_form['observaciones']); 
                ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Registrar Entrega</button>
            <a href="historial_entregas.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </main>
    
    <?php include '../../includes/footer.php'; ?>

    <script>
    document.querySelector('form').addEventListener('submit', function(e) {
        const beneficiario = document.getElementById('beneficiario_id').value;
        const tipo = document.getElementById('tipo_cilindro_id').value;
        const cantidad = parseInt(document.getElementById('cantidad').value);

        if (!beneficiario) {
            alert('Debe seleccionar un beneficiario.');
            e.preventDefault();
            return;
        }
        if (!tipo) {
            alert('Debe seleccionar un tipo de cilindro.');
            e.preventDefault();
            return;
        }
        if (isNaN(cantidad) || cantidad < 1) {
            alert('La cantidad debe ser al menos 1.');
            e.preventDefault();
            return;
        }
    });
    </script>
</body>
</html>