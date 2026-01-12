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
    $renovar_id = (int)$_GET['renovar_id'];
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
        $_SESSION['mensaje'] = "Error al buscar cliente: " . $e->getMessage();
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
    $_SESSION['mensaje'] = "Error al cargar clientes: " . $e.getMessage();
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

<div x-data="{ 
    openModal: <?= $abrir_modal_renovar ? 'true' : 'false' ?>, 
    openPagoModal: false, 
    clienteSeleccionado: {}
}">

    <!-- Título y Botón Nuevo Cliente -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <h1 class="text-3xl font-bold text-white">
            Gestión de Clientes
        </h1>
        <button @click="openModal = true" class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <ion-icon name="add-outline" class="align-middle mr-1"></ion-icon>
            Nuevo Cliente
        </button>
    </div>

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

    <!-- Filtros y Búsqueda -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 mb-6">
        <form method="GET" action="index.php">
            <input type="hidden" name="vista" value="clientes">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Filtrar por Día de Pago</label>
                    <div class="flex flex-wrap gap-2">
                        <?php $dias = ['L', 'M', 'X', 'J', 'V', 'S']; ?>
                        <?php foreach ($dias as $i => $dia): ?>
                            <?php $dia_num = $i + 1; ?>
                            <a href="index.php?vista=clientes&dia_filtro=<?php echo $dia_num; ?>&search_nombre=<?php echo htmlspecialchars($search_nombre); ?>"
                               class="w-8 h-8 flex items-center justify-center rounded-full text-sm font-semibold transition-colors
                                      <?php echo ($dia_filtro == $dia_num) ? 'bg-blue-600 text-white shadow-lg' : 'bg-slate-700 text-slate-300 hover:bg-slate-600'; ?>">
                                <?php echo $dia; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label for="search_nombre" class="block text-sm font-medium text-slate-300 mb-2">Buscar por Nombre o Apellido</label>
                    <input type="text" id="search_nombre" name="search_nombre" class="w-full input-dark" 
                           value="<?php echo htmlspecialchars($search_nombre); ?>" placeholder="Ej: Juan Pérez">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                        Filtrar
                    </button>
                    <a href="index.php?vista=clientes" class="w-full md:w-auto bg-slate-600 text-white text-center py-2 px-4 rounded-md font-semibold hover:bg-slate-500">
                        Limpiar
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL PARA NUEVO CLIENTE/PRÉSTAMO -->
    <div x-show="openModal" 
         x-transition:enter="ease-out duration-300" 
         x-transition:enter-start="opacity-0" 
         x-transition:enter-end="opacity-100" 
         x-transition:leave="ease-in duration-200" 
         x-transition:leave-start="opacity-100" 
         x-transition:leave-end="opacity-0" 
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 overflow-y-auto"
         @click.away="openModal = false"
         style="display: none;">
        
        <div @click.stop class="bg-slate-800 rounded-lg shadow-xl w-full max-w-3xl max-h-[95vh] flex flex-col" 
             x-show="openModal" 
             x-transition:enter="ease-out duration-300" 
             x-transition:enter-start="opacity-0 scale-90" 
             x-transition:enter-end="opacity-100 scale-100" 
             x-transition:leave="ease-in duration-200" 
             x-transition:leave-start="opacity-100 scale-100" 
             x-transition:leave-end="opacity-0 scale-90">
            
            <div class="flex justify-between items-center border-b border-slate-700 p-4 sticky top-0 bg-slate-800 z-10">
                <h3 class="text-xl font-semibold text-white">
                    <?= $abrir_modal_renovar ? 'Renovar Crédito a Cliente Existente' : 'Registrar Nuevo Cliente y Préstamo' ?>
                </h3>
                <button @click="openModal = false" class="text-slate-400 hover:text-white">
                    <ion-icon name="close-outline" class="text-3xl"></ion-icon>
                </button>
            </div>

            <form action="../src/controllers/guardar_cliente_prestamo.php" method="POST" 
                  x-data="{ 
                      frecuencia: 'semanal', 
                      cantidad_cuotas: '', 
                      monto_cuota: '',
                      get montoTotalCalculado() {
                          const cant = parseFloat(this.cantidad_cuotas) || 0;
                          const monto = parseFloat(this.monto_cuota) || 0;
                          const total = (cant * monto);
                          return isNaN(total) ? 0.00 : total;
                      }
                  }" 
                  class="overflow-y-auto">
                
                <?php if ($abrir_modal_renovar && $cliente_a_renovar): ?>
                    <input type="hidden" name="cliente_id" value="<?= $cliente_a_renovar['id'] ?>">
                <?php endif; ?>

                <div class="p-6">
                    <!-- Sección Datos del Cliente -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos Personales <?= $abrir_modal_renovar ? '(Editar si es necesario)' : '' ?></h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label for="nombre" class="block text-sm font-medium text-slate-300 mb-2">Nombre</label>
                            <input type="text" id="nombre" name="nombre" required class="w-full input-dark" 
                                   value="<?= htmlspecialchars($cliente_a_renovar['nombre'] ?? '') ?>">
                        </div>
                        <div>
                            <label for="apellido" class="block text-sm font-medium text-slate-300 mb-2">Apellido</label>
                            <input type="text" id="apellido" name="apellido" required class="w-full input-dark"
                                   value="<?= htmlspecialchars($cliente_a_renovar['apellido'] ?? '') ?>">
                        </div>
                        <div>
                            <label for="dni" class="block text-sm font-medium text-slate-300 mb-2">DNI</label>
                            <input type="text" id="dni" name="dni" required class="w-full input-dark"
                                   value="<?= htmlspecialchars($cliente_a_renovar['dni'] ?? '') ?>">
                        </div>
                        <div>
                            <label for="telefono" class="block text-sm font-medium text-slate-300 mb-2">Teléfono</label>
                            <input type="text" id="telefono" name="telefono" class="w-full input-dark"
                                   value="<?= htmlspecialchars($cliente_a_renovar['telefono'] ?? '') ?>">
                        </div>
                        <div class="md:col-span-2">
                            <label for="direccion" class="block text-sm font-medium text-slate-300 mb-2">Dirección</label>
                            <input type="text" id="direccion" name="direccion" class="w-full input-dark"
                                   value="<?= htmlspecialchars($cliente_a_renovar['direccion'] ?? '') ?>">
                        </div>
                        <div class="md:col-span-2">
                            <label for="localidad" class="block text-sm font-medium text-slate-300 mb-2">Localidad</label>
                            <input type="text" id="localidad" name="localidad" class="w-full input-dark"
                                   value="<?= htmlspecialchars($cliente_a_renovar['localidad'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Sección Datos del Préstamo -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos del Nuevo Crédito</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        
                        <div>
                            <label for="cantidad_cuotas" class="block text-sm font-medium text-slate-300 mb-2">Cantidad de Cuotas</label>
                            <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" x-model.number="cantidad_cuotas" required class="w-full input-dark" placeholder="Ej: 10">
                        </div>
                        
                        <div>
                            <label for="monto_cuota" class="block text-sm font-medium text-slate-300 mb-2">Monto por Cuota</label>
                            <input type="number" step="0.01" id="monto_cuota" name="monto_cuota" x-model.number="monto_cuota" required class="w-full input-dark" placeholder="Ej: 6000">
                        </div>
                        
                        <div>
                            <label for="monto_total" class="block text-sm font-medium text-slate-300 mb-2">Monto Total (Calculado)</label>
                            <input type="number" step="0.01" id="monto_total" name="monto_total" :value="montoTotalCalculado" readonly class="w-full input-dark bg-slate-600 cursor-not-allowed" placeholder="Cálculo automático">
                        </div>

                        <div>
                            <label for="frecuencia" class="block text-sm font-medium text-slate-300 mb-2">Frecuencia de Pago</label>
                            <select id="frecuencia" name="frecuencia" x-model="frecuencia" class="w-full input-dark">
                                <option value="semanal">Semanal</option>
                                <option value="quincenal">Quincenal</option>
                                <option value="mensual">Mensual</option>
                            </select>
                        </div>
                        <div x-show="frecuencia === 'semanal'" x-transition>
                            <label for="dia_pago_semanal" class="block text-sm font-medium text-slate-300 mb-2">Día de Pago (Semanal)</label>
                            <select id="dia_pago_semanal" name="dia_pago_semanal" class="w-full input-dark">
                                <option value="1">Lunes</option>
                                <option value="2">Martes</option>
                                <option value="3">Miércoles</option>
                                <option value="4">Jueves</option>
                                <option value="5">Viernes</option>
                                <option value="6">Sábado</option>
                            </select>
                        </div>
                        <div>
                            <label for="fecha_inicio" class="block text-sm font-medium text-slate-300 mb-2">Fecha Inicio Crédito</label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" required class="w-full input-dark" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                </div>

                <div class="bg-slate-700 p-4 text-right sticky bottom-0 z-10">
                    <button type="button" @click="openModal = false" class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-slate-500 mr-2">
                        Cancelar
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                        <?= $abrir_modal_renovar ? 'Guardar Renovación' : 'Guardar Cliente y Préstamo' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ===== FIN DEL MODAL NUEVO CLIENTE ===== -->


    <!-- INICIO DE LA TABLA DE CLIENTES -->
    <div class="bg-slate-800 rounded-lg shadow-lg mt-6">
        
        <div class="p-4 border-b border-slate-700 text-right">
            <button id="exportar-pdf" class="bg-green-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-green-700 text-sm">
                <ion-icon name="document-text-outline" class="align-middle mr-1"></ion-icon>
                Exportar Lista
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px]" id="tabla-clientes">
                <thead class="bg-slate-700">
                    <tr>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Cliente</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Saldo Deudor</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Monto Crédito</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Valor Cuota</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Próx. Vencimiento</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Último Pago</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="7" class="text-center p-6 text-slate-400">
                                No se encontraron clientes con los filtros aplicados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                                
                                <td class="p-3 text-white">
                                    <a href="index.php?vista=detalle_cliente&prestamo_id=<?= $c['prestamo_id'] ?>" 
                                       class="text-left font-semibold hover:text-blue-400 transition-colors focus:outline-none">
                                        <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                    </a>
                                    <span class="block text-xs text-slate-400">DNI: <?= htmlspecialchars($c['dni']) ?></span>
                                </td>

                                <td class="p-3 text-yellow-400 font-bold">
                                    $<?= number_format($c['saldo_deudor'] ?? 0, 2, ',', '.') ?>
                                </td>
                                <td class="p-3 text-slate-300">
                                    $<?= number_format($c['monto_total'], 2, ',', '.') ?>
                                </td>
                                <td class="p-3 text-slate-300">
                                    $<?= number_format($c['monto_cuota'], 2, ',', '.') ?>
                                </td>
                                <td class="p-3 text-slate-300">
                                    <?php 
                                    if ($c['proximo_vencimiento']) {
                                        echo date('d/m/Y', strtotime($c['proximo_vencimiento']));
                                    } else {
                                        echo 'Pagado';
                                    }
                                    ?>
                                </td>
                                <td class="p-3 text-slate-300">
                                    <?php 
                                    if ($c['ultimo_pago']) {
                                        echo date('d/m/Y H:i', strtotime($c['ultimo_pago']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td class="p-3">
                                    <button 
                                        @click="clienteSeleccionado = { prestamo_id: <?= $c['prestamo_id'] ?>, nombre: '<?= htmlspecialchars(addslashes($c['apellido'] . ', ' . $c['nombre'])) ?>', monto_cuota: <?= $c['monto_cuota'] ?> }; openPagoModal = true"
                                        class="bg-green-600 text-white py-1 px-3 rounded-md text-sm font-semibold hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500">
                                        <ion-icon name="cash-outline" class="align-middle"></ion-icon>
                                        Pagar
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
    <div x-show="openPagoModal" 
         x-transition:enter="ease-out duration-300" 
         x-transition:enter-start="opacity-0" 
         x-transition:enter-end="opacity-100" 
         x-transition:leave="ease-in duration-200" 
         x-transition:leave-start="opacity-100" 
         x-transition:leave-end="opacity-0" 
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4"
         @click.away="openPagoModal = false"
         style="display: none;">
        
        <div @click.stop class="bg-slate-800 rounded-lg shadow-xl w-full max-w-md" 
             x-show="openPagoModal" 
             x-transition:enter="ease-out duration-300" 
             x-transition:enter-start="opacity-0 scale-90" 
             x-transition:enter-end="opacity-100 scale-100" 
             x-transition:leave="ease-in duration-200" 
             x-transition:leave-start="opacity-100 scale-100" 
             x-transition:leave-end="opacity-0 scale-90">
            
            <form action="../src/controllers/guardar_pago.php" method="POST">
                
                <div class="flex justify-between items-center border-b border-slate-700 p-4">
                    <h3 class="text-xl font-semibold text-white">Registrar Pago</h3>
                    <button type="button" @click="openPagoModal = false" class="text-slate-400 hover:text-white">
                        <ion-icon name="close-outline" class="text-3xl"></ion-icon>
                    </button>
                </div>

                <div class="p-6">
                    <p class="text-slate-300 mb-4">
                        Cliente: <strong class="text-white" x-text="clienteSeleccionado.nombre"></strong>
                    </p>
                    
                    <input type="hidden" name="prestamo_id" :value="clienteSeleccionado.prestamo_id">
                    <input type="hidden" name="usuario_id" value="<?= $_SESSION['usuario_id'] ?>">
                    
                    <div>
                        <label for="monto_pago" class="block text-sm font-medium text-slate-300 mb-2">Monto a Pagar</label>
                        <input type="number" step="0.01" id="monto_pago" name="monto_pago" required 
                               class="w-full input-dark text-2xl"
                               :placeholder="'Cuota: $ ' + clienteSeleccionado.monto_cuota">
                    </div>
                </div>

                <div class="bg-slate-700 p-4 text-right">
                    <button type="button" @click="openPagoModal = false" class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-slate-500 mr-2">
                        Cancelar
                    </button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                        Guardar Pago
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
            didDrawPage: function(data) {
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

