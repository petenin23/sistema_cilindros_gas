<?php
// Obtener configuración del sistema
function getConfiguracionSistema($pdo) {
    static $config = null;
    
    if ($config === null) {
        $stmt = $pdo->query("SELECT * FROM configuracion_sistema ORDER BY id DESC LIMIT 1");
        $config = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    
    return $config;
}
?>