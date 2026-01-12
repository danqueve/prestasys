<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- 1. INICIALIZAR VARIABLES ---
$fecha_desde = date('Y-m-d'); // Por defecto, hoy
$fecha_hasta = date('Y-m-d'); // Por defecto, hoy

$total_cobrado = 0;
$estimado_cobrar = 0;
$clientes_cobrados = 0;
$pagos_detalle = [];

// --- 2. VERIFICAR SI SE ENVIÓ EL FORMULARIO ---
if (isset($_GET['fecha_desde']) && !empty($_GET['fecha_desde']) && isset($_GET['fecha_hasta']) && !empty($_GET['fecha_hasta'])) {
    
    $fecha_desde = $_GET['fecha_desde'];
    $fecha_hasta = $_GET['fecha_hasta'];

    // Preparamos las fechas para las consultas SQL
    $fecha_desde_sql = $fecha_desde . ' 00:00:00';
    $fecha_hasta_sql = $fecha_hasta . ' 23:59:59'; // Incluir todo el día

    try {
        // --- CONSULTA 1: TOTAL COBRADO (Punto 5) ---
        // Suma de la tabla 'pagos' (que es la caja real)
        $stmt_cobrado = $pdo->prepare(
            "SELECT SUM(monto) as total 
             FROM pagos 
             WHERE fecha_pago BETWEEN ? AND ?"
        );
        $stmt_cobrado->execute([$fecha_desde_sql, $fecha_hasta_sql]);
        $total_cobrado = $stmt_cobrado->fetchColumn();

        // --- CONSULTA 2: ESTIMADO A COBRAR (Punto 5) ---
        // Suma de 'cuotas' que vencían en ese rango
        $stmt_estimado = $pdo->prepare(
            "SELECT SUM(monto_esperado) as total 
             FROM cuotas 
             WHERE fecha_vencimiento BETWEEN ? AND ?"
        );
        $stmt_estimado->execute([$fecha_desde, $fecha_hasta]); // Aquí no usamos la hora
        $estimado_cobrar = $stmt_estimado->fetchColumn();

        // --- CONSULTA 3: CUÁNTOS CLIENTES SE COBRÓ (Punto 5) ---
        // Contar clientes únicos de los pagos en ese rango
        $stmt_clientes = $pdo->prepare(
            "SELECT COUNT(DISTINCT pr.cliente_id) as total
             FROM pagos p
             JOIN prestamos pr ON p.prestamo_id = pr.id
             WHERE p.fecha_pago BETWEEN ? AND ?"
        );
        $stmt_clientes->execute([$fecha_desde_sql, $fecha_hasta_sql]);
        $clientes_cobrados = $stmt_clientes->fetchColumn();

        // --- CONSULTA 4: DETALLE DE PAGOS PARA LA TABLA ---
        $stmt_detalle = $pdo->prepare(
            "SELECT p.fecha_pago, p.monto, c.nombre, c.apellido, u.nombre_usuario
             FROM pagos p
             JOIN prestamos pr ON p.prestamo_id = pr.id
             JOIN clientes c ON pr.cliente_id = c.id
             JOIN usuarios u ON p.usuario_id = u.id
             WHERE p.fecha_pago BETWEEN ? AND ?
             ORDER BY p.fecha_pago DESC"
        );
        $stmt_detalle->execute([$fecha_desde_sql, $fecha_hasta_sql]);
        $pagos_detalle = $stmt_detalle->fetchAll();

    } catch (Exception $e) {
        $_SESSION['mensaje'] = "Error al consultar la caja: " . $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }
}
?>

<!-- Título -->
<h1 class="text-3xl font-bold text-white mb-6">
    Caja y Cierre de Pagos
</h1>

<!-- Mensajes de feedback -->
<?php
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-4 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            bg-red-900 border border-red-700 text-red-100
        <?php else: ?>
            bg-green-900 border border-green-700 text-green-100
        <?php endif; ?>
        rounded-md" role="alert">
        <?php 
            echo $_SESSION['mensaje']; 
            unset($_SESSION['mensaje']);
            unset($_SESSION['mensaje_tipo']);
        ?>
    </div>
<?php endif; ?>

