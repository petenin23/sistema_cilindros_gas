<?php
require_once '../../includes/auth_check.php';
require_once '../../database/conexion.php';

// Paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$por_pagina = 20;
$offset = ($pagina - 1) * $por_pagina;

// Búsqueda
$busqueda = $_GET['busqueda'] ?? '';
$where = '';
$params = [];

if (!empty($busqueda)) {
    $where = "WHERE (b.cedula LIKE :busqueda OR b.nombres LIKE :busqueda OR b.apellidos LIKE :busqueda)";
    $params[':busqueda'] = "%$busqueda%";
}

// Consulta con paginación
$sql = "
    SELECT b.*, m.numero as manzana_numero 
    FROM beneficiarios b 
    LEFT JOIN manzanas m ON b.manzana_id = m.id 
    $where
    ORDER BY b.apellidos, b.nombres 
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

if (!empty($busqueda)) {
    $stmt->bindValue(':busqueda', $params[':busqueda']);
}

$stmt->bindValue(':limit', $por_pagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$beneficiarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total para paginador
$total_stmt = $pdo->query("SELECT COUNT(*) FROM beneficiarios " . ($where ? str_replace(':busqueda', "'%$busqueda%'", $where) : ''));
$total_beneficiarios = $total_stmt->fetchColumn();
$total_paginas = ceil($total_beneficiarios / $por_pagina);
?>

<!-- ... resto del HTML ... -->

<form method="GET" class="search-form">
    <input type="text" name="busqueda" placeholder="Buscar por cédula, nombre o apellido..." 
           value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>">
    <button type="submit">Buscar</button>
    <?php if (!empty($busqueda)): ?>
        <a href="gestion_beneficiarios.php">Ver todos</a>
    <?php endif; ?>
</form>

<?php if (empty($beneficiarios)): ?>
    <div class="alert alert-info">
        No se encontraron beneficiarios. <a href="agregar_beneficiario.php">¿Agregar uno?</a>
    </div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Cédula</th>
                <th>Nombres</th>
                <th>Apellidos</th>
                <th>Teléfono</th>
                <th>Manzana</th>
                <th>Familiares</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($beneficiarios as $beneficiario): ?>
            <tr>
                <td><?php echo htmlspecialchars($beneficiario['cedula'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($beneficiario['nombres'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($beneficiario['apellidos'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($beneficiario['telefono'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($beneficiario['manzana_numero'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($beneficiario['familiares'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <?php if ($_SESSION['rol'] === 'admin' || $_SESSION['rol'] === 'editor'): ?>
                        <a href="editar_beneficiario.php?id=<?php echo $beneficiario['id']; ?>" class="btn btn-sm btn-edit">Editar</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Paginador -->
    <?php if ($total_paginas > 1): ?>
        <div class="pagination">
            <?php if ($pagina > 1): ?>
                <a href="?pagina=<?php echo $pagina - 1; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?>">&laquo; Anterior</a>
            <?php endif; ?>

            <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                <a href="?pagina=<?php echo $i; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?>" 
                   class="<?php echo $i == $pagina ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>

            <?php if ($pagina < $total_paginas): ?>
                <a href="?pagina=<?php echo $pagina + 1; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?>">Siguiente &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Beneficiarios</title>
    <link rel="stylesheet" href="../../css/styles.css">
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <main class="container">
        <h1>Gestión de Beneficiarios</h1>
        
        <div class="action-bar">
            <a href="agregar_beneficiario.php" class="btn btn-primary">Agregar Beneficiario</a>
        </div>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombres</th>
                        <th>Apellidos</th>
                        <th>Teléfono</th>
                        <th>Manzana</th>
                        <th>Familiares</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($beneficiarios as $beneficiario): ?>
                    <tr>
                        <td><?php echo $beneficiario['cedula']; ?></td>
                        <td><?php echo $beneficiario['nombres']; ?></td>
                        <td><?php echo $beneficiario['apellidos']; ?></td>
                        <td><?php echo $beneficiario['telefono']; ?></td>
                        <td><?php echo $beneficiario['manzana_numero']; ?></td>
                        <td><?php echo $beneficiario['familiares']; ?></td>
                        <td>
                            <a href="editar_beneficiario.php?id=<?php echo $beneficiario['id']; ?>" class="btn btn-sm btn-edit">Editar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>