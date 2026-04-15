<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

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
    $stmt_ingresos_total = $pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso'");
    $total_ingresos_global = (float)$stmt_ingresos_total->fetchColumn();
    $stmt_egresos_total = $pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'egreso'");
    $total_egresos_global = (float)$stmt_egresos_total->fetchColumn();
    $saldo_actual_global = $total_ingresos_global - $total_egresos_global;

    $stmt_capital_calle = $pdo->query("SELECT SUM(monto_capital) FROM prestamos WHERE estado = 'activo'");
    $capital_en_calle = (float)$stmt_capital_calle->fetchColumn();

    $stmt_estimado_cobrar = $pdo->query("SELECT SUM(monto_total) FROM prestamos WHERE estado = 'activo'");
    $estimado_a_cobrar_activo = (float)$stmt_estimado_cobrar->fetchColumn();

    $stmt_cobrado_total = $pdo->query("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso' AND pago_id IS NOT NULL");
    $total_cobrado_historico = (float)$stmt_cobrado_total->fetchColumn();
    
    $stmt_saldo_pendiente = $pdo->query("
        SELECT SUM(cu.saldo_pendiente) 
        FROM cuotas cu
        JOIN prestamos p ON cu.prestamo_id = p.id
        WHERE p.estado = 'activo' AND cu.estado IN ('pendiente', 'parcial', 'atrasada')
    ");
    $saldo_pendiente_activo = (float)$stmt_saldo_pendiente->fetchColumn();

    // --- 2.1 Calcular Totales del PERIODO SELECCIONADO (Para PDF y Vista) ---
    // Cobrado en el periodo (Ingresos)
    $stmt_cobrado_p = $pdo->prepare("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'ingreso' AND fecha BETWEEN ? AND ?");
    $stmt_cobrado_p->execute($params_fecha);
    $total_cobrado_periodo = (float)$stmt_cobrado_p->fetchColumn();

    // Prestado/Egresado en el periodo
    $stmt_prestado_p = $pdo->prepare("SELECT SUM(monto) FROM movimientos_caja WHERE tipo_movimiento = 'egreso' AND fecha BETWEEN ? AND ?");
    $stmt_prestado_p->execute($params_fecha);
    $total_prestado_periodo = (float)$stmt_prestado_p->fetchColumn();

    // Diferencia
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
    $stmt_count_total = $pdo->prepare("SELECT COUNT(*) FROM movimientos_caja m " . $sql_where);
    $stmt_count_total->execute($params_fecha);
    $total_registros = (int)$stmt_count_total->fetchColumn();
    $total_paginas = ceil($total_registros / $limite);

    // Obtener paginados
    $params_paginados = array_merge($params_fecha, [$limite, $offset]);
    $stmt_historial = $pdo->prepare(
        $sql_base . $sql_where . " ORDER BY m.fecha DESC, m.id DESC LIMIT ? OFFSET ?"
    );
    $stmt_historial->execute($params_paginados);
    $movimientos_paginados = $stmt_historial->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener TODOS para PDF
    $stmt_pdf = $pdo->prepare(
        $sql_base . $sql_where . " ORDER BY m.fecha DESC, m.id DESC"
    );
    $stmt_pdf->execute($params_fecha);
    $movimientos_pdf = $stmt_pdf->fetchAll(PDO::FETCH_ASSOC);


} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al cargar la caja: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    $saldo_actual_global = 0; $capital_en_calle = 0; $total_cobrado_historico = 0; $estimado_a_cobrar_activo = 0; $saldo_pendiente_activo = 0;
    $movimientos_paginados = []; $movimientos_pdf = [];
    $total_paginas = 1;
}

// Preparar datos para el PDF
$json_pdf_data = json_encode($movimientos_pdf);

?>

<!-- Librería PDF (Asegurarse de incluirla) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<h1 class="text-3xl font-bold text-white mb-6">
    Gestión de Caja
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

<!-- Filtro por Fechas -->
<div class="bg-slate-800 rounded-lg shadow-lg p-4 mb-6">
    <form method="GET" action="index.php">
        <input type="hidden" name="vista" value="caja">
        <div class="flex flex-col md:flex-row gap-4 items-end">
            <div class="flex-grow">
                <label for="fecha_desde" class="block text-sm font-medium text-slate-300 mb-2">Desde</label>
                <input type="date" id="fecha_desde" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>" class="w-full input-dark">
            </div>
            <div class="flex-grow">
                <label for="fecha_hasta" class="block text-sm font-medium text-slate-300 mb-2">Hasta</label>
                <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>" class="w-full input-dark">
            </div>
            <div class="flex-shrink-0 flex gap-2 w-full md:w-auto">
                <button type="submit" class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                    Filtrar
                </button>
                <a href="index.php?vista=caja" class="w-full md:w-auto bg-slate-600 text-white text-center py-2 px-4 rounded-md font-semibold hover:bg-slate-500">
                    Limpiar
                </a>
            </div>
        </div>
    </form>
