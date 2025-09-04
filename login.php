<?php
session_start();
require_once 'database/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Por favor, complete ambos campos.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true); // ¡Protege contra fijación de sesión!

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['rol'] = $user['rol'];
            $_SESSION['login_time'] = time(); // Opcional: para timeout de sesión

            header('Location: index.php');
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos";
            error_log("Intento de login fallido para usuario: " . $username); // Opcional: para auditoría
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Cilindros de Gas</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="login-body">
    <div class="login-container">
        <h1>Sistema de Control de Cilindros de Gas</h1>
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Usuario:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <button type="submit">Iniciar Sesión</button>
        </form>
        <?php if ($_SERVER['APP_ENV'] ?? 'production' === 'development'): ?>
            <p>Usuario demo: admin / admin123</p>
        <?php endif; ?>
    </div>
</body>
</html>