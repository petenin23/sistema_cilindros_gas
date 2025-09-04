<footer class="footer">
    <div class="footer-content">
        <div class="footer-section">
            <h3>Sistema de Control de Cilindros de Gas</h3>
            <p>Gestión de entregas para la comunidad</p>
        </div>
        
        <div class="footer-section">
            <h4>Enlaces Rápidos</h4>
            <ul>
                <li><a href="/sistema_cilindros_gas/index.php">Inicio</a></li>
                <li><a href="/sistema_cilindros_gas/modules/entregas/nueva_entrega.php">Nueva Entrega</a></li>
                <li><a href="/sistema_cilindros_gas/modules/beneficiarios/gestion_beneficiarios.php">Beneficiarios</a></li>
                <li><a href="/sistema_cilindros_gas/modules/reportes/reporte_comunidad.php">Reportes</a></li>
            </ul>
        </div>
        
        <div class="footer-section">
            <h4>Contacto</h4>
            <p>Email: info@sistemacilindros.com</p>
            <p>Teléfono: (123) 456-7890</p>
        </div>
    </div>
    
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> Sistema de Control de Cilindros de Gas. Todos los derechos reservados.</p>
    </div>
</footer>

<style>
    .footer {
        background-color: #2c3e50;
        color: #ecf0f1;
        padding: 30px 0 10px;
        margin-top: 40px;
    }
    
    .footer-content {
        max-width: 1200px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        padding: 0 20px;
    }
    
    .footer-section h3,
    .footer-section h4 {
        margin-bottom: 15px;
        color: #3498db;
    }
    
    .footer-section ul {
        list-style: none;
        padding: 0;
    }
    
    .footer-section ul li {
        margin-bottom: 8px;
    }
    
    .footer-section a {
        color: #bdc3c7;
        text-decoration: none;
        transition: color 0.3s;
    }
    
    .footer-section a:hover {
        color: #3498db;
    }
    
    .footer-bottom {
        text-align: center;
        padding: 20px 0 10px;
        margin-top: 20px;
        border-top: 1px solid #34495e;
        font-size: 0.9em;
    }
    
    @media (max-width: 768px) {
        .footer-content {
            grid-template-columns: 1fr;
            text-align: center;
        }
    }
</style>