</div>

<!-- RESUMEN DEL PERIODO (Visible en pantalla y PDF) -->
<h2 class="text-xl font-bold text-white mb-4 pl-1 border-l-4 border-indigo-500">Resumen del Periodo (<?= date('d/m/Y', strtotime($fecha_desde)) ?> al <?= date('d/m/Y', strtotime($fecha_hasta)) ?>)</h2>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="bg-slate-800 p-4 rounded-lg border-l-4 border-green-500">
        <span class="text-slate-400 text-xs font-bold uppercase">Total Cobrado</span>
        <p class="text-2xl font-bold text-white">$<?= number_format($total_cobrado_periodo, 2, ',', '.') ?></p>
    </div>
    <div class="bg-slate-800 p-4 rounded-lg border-l-4 border-red-500">
        <span class="text-slate-400 text-xs font-bold uppercase">Total Prestado / Egresos</span>
        <p class="text-2xl font-bold text-white">$<?= number_format($total_prestado_periodo, 2, ',', '.') ?></p>
    </div>
    <div class="bg-slate-800 p-4 rounded-lg border-l-4 <?= $diferencia_periodo >= 0 ? 'border-blue-500' : 'border-orange-500' ?>">
        <span class="text-slate-400 text-xs font-bold uppercase">Diferencia (Balance)</span>
        <p class="text-2xl font-bold <?= $diferencia_periodo >= 0 ? 'text-blue-400' : 'text-orange-400' ?>">
            $<?= number_format($diferencia_periodo, 2, ',', '.') ?>
        </p>
    </div>
</div>

<!-- Tarjetas de Saldos Globales -->
<h2 class="text-xl font-bold text-white mb-4 pl-1 border-l-4 border-slate-500">Métricas Históricas Globales</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- 1. Saldo en Caja -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 border-l-4 border-blue-500">
        <span class="text-xs font-medium text-slate-400 uppercase">Saldo Actual en Caja</span>
        <p class="text-2xl font-bold <?= ($saldo_actual_global >= 0) ? 'text-white' : 'text-red-400'; ?>">
            $<?= number_format($saldo_actual_global, 0, ',', '.') ?>
        </p>
    </div>
    
    <!-- 2. Capital en la Calle -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 border-l-4 border-yellow-500">
        <span class="text-xs font-medium text-slate-400 uppercase">Capital Prestado (Activo)</span>
        <p class="text-2xl font-bold text-yellow-400">
            $<?= number_format($capital_en_calle, 0, ',', '.') ?>
        </p>
    </div>

    <!-- 3. Total Cobrado -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 border-l-4 border-green-500">
        <span class="text-xs font-medium text-slate-400 uppercase">Total Cobrado (Hist.)</span>
        <p class="text-2xl font-bold text-green-400">
            $<?= number_format($total_cobrado_historico, 0, ',', '.') ?>
        </p>
    </div>
    
    <!-- 4. Saldo Pendiente -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 border-l-4 border-orange-500">
        <span class="text-xs font-medium text-slate-400 uppercase">Pendiente de Cobro</span>
        <p class="text-2xl font-bold text-orange-400">
            $<?= number_format($saldo_pendiente_activo, 0, ',', '.') ?>
        </p>
    </div>
</div>

<!-- TARJETA DESTACADA: Estimado a Cobrar -->
<div class="bg-slate-700/80 p-4 rounded-lg shadow-md mb-6 border border-slate-600">
    <div class="flex flex-col md:flex-row justify-between items-center">
        <div>
            <h3 class="text-lg font-semibold text-white">Total Estimado a Cobrar (Préstamos Activos):</h3>
            <p class="text-xs text-slate-400 mt-1">Suma total de lo que deberían devolver todos los clientes activos.</p>
        </div>
        <p class="text-3xl font-bold text-purple-400 mt-2 md:mt-0">
            $<?= number_format($estimado_a_cobrar_activo, 0, ',', '.') ?>
        </p>
    </div>
</div>

