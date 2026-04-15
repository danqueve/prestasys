<?php
// Nuevo CajaController
require_once __DIR__ . '/../../config/database.php';

class CajaController
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function index()
    {
        // --- 1. LÓGICA DE FILTROS Y PAGINACIÓN ---
        $fecha_desde_default = date('Y-m-01');
        $fecha_hasta_default = date('Y-m-d');
        $fecha_desde = $_GET['fecha_desde'] ?? $fecha_desde_default;
        $fecha_hasta = $_GET['fecha_hasta'] ?? $fecha_hasta_default;
        $fecha_hasta_sql = $fecha_hasta . ' 23:59:59';
        $limite = 25;
        $pagina = $_GET['pagina'] ?? 1;
        $offset = ($pagina - 1) * $limite;
        $params_fecha = [$fecha_desde, $fecha_hasta_sql];

        // Inicializamos variables del periodo
        $total_cobrado_periodo = 0;
        $total_prestado_periodo = 0;
        $diferencia_periodo = 0;

        try {
            // --- 2. Calcular Saldos GLOBALES (Históricos) ---
            $stmt_ingresos_total = $this->pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso'");
            $total_ingresos_global = (float) $stmt_ingresos_total->fetchColumn();
            $stmt_egresos_total = $this->pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'egreso'");
            $total_egresos_global = (float) $stmt_egresos_total->fetchColumn();
            $saldo_actual_global = $total_ingresos_global - $total_egresos_global;

            $stmt_capital_calle = $this->pdo->query("SELECT SUM(monto_capital) FROM prestamos WHERE estado = 'activo'");
            $capital_en_calle = (float) $stmt_capital_calle->fetchColumn();

            $stmt_estimado_cobrar = $this->pdo->query("SELECT SUM(monto_total) FROM prestamos WHERE estado = 'activo'");
            $estimado_a_cobrar_activo = (float) $stmt_estimado_cobrar->fetchColumn();

            $stmt_cobrado_total = $this->pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso' AND pago_id IS NOT NULL");
            $total_cobrado_historico = (float) $stmt_cobrado_total->fetchColumn();

            $stmt_saldo_pendiente = $this->pdo->query("
                SELECT SUM(cu.saldo_pendiente) 
                FROM cuotas cu
                JOIN prestamos p ON cu.prestamo_id = p.id
                WHERE p.estado = 'activo' AND cu.estado IN ('pendiente', 'parcial', 'atrasada')
            ");
            $saldo_pendiente_activo = (float) $stmt_saldo_pendiente->fetchColumn();

            // --- 2.1 Calcular Totales del PERIODO SELECCIONADO (Para PDF y Vista) ---
            $stmt_cobrado_p = $this->pdo->prepare("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso' AND fecha BETWEEN ? AND ?");
            $stmt_cobrado_p->execute($params_fecha);
            $total_cobrado_periodo = (float) $stmt_cobrado_p->fetchColumn();

            $stmt_prestado_p = $this->pdo->prepare("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'egreso' AND fecha BETWEEN ? AND ?");
            $stmt_prestado_p->execute($params_fecha);
            $total_prestado_periodo = (float) $stmt_prestado_p->fetchColumn();

            $diferencia_periodo = $total_cobrado_periodo - $total_prestado_periodo;


            // --- 3. Obtener Historial de Movimientos (filtrado y paginado) ---
            $sql_base = "
                SELECT m.*, u.nombre_usuario,
                       c.nombre as cliente_nombre, c.apellido as cliente_apellido
                FROM movimientos_caja m
                JOIN usuarios u ON m.usuario_id = u.id
                LEFT JOIN prestamos p ON m.prestamo_id = p.id
                LEFT JOIN clientes c ON p.cliente_id = c.id
            ";

            $sql_where = " WHERE m.fecha BETWEEN ? AND ? ";

            // Contar total
            $stmt_count_total = $this->pdo->prepare("SELECT COUNT(*) FROM movimientos_caja m " . $sql_where);
            $stmt_count_total->execute($params_fecha);
            $total_registros = (int) $stmt_count_total->fetchColumn();
            $total_paginas = ceil($total_registros / $limite);

            // Obtener paginados
            $params_paginados = array_merge($params_fecha, [$limite, $offset]);
            $stmt_historial = $this->pdo->prepare(
                $sql_base . $sql_where . " ORDER BY m.fecha DESC, m.id DESC LIMIT ? OFFSET ?"
            );
            $stmt_historial->execute($params_paginados);
            $movimientos_paginados = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);

            // Obtener TODOS para PDF
            $stmt_pdf = $this->pdo->prepare(
                $sql_base . $sql_where . " ORDER BY m.fecha DESC, m.id DESC"
            );
            $stmt_pdf->execute($params_fecha);
            $movimientos_pdf = $stmt_pdf->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log($e->getMessage());
            $_SESSION['mensaje'] = "Error al cargar la caja: Intente nuevamente.";
            $_SESSION['mensaje_tipo'] = 'error';
            $saldo_actual_global = 0;
            $capital_en_calle = 0;
            $total_cobrado_historico = 0;
            $estimado_a_cobrar_activo = 0;
            $saldo_pendiente_activo = 0;
            $movimientos_paginados = [];
            $movimientos_pdf = [];
            $total_paginas = 1;
            $total_registros = 0;
        }

        // Preparar datos para el PDF
        $json_pdf_data = json_encode($movimientos_pdf);

        // --- RENDERIZAR VISTA ---
        // Se exportan las variables extraídas al contexto actual (la vista las usará)
        require_once '../src/views/caja.php';
    }
}
?>