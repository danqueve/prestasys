<?php
// Nuevo DashboardController
require_once __DIR__ . '/../../config/database.php';

class DashboardController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function index()
    {
        // --- LÓGICA DE DATOS (MODELO) ---
        $datos_json = "";
        $clientes_al_dia = 0;
        $clientes_atrasados = 0;
        $clientes_activos_totales = 0;
        $kpi_capital_activo = 0;
        $kpi_mora_total = 0;
        $kpi_cobrado_hoy = 0;

        try {
            // A. DATOS PARA LA GRÁFICA (Clientes)
            $stmt_atrasados = $this->pdo->query("
                SELECT COUNT(DISTINCT p.cliente_id) 
                FROM cuotas cu
                JOIN prestamos p ON cu.prestamo_id = p.id
                WHERE cu.estado IN ('atrasada', 'parcial') 
                AND p.estado = 'activo'
            ");
            $clientes_atrasados = (int) $stmt_atrasados->fetchColumn();

            $stmt_totales = $this->pdo->query("SELECT COUNT(DISTINCT cliente_id) FROM prestamos WHERE estado = 'activo'");
            $clientes_activos_totales = (int) $stmt_totales->fetchColumn();

            $clientes_al_dia = max(0, $clientes_activos_totales - $clientes_atrasados);

            $datos_grafica = [
                'series' => [$clientes_al_dia, $clientes_atrasados],
                'labels' => ['Al Día', 'Con Atraso']
            ];
            $datos_json = json_encode($datos_grafica);

            // B. INDICADORES FINANCIEROS (KPIs)
            $stmt_capital = $this->pdo->query("SELECT SUM(monto_capital) FROM prestamos WHERE estado = 'activo'");
            $kpi_capital_activo = (float) $stmt_capital->fetchColumn();

            $stmt_mora = $this->pdo->query("SELECT SUM(saldo_pendiente) FROM cuotas WHERE estado IN ('atrasada', 'parcial')");
            $kpi_mora_total = (float) $stmt_mora->fetchColumn();

            $hoy = date('Y-m-d');
            $stmt_hoy = $this->pdo->prepare("SELECT SUM(monto) FROM pagos WHERE DATE(fecha_pago) = ?");
            $stmt_hoy->execute([$hoy]);
            $kpi_cobrado_hoy = (float) $stmt_hoy->fetchColumn();

        } catch (Exception $e) {
            error_log($e->getMessage());
            $_SESSION['mensaje'] = "Error de datos: Intente nuevamente.";
            $_SESSION['mensaje_tipo'] = 'error';
            $datos_json = json_encode(['series' => [0, 0], 'labels' => ['Al Día', 'Atrasados']]);
        }

        // --- RENDERIZAR VISTA ---
        // Se exportan las variables extraídas al contexto actual (la vista las usará)
        require_once '../src/views/dashboard.php';
    }
}
?>
?>