<!-- ===== FORMULARIO DE FILTRO DE FECHAS ===== -->
<div class="bg-slate-800 rounded-lg shadow-lg p-4 mb-6">
    <form method="GET" action="index.php" class="flex flex-col md:flex-row md:items-end gap-4">
        <!-- Input oculto para que el router sepa dónde estamos -->
        <input type="hidden" name="vista" value="caja">
        
        <!-- Fecha Desde -->
        <div>
            <label for="fecha_desde" class="block text-sm font-medium text-slate-300 mb-2">Fecha Desde</label>
            <input type="date" id="fecha_desde" name="fecha_desde" 
                   value="<?= htmlspecialchars($fecha_desde) ?>" required 
                   class="w-full md:w-auto input-dark">
        </div>
        
        <!-- Fecha Hasta -->
        <div>
            <label for="fecha_hasta" class="block text-sm font-medium text-slate-300 mb-2">Fecha Hasta</label>
            <input type="date" id="fecha_hasta" name="fecha_hasta" 
                   value="<?= htmlspecialchars($fecha_hasta) ?>" required 
                   class="w-full md:w-auto input-dark">
        </div>
        
        <!-- Botón -->
        <div>
            <button type="submit" class="w-full md:w-auto bg-blue-600 text-white py-2 px-3 rounded-md font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <ion-icon name="search-outline" class="align-middle"></ion-icon>
                Consultar
            </button>
        </div>
    </form>
</div>

<!-- ===== TARJETAS DE TOTALES (PUNTO 5) ===== -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <!-- Total Cobrado -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-6">
        <h3 class="text-sm font-medium text-slate-400 uppercase">Total Cobrado</h3>
        <p class="text-3xl font-bold text-green-400 mt-2">
            $<?= number_format($total_cobrado ?? 0, 2, ',', '.') ?>
        </p>
    </div>
    
    <!-- Estimado a Cobrar -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-6">
        <h3 class="text-sm font-medium text-slate-400 uppercase">Estimado a Cobrar</h3>
        <p class="text-3xl font-bold text-yellow-400 mt-2">
            $<?= number_format($estimado_cobrar ?? 0, 2, ',', '.') ?>
        </p>
    </div>
    
    <!-- Clientes Cobrados -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-6">
        <h3 class="text-sm font-medium text-slate-400 uppercase">Clientes Cobrados</h3>
        <p class="text-3xl font-bold text-blue-400 mt-2">
            <?= $clientes_cobrados ?? 0 ?>
        </p>
    </div>
</div>

<!-- ===== TABLA DE DETALLE DE PAGOS ===== -->
<div class="bg-slate-800 rounded-lg shadow-lg">
    <h3 class="text-xl font-semibold text-white p-4 border-b border-slate-700">
        Detalle de Pagos
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px]">
            <thead class="bg-slate-700">
                <tr>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Fecha y Hora</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cliente</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cobrado por</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Monto</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pagos_detalle)): ?>
                    <tr>
                        <td colspan="4" class="text-center p-6 text-slate-400">
                            <?php if (isset($_GET['fecha_desde'])): ?>
                                No se encontraron pagos en el rango de fechas seleccionado.
                            <?php else: ?>
                                Seleccione un rango de fechas para ver el detalle.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagos_detalle as $pago): ?>
                        <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                            <td class="p-3 text-slate-300">
                                <?= date('d/m/Y H:i', strtotime($pago['fecha_pago'])) ?>
                            </td>
                            <td class="p-3 text-white">
                                <?= htmlspecialchars($pago['apellido'] . ', ' . $pago['nombre']) ?>
                            </td>
                            <td class="p-3 text-slate-300">
                                <?= htmlspecialchars($pago['nombre_usuario']) ?>
                            </td>
                            <td class="p-3 text-green-400 font-bold">
                                $<?= number_format($pago['monto'], 2, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 
  Estilos para los Inputs (copiados de clientes.php para consistencia)
-->
<style>
    .input-dark {
        background-color: #334155; /* slate-700 */
        border: 1px solid #475569; /* slate-600 */
        color: white;
        border-radius: 0.375rem; /* rounded-md */
        padding: 0.5rem 0.75rem; /* px-3 py-2 */
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); /* shadow-sm */
    }
    .input-dark:focus {
        outline: none;
        border-color: #3b82f6; /* blue-500 */
        box-shadow: 0 0 0 2px #3b82f6; /* focus:ring-2 focus:ring-blue-500 */
    }
    /* Arreglo para el selector de fecha en modo oscuro */
    .input-dark[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
    }
</style>

