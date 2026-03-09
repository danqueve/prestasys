<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- LÓGICA DE RENOVACIÓN ---
$cliente_a_renovar = null;
$abrir_modal_renovar = false;
if (isset($_GET['renovar_id'])) {
    $renovar_id = (int) $_GET['renovar_id'];
    try {
        $stmt_renovar = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
        $stmt_renovar->execute([$renovar_id]);
        $cliente_a_renovar = $stmt_renovar->fetch(PDO::FETCH_ASSOC);
        if ($cliente_a_renovar) {
            $abrir_modal_renovar = true;
        } else {
            $_SESSION['mensaje'] = "No se encontró el cliente a renovar.";
            $_SESSION['mensaje_tipo'] = 'error';
        }
    } catch (Exception $e) {
        error_log($e->getMessage());
        $_SESSION['mensaje'] = "Error al buscar cliente:  Intente nuevamente.";
        $_SESSION['mensaje_tipo'] = 'error';
    }
}
// --- FIN LÓGICA DE RENOVACIÓN ---

// --- 1. OBTENER FILTROS ---
$dia_filtro = $_GET['dia_filtro'] ?? null;
$search_nombre = $_GET['search_nombre'] ?? '';

// --- 2. CONSTRUIR CONSULTA DINÁMICA ---
$sql = "
    SELECT 
        c.id as cliente_id, c.nombre, c.apellido, c.telefono, c.dni,
        p.id as prestamo_id, p.monto_total, p.monto_cuota, p.dia_pago_semanal, p.cantidad_cuotas,
        
        (SELECT SUM(cu.saldo_pendiente) 
         FROM cuotas cu 
         WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as saldo_deudor,
         
        (SELECT MIN(cu.fecha_vencimiento) 
         FROM cuotas cu 
         WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as proximo_vencimiento,
         
        (SELECT MAX(pa.fecha_pago) 
         FROM pagos pa 
         WHERE pa.prestamo_id = p.id) as ultimo_pago,
         
        (SELECT COUNT(*) 
         FROM cuotas cu_pagadas 
         WHERE cu_pagadas.prestamo_id = p.id AND cu_pagadas.estado = 'pagada') as cuotas_pagadas
         
    FROM clientes c
    JOIN prestamos p ON c.id = p.cliente_id
    WHERE p.estado = 'activo'
";

$params = [];
if (!empty($dia_filtro) && $dia_filtro >= 1 && $dia_filtro <= 6) {
    $sql .= " AND p.dia_pago_semanal = ?";
    $params[] = $dia_filtro;
}
if (!empty($search_nombre)) {
    $sql .= " AND (c.nombre LIKE ? OR c.apellido LIKE ?)";
    $params[] = "%$search_nombre%";
    $params[] = "%$search_nombre%";
}
$sql .= " ORDER BY c.apellido ASC, c.nombre ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al cargar clientes: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    $clientes = [];
}

// --- NUEVO: CALCULAR TOTAL PARA PDF ---
$total_saldo_deudor_dia = 0;
foreach ($clientes as $c) {
    $total_saldo_deudor_dia += $c['saldo_deudor'] ?? 0;
}
// --- FIN NUEVO CÁLCULO ---

$titulo_reporte = "Reporte de Clientes";
if ($dia_filtro) {
    $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $titulo_reporte = "Reporte Clientes - Día: " . ($dias[$dia_filtro - 1] ?? 'Todos');
}
if (!empty($search_nombre)) {
    $titulo_reporte = "Reporte Clientes (Búsqueda)";
}
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<div x-data="{ 
    openModal: <?= $abrir_modal_renovar ? 'true' : 'false' ?>, 
    openPagoModal: false, 
    clienteSeleccionado: {}
}">

    <!-- Título y Botón Nuevo Cliente -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
        <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">
            Gestión de Clientes
        </h1>
        <button @click="openModal = true"
            class="w-full md:w-auto bg-blue-600 text-white py-3 px-6 rounded-full font-semibold tracking-wide hover:bg-blue-700 hover:shadow-lg hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition-all duration-200 shadow-sm flex items-center justify-center gap-2">
            <ion-icon name="add-outline" class="text-xl"></ion-icon>
            Nuevo Cliente
        </button>
    </div>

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

    <!-- Filtros y Búsqueda -->
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-6 mb-10 border border-slate-100 dark:border-slate-800">
        <form method="GET" action="index.php">
            <input type="hidden" name="vista" value="clientes">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Filtrar por Día
                        de Pago</label>
                    <div class="flex flex-wrap gap-2">
                        <?php $dias = ['L', 'M', 'X', 'J', 'V', 'S']; ?>
                        <?php foreach ($dias as $i => $dia): ?>
                            <?php $dia_num = $i + 1; ?>
                            <a href="index.php?vista=clientes&dia_filtro=<?php echo $dia_num; ?>&search_nombre=<?php echo htmlspecialchars($search_nombre); ?>"
                                class="w-10 h-10 flex items-center justify-center rounded-full text-sm font-bold transition-all shadow-sm
                                      <?php echo ($dia_filtro == $dia_num) ? 'bg-blue-600 text-white shadow-md transform -translate-y-0.5 ring-2 ring-blue-600 ring-offset-2 dark:ring-offset-slate-900' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100 dark:bg-slate-800/50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-700'; ?>">
                                <?php echo $dia; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label for="search_nombre"
                        class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Buscar
                        Cliente</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <ion-icon name="search-outline"></ion-icon>
                        </span>
                        <input type="text" id="search_nombre" name="search_nombre"
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                            value="<?php echo htmlspecialchars($search_nombre); ?>" placeholder="Juan Pérez">
                    </div>
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit"
                        class="w-full md:w-auto bg-blue-600 text-white py-3 px-6 rounded-full font-semibold hover:bg-blue-700 hover:shadow-lg focus:ring-2 focus:ring-offset-2 focus:ring-blue-600 transition-all duration-200">
                        Buscar
                    </button>
                    <a href="index.php?vista=clientes"
                        class="w-full md:w-auto bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 text-center py-3 px-6 rounded-full font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors">
                        Limpiar
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL PARA NUEVO CLIENTE/PRÉSTAMO -->
    <div x-show="openModal" x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 backdrop-blur-none" x-transition:enter-end="opacity-100 backdrop-blur-sm"
        x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 backdrop-blur-sm"
        x-transition:leave-end="opacity-0 backdrop-blur-none"
        class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 overflow-y-auto"
        @click.away="openModal = false" style="display: none;">

        <div @click.stop
            class="bg-white dark:bg-slate-900 rounded-3xl shadow-2xl w-full max-w-3xl max-h-[95vh] flex flex-col relative overflow-hidden ring-1 ring-slate-200 dark:ring-slate-800"
            x-show="openModal" x-transition:enter="ease-out duration-300 delay-100"
            x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95">

            <div
                class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 p-6 sticky top-0 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md z-10">
                <h3 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
                    <div class="bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 p-2 rounded-xl">
                        <ion-icon name="person-add" class="text-xl"></ion-icon>
                    </div>
                    <?= $abrir_modal_renovar ? 'Renovar Crédito' : 'Nuevo Cliente y Préstamo' ?>
                </h3>
                <button @click="openModal = false"
                    class="text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 p-2 rounded-full transition-colors">
                    <ion-icon name="close" class="text-2xl"></ion-icon>
                </button>
            </div>

            <form action="../src/controllers/guardar_cliente_prestamo.php" method="POST" x-data="{ 
                      frecuencia: 'semanal', 
                      cantidad_cuotas: '', 
                      monto_cuota: '',
                      get montoTotalCalculado() {
                          const cant = parseFloat(this.cantidad_cuotas) || 0;
                          const monto = parseFloat(this.monto_cuota) || 0;
                          const total = (cant * monto);
                          return isNaN(total) ? 0.00 : total;
                      }
                  }" class="overflow-y-auto">

                <?php if ($abrir_modal_renovar && $cliente_a_renovar): ?>
                    <input type="hidden" name="cliente_id" value="<?= $cliente_a_renovar['id'] ?>">
                <?php endif; ?>

                <div class="p-6 md:p-8 space-y-8">
                    <!-- Sección Datos del Cliente -->
                    <div class="space-y-4">
                        <h4
                            class="text-lg font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">
                            Datos Personales <?= $abrir_modal_renovar ? '(Editar si es necesario)' : '' ?></h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="nombre"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nombre</label>
                                <input type="text" id="nombre" name="nombre" required
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= htmlspecialchars($cliente_a_renovar['nombre'] ?? '') ?>">
                            </div>
                            <div>
                                <label for="apellido"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Apellido</label>
                                <input type="text" id="apellido" name="apellido" required
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= htmlspecialchars($cliente_a_renovar['apellido'] ?? '') ?>">
                            </div>
                            <div>
                                <label for="dni"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">DNI /
                                    Documento</label>
                                <input type="text" id="dni" name="dni" required
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= htmlspecialchars($cliente_a_renovar['dni'] ?? '') ?>">
                            </div>
                            <div>
                                <label for="telefono"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Teléfono</label>
                                <div class="relative">
                                    <span
                                        class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400"><ion-icon
                                            name="call-outline"></ion-icon></span>
                                    <input type="text" id="telefono" name="telefono"
                                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                        value="<?= htmlspecialchars($cliente_a_renovar['telefono'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="direccion"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Dirección
                                    Completa</label>
                                <input type="text" id="direccion" name="direccion"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= htmlspecialchars($cliente_a_renovar['direccion'] ?? '') ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label for="localidad"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Localidad
                                    / Barrio</label>
                                <input type="text" id="localidad" name="localidad"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= htmlspecialchars($cliente_a_renovar['localidad'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Sección Datos del Préstamo -->
                    <div class="space-y-4">
                        <h4
                            class="text-lg font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-2">
                            Datos del Nuevo Crédito</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                            <div>
                                <label for="cantidad_cuotas"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Cantidad
                                    de Cuotas</label>
                                <input type="number" id="cantidad_cuotas" name="cantidad_cuotas"
                                    x-model.number="cantidad_cuotas" required
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    placeholder="Ej: 10">
                            </div>

                            <div>
                                <label for="monto_cuota"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Monto
                                    por Cuota</label>
                                <div class="relative">
                                    <span
                                        class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 font-bold">$</span>
                                    <input type="number" step="0.01" id="monto_cuota" name="monto_cuota"
                                        x-model.number="monto_cuota" required
                                        class="w-full pl-8 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                        placeholder="6000">
                                </div>
                            </div>

                            <div>
                                <label for="monto_total"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Total
                                    (Calculado)</label>
                                <div class="relative">
                                    <span
                                        class="absolute inset-y-0 left-0 flex items-center pl-4 text-emerald-500 font-bold">$</span>
                                    <input type="number" step="0.01" id="monto_total" name="monto_total"
                                        :value="montoTotalCalculado" readonly
                                        class="w-full pl-8 pr-4 py-3 rounded-xl border border-emerald-200 dark:border-emerald-800/50 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-bold cursor-not-allowed">
                                </div>
                            </div>

                            <div>
                                <label for="frecuencia"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Frecuencia</label>
                                <select id="frecuencia" name="frecuencia" x-model="frecuencia"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                                    <option value="semanal">Semanal</option>
                                    <option value="quincenal">Quincenal</option>
                                    <option value="mensual">Mensual</option>
                                </select>
                            </div>
                            <div x-show="frecuencia === 'semanal'" x-transition>
                                <label for="dia_pago_semanal"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Día de
                                    Pago</label>
                                <select id="dia_pago_semanal" name="dia_pago_semanal"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                                    <option value="1">Lunes</option>
                                    <option value="2">Martes</option>
                                    <option value="3">Miércoles</option>
                                    <option value="4">Jueves</option>
                                    <option value="5">Viernes</option>
                                    <option value="6">Sábado</option>
                                </select>
                            </div>
                            <div>
                                <label for="fecha_inicio"
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Fecha
                                    Inicio</label>
                                <input type="date" id="fecha_inicio" name="fecha_inicio" required
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none"
                                    value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="bg-slate-50 dark:bg-slate-800/80 p-6 text-right sticky bottom-0 z-10 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3 backdrop-blur-md">
                    <button type="button" @click="openModal = false"
                        class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-2.5 px-6 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="bg-blue-600 text-white py-2.5 px-6 rounded-full font-semibold hover:bg-blue-700 shadow-sm hover:shadow-md focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition-all">
                        <?= $abrir_modal_renovar ? 'Guardar Renovación' : 'Guardar Datos' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ===== FIN DEL MODAL NUEVO CLIENTE ===== -->


    <!-- INICIO DE LA TABLA DE CLIENTES -->
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] mt-8 overflow-hidden border border-slate-100 dark:border-slate-800">

        <div
            class="p-6 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-800/20">
            <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <ion-icon name="people" class="text-blue-500"></ion-icon>
                Listado de Clientes Activos
            </h2>
            <button id="exportar-pdf"
                class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-2 px-5 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 text-sm flex items-center transition-colors">
                <ion-icon name="document-text" class="text-lg text-emerald-500 mr-2"></ion-icon>
                PDF
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left border-collapse" id="tabla-clientes">
                <thead
                    class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                    <tr>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Cliente</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Saldo Deudor</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Monto Crédito</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Valor Cuota</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Próx. Vencimiento</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700">Último Pago</th>
                        <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="7" class="text-center p-8 text-slate-500 dark:text-slate-400">
                                No se encontraron clientes con los filtros aplicados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr
                                class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">

                                <td class="p-4">
                                    <a href="index.php?vista=detalle_cliente&prestamo_id=<?= $c['prestamo_id'] ?>"
                                        class="text-left font-bold text-slate-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors focus:outline-none block">
                                        <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                    </a>
                                    <span class="block text-xs font-medium text-slate-500 mt-0.5">DNI:
                                        <?= htmlspecialchars($c['dni']) ?></span>
                                </td>

                                <td class="p-4 text-orange-600 dark:text-orange-400 font-bold">
                                    $<?= number_format($c['saldo_deudor'] ?? 0, 2, ',', '.') ?>
                                </td>
                                <td class="p-4 text-slate-700 dark:text-slate-300 font-medium whitespace-nowrap">
                                    $<?= number_format($c['monto_total'], 2, ',', '.') ?>
                                </td>
                                <td class="p-4 text-slate-700 dark:text-slate-300 font-medium whitespace-nowrap">
                                    $<?= number_format($c['monto_cuota'], 2, ',', '.') ?>
                                </td>
                                <td class="p-4">
                                    <?php
                                    if ($c['proximo_vencimiento']) {
                                        echo '<span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md font-medium text-xs bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">';
                                        echo '<ion-icon name="calendar-outline"></ion-icon>';
                                        echo date('d/m/Y', strtotime($c['proximo_vencimiento']));
                                        echo '</span>';
                                    } else {
                                        echo '<span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md font-medium text-xs bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400"><ion-icon name="checkmark-done"></ion-icon> Pagado</span>';
                                    }
                                    ?>
                                </td>
                                <td class="p-4 text-slate-500 dark:text-slate-400 font-medium whitespace-nowrap">
                                    <?php
                                    if ($c['ultimo_pago']) {
                                        echo date('d/m/Y H:i', strtotime($c['ultimo_pago']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td class="p-4 text-right">
                                    <button
                                        @click="clienteSeleccionado = { prestamo_id: <?= $c['prestamo_id'] ?>, nombre: '<?= htmlspecialchars(addslashes($c['apellido'] . ', ' . $c['nombre'])) ?>', monto_cuota: <?= $c['monto_cuota'] ?> }; openPagoModal = true"
                                        class="bg-emerald-500 text-white py-1.5 px-4 rounded-full text-xs font-bold hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors shadow-sm flex items-center justify-center gap-1 ml-auto">
                                        <ion-icon name="cash-outline" class="text-sm"></ion-icon>
                                        Abonar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- ===== FIN DE LA TABLA DE CLIENTES ===== -->


    <!-- MODAL PARA CARGAR PAGO -->
    <div x-show="openPagoModal" x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0 backdrop-blur-none" x-transition:enter-end="opacity-100 backdrop-blur-sm"
        x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 backdrop-blur-sm"
        x-transition:leave-end="opacity-0 backdrop-blur-none"
        class="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4"
        @click.away="openPagoModal = false" style="display: none;">

        <div @click.stop
            class="bg-white dark:bg-slate-900 rounded-3xl shadow-2xl w-full max-w-md ring-1 ring-slate-200 dark:ring-slate-800 overflow-hidden"
            x-show="openPagoModal" x-transition:enter="ease-out duration-300 delay-100"
            x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95">

            <form action="../src/controllers/guardar_pago.php" method="POST" class="flex flex-col h-full">

                <div
                    class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800 p-6 bg-slate-50/50 dark:bg-slate-800/20">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <div
                            class="bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 p-2 rounded-xl">
                            <ion-icon name="wallet" class="text-xl"></ion-icon>
                        </div>
                        Registrar Pago
                    </h3>
                    <button type="button" @click="openPagoModal = false"
                        class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition-colors bg-white dark:bg-slate-800 p-1.5 rounded-full border border-slate-200 dark:border-slate-700 shadow-sm">
                        <ion-icon name="close" class="text-xl block"></ion-icon>
                    </button>
                </div>

                <div class="p-8">
                    <div
                        class="bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/30 rounded-2xl p-4 mb-6 text-center">
                        <p class="text-sm text-blue-600 dark:text-blue-400 font-semibold mb-1 uppercase tracking-wider">
                            Cliente Seleccionado</p>
                        <p class="text-xl font-bold text-slate-900 dark:text-white" x-text="clienteSeleccionado.nombre">
                        </p>
                    </div>

                    <input type="hidden" name="prestamo_id" :value="clienteSeleccionado.prestamo_id">
                    <input type="hidden" name="usuario_id" value="<?= $_SESSION['usuario_id'] ?>">

                    <div>
                        <label for="monto_pago"
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-3 text-center">Monto
                            a Abonar</label>
                        <div class="relative max-w-xs mx-auto">
                            <span
                                class="absolute inset-y-0 left-0 flex items-center pl-6 text-emerald-500 text-2xl font-bold">$</span>
                            <input type="number" step="0.01" id="monto_pago" name="monto_pago" required
                                class="w-full pl-12 pr-6 py-4 rounded-2xl border-2 border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:border-emerald-500 focus:ring-0 shadow-sm transition-all text-center text-3xl font-black placeholder:text-slate-300"
                                :placeholder="'Sug. ' + clienteSeleccionado.monto_cuota">
                        </div>
                        <p class="text-center text-xs text-slate-500 mt-3 font-medium">El valor de cuota es $<span
                                x-text="clienteSeleccionado.monto_cuota"></span></p>
                    </div>
                </div>

                <div
                    class="bg-slate-50 dark:bg-slate-800/80 p-6 text-right mt-auto border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <button type="button" @click="openPagoModal = false"
                        class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm text-slate-700 dark:text-slate-200 py-3 px-6 rounded-full font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="bg-emerald-500 text-white py-3 px-8 rounded-full font-bold tracking-wide hover:bg-emerald-600 shadow-sm hover:shadow-md hover:-translate-y-0.5 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-all">
                        Confirmar Pago
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ===== FIN DEL MODAL DE PAGO ===== -->

</div>


<!-- ===== SCRIPT DE PDF ACTUALIZADO ===== -->
<script>
    document.getElementById('exportar-pdf').addEventListener('click', function () {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        const titulo = "<?php echo addslashes($titulo_reporte); ?>";
        const head = [['N°', 'Apellido y Nombre', 'Celular', 'Cuotas Pagadas', 'Monto Cuota', 'Saldo Deudor', 'Último Pago']];

        // Obtenemos los datos de PHP
        const clientesData = <?php echo json_encode($clientes); ?>;

        // --- NUEVO: Obtenemos el total de PHP ---
        const totalSaldoDia = <?php echo $total_saldo_deudor_dia; ?>;
        // --- FIN NUEVO ---

        const body = [];

        if (clientesData.length === 0) {
            alert("No hay datos para exportar.");
            return;
        }

        clientesData.forEach((cliente, index) => {
            let nro = index + 1;
            let nombre = `${cliente.apellido}, ${cliente.nombre}`;
            let celular = cliente.telefono || 'N/A';
            let cuotasPagadas = `${cliente.cuotas_pagadas}/${cliente.cantidad_cuotas}`;
            let montoCuota = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(cliente.monto_cuota);
            let saldoDeudor = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(cliente.saldo_deudor || 0);
            let ultimoPago = 'N/A';
            if (cliente.ultimo_pago) {
                ultimoPago = new Date(cliente.ultimo_pago).toLocaleDateString('es-AR', {
                    day: '2-digit', month: '2-digit', year: 'numeric'
                });
            }
            body.push([nro, nombre, celular, cuotasPagadas, montoCuota, saldoDeudor, ultimoPago]);
        });

        // --- CAMBIO: Añadido 'foot' y 'showFoot' ---
        doc.autoTable({
            head: head,
            body: body,
            // --- NUEVO ---
            showFoot: 'lastPage', // Muestra el pie de tabla en la última página
            foot: [
                [
                    {
                        content: 'Total a Cobrar (del día):',
                        colSpan: 5, // Abarca las primeras 5 columnas
                        styles: { halign: 'right', fontStyle: 'bold', fontSize: 10 }
                    },
                    {
                        // El total formateado
                        content: new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(totalSaldoDia),
                        styles: { halign: 'left', fontStyle: 'bold', fontSize: 10 } // Se alinea con Saldo Deudor
                    },
                    {
                        content: '', // Celda vacía para la última columna
                        styles: {}
                    }
                ]
            ],
            // --- FIN NUEVO ---
            didDrawPage: function (data) {
                doc.setFontSize(18);
                doc.text(titulo, 14, 22);
                doc.setFontSize(11);
                doc.text("Generado el: " + new Date().toLocaleString('es-AR'), 14, 30);
            },
            startY: 35
        });

        doc.output('dataurlnewwindow');
    });
</script>
<!-- FIN SCRIPT PDF -->

<!-- Estilos -->
<style>
    /* 
    Se remueven los estilos .input-dark inline porque 
    ahora se aplican directo desde las clases Tailwind v4 en el HTML.
*/
</style>