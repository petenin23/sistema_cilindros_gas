<?php
session_start();

// Si el usuario ya está logueado, lo envía al dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
} else {
    // Si no, lo envía al login
    header('Location: login.php');
    exit();
}
?>