<!-- Formulario Manual (Plegable) -->
<div x-data="{ openForm: false }" class="bg-slate-800 rounded-lg shadow-lg mb-6">
    <button @click="openForm = !openForm" class="w-full p-4 text-left">
        <h2 class="text-xl font-semibold text-blue-400">
            <ion-icon name="add-circle-outline" class="align-middle"></ion-icon>
            Agregar Movimiento Manual
            <span class="float-right transition-transform" :class="{ 'rotate-180': openForm }">
                <ion-icon name="chevron-down-outline"></ion-icon>
            </span>
        </h2>
    </button>
    <div x-show="openForm" x-transition class="p-6 border-t border-slate-700">
        <p class="text-sm text-slate-400 mb-4">
            Usa esto para cargar tu Saldo Inicial, Aportes de Capital o retiros de Sueldo.
        </p>
        <form action="../src/controllers/agregar_movimiento_caja.php" method="POST">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="tipo_movimiento" class="block text-sm font-medium text-slate-300 mb-2">Tipo</label>
                    <select id="tipo_movimiento" name="tipo_movimiento" class="w-full input-dark">
                        <option value="ingreso">Ingreso (Entrada)</option>
                        <option value="egreso">Egreso (Salida)</option>
                    </select>
                </div>
                <div>
                    <label for="monto" class="block text-sm font-medium text-slate-300 mb-2">Monto</label>
                    <input type="number" step="0.01" id="monto" name="monto" required class="w-full input-dark" placeholder="Ej: 50000">
                </div>
                <div class="md:col-span-2">
                    <label for="concepto" class="block text-sm font-medium text-slate-300 mb-2">Concepto</label>
                    <input type="text" id="concepto" name="concepto" required class="w-full input-dark" placeholder="Ej: Capital Inicial, Retiro de sueldo, etc.">
                </div>
                <div class="md:col-span-1 flex items-end">
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                        Agregar Movimiento
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- Historial de Movimientos -->
<div class="bg-slate-800 rounded-lg shadow-lg mt-6">
    <div class="flex justify-between items-center p-4 border-b border-slate-700">
        <h2 class="text-xl font-semibold text-blue-400">
            Historial de Movimientos (Filtrado)
        </h2>
        <button id="exportar-pdf-caja" class="bg-green-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-green-700 text-sm">
            <ion-icon name="document-text-outline" class="align-middle mr-1"></ion-icon>
            Exportar PDF
        </button>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px]">
            <thead class="bg-slate-700">
                <tr>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Fecha</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Concepto</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Ingreso</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Egreso</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Registrado por</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movimientos_paginados)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-6 text-slate-400">
                            No hay movimientos en el rango de fechas seleccionado.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimientos_paginados as $m): ?>
                        <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                            <td class="p-3 text-slate-300">
                                <?= date('d/m/Y H:i', strtotime($m['fecha'])) ?>
                            </td>
                            <td class="p-3 text-white">
                                <?php 
                                    // LOGICA DE NOMBRE ACTUALIZADO
                                    $concepto_mostrar = htmlspecialchars($m['concepto']);
                                    if (!empty($m['cliente_nombre']) && !empty($m['cliente_apellido'])) {
                                        $nombre_completo = htmlspecialchars($m['cliente_apellido'] . ', ' . $m['cliente_nombre']);
                                        if ($m['pago_id']) {
                                            $concepto_mostrar = "Pago de cuota: " . $nombre_completo;
                                        } elseif ($m['prestamo_id']) {
                                            $concepto_mostrar = "Nuevo Préstamo: " . $nombre_completo;
                                        }
                                    }
                                    echo $concepto_mostrar;
                                ?>
                                <?php if ($m['prestamo_id']): ?>
                                    <a href="index.php?vista=detalle_cliente&prestamo_id=<?= $m['prestamo_id'] ?>" 
                                       class="text-xs text-blue-400 hover:text-blue-300 block">
                                        (Ver Préstamo)
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 font-semibold text-green-500">
                                <?php if ($m['tipo_movimiento'] == 'ingreso'): ?>
                                    $<?= number_format($m['monto'], 2, ',', '.') ?>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 font-semibold text-red-500">
                                <?php if ($m['tipo_movimiento'] == 'egreso'): ?>
                                    $<?= number_format($m['monto'], 2, ',', '.') ?>
                                <?php endif; ?>
                            </td>
                            <td class="p-3 text-slate-400">
                                <?= htmlspecialchars($m['nombre_usuario']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <?php if ($total_paginas > 1): ?>
    <div class="p-4 border-t border-slate-700 flex justify-between items-center text-sm text-slate-400">
        <div>
            Página <strong><?= $pagina ?></strong> de <strong><?= $total_paginas ?></strong> (Total: <?= $total_registros ?> movimientos)
        </div>
        <div class="flex gap-2">
            <!-- Anterior -->
            <?php if ($pagina > 1): ?>
                <a href="index.php?vista=caja&pagina=<?= $pagina - 1 ?>&fecha_desde=<?= htmlspecialchars($fecha_desde) ?>&fecha_hasta=<?= htmlspecialchars($fecha_hasta) ?>"
                   class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-slate-500">
                   &laquo; Anterior
                </a>
            <?php else: ?>
                <span class="bg-slate-700 text-slate-500 py-2 px-4 rounded-md cursor-not-allowed">
                    &laquo; Anterior
                </span>
            <?php endif; ?>
            
            <!-- Siguiente -->
            <?php if ($pagina < $total_paginas): ?>
                <a href="index.php?vista=caja&pagina=<?= $pagina + 1 ?>&fecha_desde=<?= htmlspecialchars($fecha_desde) ?>&fecha_hasta=<?= htmlspecialchars($fecha_hasta) ?>"
                   class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-slate-500">
                    Siguiente &raquo;
                </a>
            <?php else: ?>
                <span class="bg-slate-700 text-slate-500 py-2 px-4 rounded-md cursor-not-allowed">
                    Siguiente &raquo;
                </span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Script para Exportar PDF ACTUALIZADO -->
<script>
document.getElementById('exportar-pdf-caja').addEventListener('click', function () {
    // Obtenemos los datos pasados desde PHP
    const datosPDF = <?php echo $json_pdf_data; ?>;
    const fechaDesde = "<?php echo date('d/m/Y', strtotime($fecha_desde)); ?>";
    const fechaHasta = "<?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>";
    
    // --- DATOS DEL RESUMEN DEL PERIODO ---
    const totalCobrado = "<?php echo number_format($total_cobrado_periodo, 2, ',', '.'); ?>";
    const totalPrestado = "<?php echo number_format($total_prestado_periodo, 2, ',', '.'); ?>";
    const diferencia = "<?php echo number_format($diferencia_periodo, 2, ',', '.'); ?>";

    if (datosPDF.length === 0) {
        alert("No hay movimientos en este rango de fechas para exportar.");
        return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
    const titulo = `Reporte de Caja (Desde ${fechaDesde} hasta ${fechaHasta})`;

    // Cabeceras del PDF
    const head = [[
        'Fecha', 'Concepto', 'Registrado por', 'Ingreso', 'Egreso'
    ]];

    // Cuerpo del PDF
    const body = datosPDF.map(fila => {
        let fecha = new Date(fila.fecha).toLocaleString('es-AR', {
            day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
        });
        
        let concepto = fila.concepto;
        if (fila.cliente_nombre) {
             let nombreCompleto = fila.cliente_apellido + ', ' + fila.cliente_nombre;
             if (fila.pago_id) {
                 concepto = "Pago de cuota: " + nombreCompleto;
             } else if (fila.prestamo_id) {
                 concepto = "Nuevo Préstamo: " + nombreCompleto;
             }
        }

        let usuario = fila.nombre_usuario;
        
        let ingreso = (fila.tipo_movimiento === 'ingreso') 
            ? new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(fila.monto)
            : '';
            
        let egreso = (fila.tipo_movimiento === 'egreso') 
            ? new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(fila.monto)
            : '';
        
        return [fecha, concepto, usuario, ingreso, egreso];
    });
    
    // Generar la tabla en el PDF
    doc.autoTable({
        head: head,
        body: body,
        styles: { cellPadding: 5, fontSize: 8 },
        headStyles: { fillColor: [30, 41, 59], textColor: [203, 213, 225], fontSize: 9 },
        columnStyles: {
            3: { halign: 'right' }, // Ingreso
            4: { halign: 'right' }  // Egreso
        },
        margin: { top: 110, right: 40, bottom: 40, left: 40 }, // Aumentamos margen superior para los totales
        didDrawPage: function(data) {
            // Título
            doc.setFontSize(16);
            doc.text(titulo, doc.internal.pageSize.getWidth() / 2, 40, { align: 'center' });
            
            doc.setFontSize(10);
            doc.text("Generado el: " + new Date().toLocaleString('es-AR'), 40, 55);

            // --- SECCIÓN DE RESUMEN EN EL PDF ---
            doc.setDrawColor(0);
            doc.setFillColor(240, 240, 240);
            doc.rect(40, 65, 515, 35, 'F'); // Caja gris de fondo

            doc.setFontSize(10);
            doc.setFont("helvetica", "bold");
            
            // Total Cobrado
            doc.setTextColor(22, 163, 74); // Verde
            doc.text(`Cobrado: $${totalCobrado}`, 50, 85);

            // Total Prestado
            doc.setTextColor(220, 38, 38); // Rojo
            doc.text(`Prestado: $${totalPrestado}`, 200, 85);

            // Diferencia
            doc.setTextColor(0, 0, 0); // Negro
            doc.text(`Diferencia: $${diferencia}`, 380, 85);
        },
        startY: 110 // La tabla empieza después del resumen
    });
    
    doc.output('dataurlnewwindow');
});
</script>

<!-- Estilos -->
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
    .input-dark[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
    }
</style>