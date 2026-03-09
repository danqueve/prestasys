<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}
?>

<!-- Librería PDF (Asegurarse de incluirla) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight mb-8">
    Gestión de Caja
</h1>

<!-- Mensajes de feedback -->
<?php
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-6 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400
        <?php else: ?>
            bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400
        <?php endif; ?>
        rounded-xl shadow-sm flex items-center gap-3" role="alert">
        <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>"
            class="text-xl"></ion-icon>
        <?php
        echo $_SESSION['mensaje'];
        unset($_SESSION['mensaje']);
        unset($_SESSION['mensaje_tipo']);
        ?>
    </div>
<?php endif; ?>

<!-- Filtro por Fechas -->
<div
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 mb-10 border border-slate-100 dark:border-slate-800">
    <form method="GET" action="index.php">
        <input type="hidden" name="vista" value="caja">
        <div class="flex flex-col md:flex-row gap-4 items-end">
            <div class="flex-grow text-slate-700 dark:text-slate-300">
                <label for="fecha_desde" class="block text-sm font-semibold mb-2">Desde</label>
                <input type="date" id="fecha_desde" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
            </div>
            <div class="flex-grow text-slate-700 dark:text-slate-300">
                <label for="fecha_hasta" class="block text-sm font-semibold mb-2">Hasta</label>
                <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                    style="color-scheme: dark;">
            </div>
            <div class="flex-shrink-0 flex gap-2 w-full md:w-auto">
                <button type="submit"
                    class="w-full md:w-auto bg-blue-600 text-white py-3 px-6 rounded-full font-semibold tracking-wide hover:bg-blue-700 hover:shadow-lg hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition-all duration-200">
                    Filtrar
                </button>
                <a href="index.php?vista=caja"
                    class="w-full md:w-auto bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-center py-3 px-6 rounded-full font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 transition-all duration-200">
                    Limpiar
                </a>
            </div>
        </div>
    </form>
</div>

<!-- RESUMEN DEL PERIODO (Visible en pantalla y PDF) -->
<h2 class="text-xl font-bold text-slate-900 dark:text-white mb-4 pl-3 border-l-4 border-blue-500 track-tight">Resumen
    del Periodo
    <span class="text-sm font-normal text-slate-500 ml-2">(<?= date('d/m/Y', strtotime($fecha_desde)) ?> al
        <?= date('d/m/Y', strtotime($fecha_hasta)) ?>)</span>
</h2>
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
    <div
        class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border-t-4 border-emerald-500 hover:-translate-y-1 transition-transform">
        <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest">Total
            Cobrado</span>
        <p class="text-3xl font-black text-slate-900 dark:text-white mt-1">
            $<?= number_format($total_cobrado_periodo, 2, ',', '.') ?></p>
    </div>
    <div
        class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border-t-4 border-rose-500 hover:-translate-y-1 transition-transform">
        <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest">Total Prestado /
            Egresos</span>
        <p class="text-3xl font-black text-slate-900 dark:text-white mt-1">
            $<?= number_format($total_prestado_periodo, 2, ',', '.') ?></p>
    </div>
    <div
        class="bg-white dark:bg-slate-900 p-6 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border-t-4 <?= $diferencia_periodo >= 0 ? 'border-blue-500' : 'border-orange-500' ?> hover:-translate-y-1 transition-transform">
        <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest">Diferencia
            (Balance)</span>
        <p
            class="text-3xl font-black mt-1 <?= $diferencia_periodo >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' ?>">
            $<?= number_format($diferencia_periodo, 2, ',', '.') ?>
        </p>
    </div>
</div>

<!-- Tarjetas de Saldos Globales -->
<h2
    class="text-xl font-bold text-slate-900 dark:text-white mb-4 pl-3 border-l-4 border-slate-300 dark:border-slate-700 track-tight">
    Métricas Históricas Globales</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <!-- 1. Saldo en Caja -->
    <div
        class="bg-white dark:bg-slate-900 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 border border-slate-100 dark:border-slate-800">
        <span
            class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest flex items-center gap-1 mb-1"><ion-icon
                name="wallet" class="text-blue-500 text-sm"></ion-icon> Saldo Actual en Caja</span>
        <p
            class="text-2xl font-black <?= ($saldo_actual_global >= 0) ? 'text-slate-900 dark:text-white' : 'text-red-500'; ?>">
            $<?= number_format($saldo_actual_global, 0, ',', '.') ?>
        </p>
    </div>

    <!-- 2. Capital en la Calle -->
    <div
        class="bg-white dark:bg-slate-900 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 border border-slate-100 dark:border-slate-800">
        <span
            class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest flex items-center gap-1 mb-1"><ion-icon
                name="briefcase" class="text-yellow-500 text-sm"></ion-icon> Capital Activo</span>
        <p class="text-2xl font-black text-slate-900 dark:text-white">
            $<?= number_format($capital_en_calle, 0, ',', '.') ?>
        </p>
    </div>

    <!-- 3. Total Cobrado -->
    <div
        class="bg-white dark:bg-slate-900 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 border border-slate-100 dark:border-slate-800">
        <span
            class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest flex items-center gap-1 mb-1"><ion-icon
                name="cash" class="text-emerald-500 text-sm"></ion-icon> Total Cobrado Hist.</span>
        <p class="text-2xl font-black text-slate-900 dark:text-white">
            $<?= number_format($total_cobrado_historico, 0, ',', '.') ?>
        </p>
    </div>

    <!-- 4. Saldo Pendiente -->
    <div
        class="bg-white dark:bg-slate-900 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 border border-slate-100 dark:border-slate-800">
        <span
            class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest flex items-center gap-1 mb-1"><ion-icon
                name="time" class="text-orange-500 text-sm"></ion-icon> Pendiente de Cobro</span>
        <p class="text-2xl font-black text-slate-900 dark:text-white">
            $<?= number_format($saldo_pendiente_activo, 0, ',', '.') ?>
        </p>
    </div>
</div>

<!-- TARJETA DESTACADA: Estimado a Cobrar -->
<div
    class="bg-gradient-to-r from-blue-600 to-indigo-600 p-8 rounded-3xl shadow-xl shadow-blue-500/20 mb-10 overflow-hidden relative">
    <div class="absolute top-0 right-0 p-4 opacity-10 rotate-12">
        <ion-icon name="rocket" class="text-9xl text-white"></ion-icon>
    </div>
    <div class="flex flex-col md:flex-row justify-between items-center relative z-10">
        <div>
            <h3 class="text-xl font-bold text-white tracking-tight">Total Estimado a Cobrar (Activos)</h3>
            <p class="text-sm text-blue-100 mt-1 max-w-lg">Suma total de todas las cuotas pendientes de devolución para
                clientes activos.
            </p>
        </div>
        <p class="text-4xl font-black text-white mt-4 md:mt-0 drop-shadow-md">
            $<?= number_format($estimado_a_cobrar_activo, 0, ',', '.') ?>
        </p>
    </div>
</div>

<!-- Formulario Manual (Plegable) -->
<div x-data="{ openForm: false }"
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] mb-10 overflow-hidden border border-slate-100 dark:border-slate-800">
    <button @click="openForm = !openForm"
        class="w-full p-6 text-left focus:outline-none flex justify-between items-center bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/50 dark:hover:bg-slate-800 transition-colors">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <div
                class="bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 p-2 rounded-full flex items-center">
                <ion-icon name="add" class="text-xl"></ion-icon>
            </div>
            Agregar Movimiento Manual
        </h2>
        <span class="transition-transform duration-300 text-slate-400" :class="{ 'rotate-180': openForm }">
            <ion-icon name="chevron-down-outline" class="text-2xl"></ion-icon>
        </span>
    </button>
    <div x-show="openForm" x-transition class="p-8 border-t border-slate-100 dark:border-slate-800">
        <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
            Usa esto para cargar tu Saldo Inicial, Aportes de Capital o retiros de Sueldo.
        </p>
        <form action="../src/controllers/agregar_movimiento_caja.php" method="POST">
            <?php csrf_field(); ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label for="tipo_movimiento"
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tipo</label>
                    <select id="tipo_movimiento" name="tipo_movimiento"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 transition-all outline-none">
                        <option value="ingreso">Ingreso (Entrada)</option>
                        <option value="egreso">Egreso (Salida)</option>
                    </select>
                </div>
                <div>
                    <label for="monto"
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Monto</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 font-bold">$</span>
                        <input type="number" step="0.01" id="monto" name="monto" required
                            class="w-full pl-8 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 transition-all shadow-sm outline-none"
                            placeholder="50000">
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label for="concepto"
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Concepto</label>
                    <input type="text" id="concepto" name="concepto" required
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 transition-all shadow-sm outline-none"
                        placeholder="Ej: Capital Inicial, Retiro de sueldo, etc.">
                </div>
                <div class="md:col-span-1 flex items-end">
                    <button type="submit"
                        class="w-full bg-blue-600 text-white py-3 px-6 rounded-full font-semibold hover:bg-blue-700 hover:shadow-lg focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all duration-200">
                        Agregar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


<!-- Historial de Movimientos -->
<div
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] mt-8 overflow-hidden border border-slate-100 dark:border-slate-800">
    <div
        class="flex justify-between items-center p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
        <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <ion-icon name="list" class="text-blue-500"></ion-icon>
            Historial de Movimientos
        </h2>
        <button id="exportar-pdf-caja"
            class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-2 px-4 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 text-sm flex items-center gap-2 transition-colors">
            <ion-icon name="document-text-outline" class="text-lg"></ion-icon>
            Exportar PDF
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px] text-left border-collapse">
            <thead
                class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                <tr>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Fecha</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Concepto</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Ingreso</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Egreso</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-right">Registrado por</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                <?php if (empty($movimientos_paginados)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-8 text-slate-500 dark:text-slate-400">
                            No hay movimientos en el rango de fechas seleccionado.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($movimientos_paginados as $m): ?>
                        <tr
                            class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <td class="p-4 text-slate-600 dark:text-slate-300 font-medium whitespace-nowrap">
                                <?= date('d/m/Y H:i', strtotime($m['fecha'])) ?>
                            </td>
                            <td class="p-4 text-slate-900 dark:text-white font-medium">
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
                                        class="ml-2 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                        Ver Préstamo &rarr;
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 font-bold text-emerald-600 dark:text-emerald-400">
                                <?php if ($m['tipo_movimiento'] == 'ingreso'): ?>
                                    $<?= number_format($m['monto'], 2, ',', '.') ?>
                                <?php else: ?>
                                    <span class="text-slate-300 dark:text-slate-600">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 font-bold text-rose-600 dark:text-rose-400">
                                <?php if ($m['tipo_movimiento'] == 'egreso'): ?>
                                    $<?= number_format($m['monto'], 2, ',', '.') ?>
                                <?php else: ?>
                                    <span class="text-slate-300 dark:text-slate-600">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-slate-500 dark:text-slate-400 text-right">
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
        <div
            class="p-6 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row justify-between items-center text-sm text-slate-500 dark:text-slate-400 gap-4">
            <div>
                Página <strong class="text-slate-900 dark:text-white"><?= $pagina ?></strong> de <strong
                    class="text-slate-900 dark:text-white"><?= $total_paginas ?></strong> (Total:
                <?= $total_registros ?> movimientos)
            </div>
            <div class="flex gap-2">
                <!-- Anterior -->
                <?php if ($pagina > 1): ?>
                    <a href="index.php?vista=caja&pagina=<?= $pagina - 1 ?>&fecha_desde=<?= htmlspecialchars($fecha_desde) ?>&fecha_hasta=<?= htmlspecialchars($fecha_hasta) ?>"
                        class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-2 px-4 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        &larr; Anterior
                    </a>
                <?php else: ?>
                    <span
                        class="bg-slate-100 dark:bg-slate-800/50 border border-transparent dark:border-slate-800 text-slate-400 dark:text-slate-600 py-2 px-4 rounded-full cursor-not-allowed">
                        &larr; Anterior
                    </span>
                <?php endif; ?>

                <!-- Siguiente -->
                <?php if ($pagina < $total_paginas): ?>
                    <a href="index.php?vista=caja&pagina=<?= $pagina + 1 ?>&fecha_desde=<?= htmlspecialchars($fecha_desde) ?>&fecha_hasta=<?= htmlspecialchars($fecha_hasta) ?>"
                        class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-2 px-4 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Siguiente &rarr;
                    </a>
                <?php else: ?>
                    <span
                        class="bg-slate-100 dark:bg-slate-800/50 border border-transparent dark:border-slate-800 text-slate-400 dark:text-slate-600 py-2 px-4 rounded-full cursor-not-allowed">
                        Siguiente &rarr;
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Script para Exportar PDF EXTRAÍDO LOCALMENTE -->
<script>
    window.cajaConfig = {
        datosPDF: <?php echo $json_pdf_data ?: '[]'; ?>,
        fechaDesde: "<?php echo date('d/m/Y', strtotime($fecha_desde)); ?>",
        fechaHasta: "<?php echo date('d/m/Y', strtotime($fecha_hasta)); ?>",
        totalCobrado: "<?php echo number_format($total_cobrado_periodo, 2, ',', '.'); ?>",
        totalPrestado: "<?php echo number_format($total_prestado_periodo, 2, ',', '.'); ?>",
        diferencia: "<?php echo number_format($diferencia_periodo, 2, ',', '.'); ?>"
    };
</script>
<script src="js/caja.js"></script>

<!-- Estilos (Ya migrados a input.css) -->
<style>
    /* 
    Se remueven los estilos .input-dark inline porque 
    ahora se aplican directo desde las clases Tailwind v4 en el HTML.
*/
</style>