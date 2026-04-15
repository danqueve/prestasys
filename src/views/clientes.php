<?php
/**
 * ARCHIVO: clientes.php
 * DESCRIPCIÓN: Listado de clientes unificado (Lógica moderna + Diseño completo + PDF corregido).
 */

// 1. SEGURIDAD
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- LÓGICA DE RENOVACIÓN (Datos para JS) ---
$datos_renovacion = null;
if (isset($_GET['renovar_id'])) {
    $cliente_id_renovar = (int)$_GET['renovar_id'];
    try {
        $stmt_renovar = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
        $stmt_renovar->execute([$cliente_id_renovar]);
        $datos_renovacion = $stmt_renovar->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Error silencioso
    }
}
// Convertir a JSON para pasarlo a Alpine.js de forma segura
$json_renovacion = $datos_renovacion ? json_encode($datos_renovacion) : 'null';


// --- 1. OBTENER FILTROS ---
$dia_filtro = $_GET['dia_filtro'] ?? null;
$search_nombre = $_GET['search_nombre'] ?? '';

// --- 2. CONSTRUIR CONSULTA DINÁMICA ---
// Se incluyen todas las columnas necesarias para la tabla y el PDF
$sql = "
    SELECT 
        c.id as cliente_id, c.nombre, c.apellido, c.telefono, c.dni,
        p.id as prestamo_id, p.monto_capital, p.monto_total, p.monto_cuota, p.dia_pago_semanal, p.cantidad_cuotas,
        
        (SELECT SUM(cu.saldo_pendiente) 
         FROM cuotas cu 
         WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as saldo_deudor,
         
        (SELECT MIN(cu.fecha_vencimiento) 
         FROM cuotas cu 
         WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as proximo_vencimiento,
         
        (SELECT MAX(pa.fecha_pago) 
         FROM pagos pa 
         WHERE pa.prestamo_id = p.id) as ultimo_pago,
         
        (SELECT SUM(cu.monto_pagado) 
         FROM cuotas cu 
         WHERE cu.prestamo_id = p.id AND cu.estado = 'parcial') as pago_parcial_total,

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

// Ordenar por ID de préstamo de menor a mayor
$sql .= " ORDER BY p.id ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al cargar clientes: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    $clientes = [];
}

// --- CÁLCULOS FINANCIEROS (VISTA ACTUAL) ---
$total_prestado_vista = 0;
$total_cobrado_vista = 0;
$estimado_cobrar_vista = 0;
// Variable para el PDF (Total saldo deudor)
$total_saldo_deudor_dia = 0;

foreach ($clientes as $c) {
    $monto_t = (float)$c['monto_total'];
    $saldo_p = (float)($c['saldo_deudor'] ?? 0);
    
    $total_prestado_vista += $monto_t;
    $estimado_cobrar_vista += $saldo_p;
    $total_cobrado_vista += ($monto_t - $saldo_p);
    
    // Total para el PDF
    $total_saldo_deudor_dia += $saldo_p;
}
$balance_neto_vista = $total_cobrado_vista - $total_prestado_vista;

$titulo_reporte = "Reporte de Clientes";
if ($dia_filtro) {
    $dias_nombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $titulo_reporte = "Reporte Clientes - Día: " . ($dias_nombres[$dia_filtro - 1] ?? 'Todos');
}
if (!empty($search_nombre)) {
    $titulo_reporte = "Reporte Clientes (Búsqueda)";
}
?>

<!-- INYECCIÓN DE DATOS AL JS -->
<script>
    window.serverRenovacion = <?php echo $json_renovacion; ?>;
</script>

<!-- CONTENEDOR PRINCIPAL ALPINE -->
<div x-data="clientesApp">

    <!-- Título y Botón Nuevo Cliente -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <h1 class="text-3xl font-bold text-white">Gestión de Clientes</h1>
        <button @click="abrirModalNuevo()" 
                class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors shadow-lg">
            <ion-icon name="add-outline" class="align-middle mr-1"></ion-icon>
            Nuevo Cliente
        </button>
    </div>


    <!-- Mensajes de feedback -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="p-4 mb-4 text-sm rounded-md <?= ($_SESSION['mensaje_tipo'] == 'error') ? 'bg-red-900 border border-red-700 text-red-100' : 'bg-green-900 border border-green-700 text-green-100' ?>" role="alert">
            <?= $_SESSION['mensaje']; unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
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
                        <?php $dias_letras = ['L', 'M', 'X', 'J', 'V', 'S']; ?>
                        <?php foreach ($dias_letras as $i => $dia): ?>
                            <?php $dia_num = $i + 1; ?>
                            <a href="index.php?vista=clientes&dia_filtro=<?= $dia_num ?>&search_nombre=<?= urlencode($search_nombre) ?>"
                               class="w-8 h-8 flex items-center justify-center rounded-full text-sm font-semibold transition-colors <?= ($dia_filtro == $dia_num) ? 'bg-blue-600 text-white shadow-lg' : 'bg-slate-700 text-slate-300 hover:bg-slate-600'; ?>">
                                <?= $dia ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <label for="search_nombre" class="block text-sm font-medium text-slate-300 mb-2">Buscar Cliente</label>
                    <input type="text" id="search_nombre" name="search_nombre" class="w-full input-dark" 
                           value="<?= htmlspecialchars($search_nombre) ?>" placeholder="Nombre o Apellido">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">Filtrar</button>
                    <a href="index.php?vista=clientes" class="w-full md:w-auto bg-slate-600 text-white text-center py-2 px-4 rounded-md font-semibold hover:bg-slate-500">Limpiar</a>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL PRINCIPAL (NUEVO CLIENTE / RENOVACIÓN) - Lógica de clientes_2.php integrada -->
    <div x-show="openModal" 
         x-transition.opacity 
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 overflow-y-auto" 
         style="display: none;" 
         @click.self="cerrarModal()">
        
        <div class="bg-slate-800 rounded-lg shadow-xl w-full max-w-3xl max-h-[95vh] flex flex-col transform transition-all">
            <div class="flex justify-between items-center border-b border-slate-700 p-4 sticky top-0 bg-slate-800 z-10">
                <h3 class="text-xl font-semibold text-white">
                    <span x-text="personalData.id ? 'Renovar Crédito a Cliente' : 'Registrar Nuevo Cliente'"></span>
                </h3>
                <button @click="cerrarModal()" class="text-slate-400 hover:text-white">
                    <ion-icon name="close-outline" class="text-3xl"></ion-icon>
                </button>
            </div>

            <!-- Formulario con Alpine Models -->
            <form action="../src/controllers/guardar_cliente_prestamo.php" method="POST" class="overflow-y-auto">
                <!-- ID Cliente (si es renovación) -->
                <input type="hidden" name="cliente_id" :value="personalData.id">

                <div class="p-6">
                    <!-- Datos Personales -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos Personales</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Nombre</label>
                            <input type="text" name="nombre" x-model="personalData.nombre" required class="input-dark" placeholder="Ej: Juan">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Apellido</label>
                            <input type="text" name="apellido" x-model="personalData.apellido" required class="input-dark" placeholder="Ej: Pérez">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">DNI</label>
                            <input type="text" name="dni" x-model="personalData.dni" required class="input-dark" placeholder="Ej: 12345678">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Teléfono</label>
                            <input type="text" name="telefono" x-model="personalData.telefono" class="input-dark" placeholder="Ej: 381...">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-300 mb-1">Dirección</label>
                            <input type="text" name="direccion" x-model="personalData.direccion" class="input-dark" placeholder="Domicilio completo">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-300 mb-1">Localidad</label>
                            <input type="text" name="localidad" x-model="personalData.localidad" class="input-dark" placeholder="Ciudad/Barrio">
                        </div>
                    </div>

                    <!-- Datos del Crédito -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos del Nuevo Crédito</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Capital Prestado ($)</label>
                            <input type="number" step="0.01" name="monto_capital" x-model.number="creditData.monto_capital" required class="input-dark" placeholder="Ej: 10000">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Cantidad Cuotas</label>
                            <input type="number" name="cantidad_cuotas" x-model.number="creditData.cantidad_cuotas" required class="input-dark" placeholder="Ej: 10">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Monto por Cuota ($)</label>
                            <input type="number" step="0.01" name="monto_cuota" x-model.number="creditData.monto_cuota" required class="input-dark" placeholder="Ej: 1500">
                        </div>
                        
                        <!-- Calculado Automáticamente -->
                        <div class="bg-slate-700 p-2 rounded border border-slate-600">
                            <label class="block text-xs font-bold text-slate-400 uppercase">Total a Devolver</label>
                            <div class="text-green-400 font-bold text-lg" x-text="formatCurrency(calculatedTotal)"></div>
                            <input type="hidden" name="monto_total" :value="calculatedTotal">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Frecuencia</label>
                            <select name="frecuencia" x-model="creditData.frecuencia" class="input-dark">
                                <option value="diario">Diario</option>
                                <option value="semanal">Semanal</option>
                                <option value="mensual">Mensual</option>
                            </select>
                        </div>

                        <!-- Condicional: Día Semanal -->
                        <div x-show="creditData.frecuencia === 'semanal'" x-transition>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Día de Pago</label>
                            <select name="dia_pago_semanal" x-model="creditData.dia_pago_semanal" class="input-dark">
                                <option value="1">Lunes</option>
                                <option value="2">Martes</option>
                                <option value="3">Miércoles</option>
                                <option value="4">Jueves</option>
                                <option value="5">Viernes</option>
                                <option value="6">Sábado</option>
                            </select>
                        </div>

                        <!-- Condicional: Día Mensual -->
                        <div x-show="creditData.frecuencia === 'mensual'" x-transition>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Día Vencimiento</label>
                            <select name="dia_vencimiento_mensual" x-model="creditData.dia_vencimiento_mensual" class="input-dark">
                                <?php for ($i = 1; $i <= 31; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-1">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" x-model="creditData.fecha_inicio" required class="input-dark">
                        </div>
                    </div>
                </div>

                <div class="bg-slate-700 p-4 text-right sticky bottom-0 z-10">
                    <button type="button" @click="cerrarModal()" class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold mr-2 hover:bg-slate-500">Cancelar</button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">Guardar Operación</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLA DE CLIENTES (Diseño completo con todas las columnas) -->
    <div class="bg-slate-800 rounded-lg shadow-lg mt-6 overflow-hidden">
        <div class="p-4 border-b border-slate-700 text-right">
            <button id="exportar-pdf" class="bg-green-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-green-700 text-sm shadow-md transition-colors">
                <ion-icon name="document-text-outline" class="align-middle mr-1"></ion-icon> Exportar Lista PDF
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1024px]">
                <thead class="bg-slate-700 text-slate-300">
                    <tr>
                        <th class="p-3 text-left">N° Créd.</th>
                        <th class="p-3 text-left">Cliente</th>
                        <th class="p-3 text-left">Saldo Deudor</th>
                        <th class="p-3 text-left">Capital Prestado</th>
                        <th class="p-3 text-left">Valor Cuota</th>
                        <th class="p-3 text-left">Próx. Venc.</th>
                        <th class="p-3 text-left">Último Pago</th>
                        <th class="p-3 text-left">Pago Parcial</th>
                        <th class="p-3 text-left">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-slate-200 divide-y divide-slate-700">
                    <?php if (empty($clientes)): ?>
                        <tr><td colspan="9" class="p-6 text-center text-slate-500">Sin clientes activos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr class="hover:bg-slate-700/50 transition-colors">
                                <td class="p-3 font-mono text-blue-400 font-bold">#<?= $c['prestamo_id'] ?></td>
                                <td class="p-3">
                                    <a href="index.php?vista=detalle_cliente&prestamo_id=<?= $c['prestamo_id'] ?>" 
                                       class="font-semibold text-white hover:text-blue-400 transition-colors block">
                                        <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                    </a>
                                    <div class="text-xs text-slate-500">DNI: <?= htmlspecialchars($c['dni']) ?></div>
                                </td>
                                <td class="p-3 text-yellow-400 font-bold">$<?= number_format($c['saldo_deudor'] ?? 0, 2, ',', '.') ?></td>
                                <!-- CAPITAL PRESTADO (Monto real prestado sin intereses) -->
                                <td class="p-3 text-slate-300">$<?= number_format($c['monto_capital'] ?? 0, 2, ',', '.') ?></td>
                                <td class="p-3 text-slate-300">$<?= number_format($c['monto_cuota'], 2, ',', '.') ?></td>
                                <td class="p-3 text-sm italic"><?= $c['proximo_vencimiento'] ? date('d/m/Y', strtotime($c['proximo_vencimiento'])) : 'Pagado' ?></td>
                                <td class="p-3 text-slate-300"><?= $c['ultimo_pago'] ? date('d/m/Y', strtotime($c['ultimo_pago'])) : 'N/A' ?></td>
                                <td class="p-3 text-cyan-400"><?= ($c['pago_parcial_total'] > 0) ? '$' . number_format($c['pago_parcial_total'], 2, ',', '.') : 'N/A' ?></td>
                                <td class="p-3">
                                    <button @click="abrirModalPago({ 
                                        prestamo_id: <?= $c['prestamo_id'] ?>, 
                                        nombre: '<?= htmlspecialchars(addslashes($c['apellido'] . ', ' . $c['nombre'])) ?>', 
                                        monto_cuota: <?= $c['monto_cuota'] ?> 
                                    })" 
                                    class="bg-green-600 hover:bg-green-700 text-white py-1 px-3 rounded text-sm transition-colors shadow">
                                        <ion-icon name="cash-outline"></ion-icon> Pagar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DE PAGO (Reactivo con Alpine) -->
    <div x-show="openPagoModal" 
         x-transition.opacity
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4" 
         style="display: none;" 
         @click.self="openPagoModal = false">
        
        <div class="bg-slate-800 rounded-lg shadow-xl w-full max-w-md transform transition-all">
            <form action="../src/controllers/guardar_pago.php" method="POST">
                <div class="p-4 border-b border-slate-700 flex justify-between">
                    <h3 class="text-lg font-bold text-white">Registrar Pago</h3>
                    <button type="button" @click="openPagoModal = false" class="text-slate-400 hover:text-white"><ion-icon name="close-outline" class="text-2xl"></ion-icon></button>
                </div>
                <div class="p-6">
                    <div class="mb-4">
                        <span class="text-slate-400 block text-sm">Cliente:</span>
                        <span class="text-white font-bold text-lg" x-text="clienteSeleccionado.nombre"></span>
                    </div>
                    <div class="mb-4">
                        <span class="text-slate-400 block text-sm">Identificador de Crédito:</span>
                        <span class="text-blue-400 font-mono font-bold" x-text="'#' + clienteSeleccionado.prestamo_id"></span>
                    </div>
                    
                    <input type="hidden" name="prestamo_id" :value="clienteSeleccionado.prestamo_id">
                    <input type="hidden" name="usuario_id" value="<?= $_SESSION['usuario_id'] ?>">
                    
                    <div class="mb-4">
                        <label class="block text-slate-300 mb-2">
                            <ion-icon name="calendar-outline" class="align-middle mr-1"></ion-icon> Fecha del abono:
                        </label>
                        <input type="date" name="fecha_pago" required class="input-dark w-full text-center font-semibold" 
                               value="<?= date('Y-m-d') ?>">
                    </div>

                    <label class="block text-slate-300 mb-2">Monto a abonar:</label>
                    <input type="number" step="0.01" name="monto_pago" required class="input-dark w-full text-2xl font-bold text-center" 
                           :placeholder="'Cuota: $' + clienteSeleccionado.monto_cuota"
                           autofocus>
                </div>
                <div class="p-4 bg-slate-700 text-right">
                    <button type="submit" class="bg-blue-600 text-white py-2 px-6 rounded font-bold hover:bg-blue-700 transition-colors">Guardar Pago</button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- LOGICA ALPINE.JS -->
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('clientesApp', () => ({
            openModal: false,
            openPagoModal: false,
            clienteSeleccionado: {},
            
            // Datos personales (Modelo)
            personalData: {
                id: null,
                nombre: '',
                apellido: '',
                dni: '',
                telefono: '',
                direccion: '',
                localidad: ''
            },
            
            // Datos del crédito (Modelo)
            creditData: {
                monto_capital: '',
                cantidad_cuotas: '',
                monto_cuota: '',
                frecuencia: 'semanal',
                dia_pago_semanal: '1',
                dia_vencimiento_mensual: '1',
                fecha_inicio: '<?php echo date('Y-m-d'); ?>'
            },

            init() {
                // Si PHP inyectó datos de renovación, abrimos modal automáticamente
                if (window.serverRenovacion) {
                    this.personalData = { ...window.serverRenovacion };
                    // Resetear datos de crédito para el nuevo préstamo
                    this.creditData.monto_capital = ''; 
                    this.creditData.cantidad_cuotas = '';
                    this.openModal = true;
                }
            },

            abrirModalNuevo() {
                this.resetForm();
                this.openModal = true;
            },

            cerrarModal() {
                this.openModal = false;
                if (!window.serverRenovacion) {
                    this.resetForm();
                }
            },

            abrirModalPago(cliente) {
                this.clienteSeleccionado = cliente;
                this.openPagoModal = true;
            },

            resetForm() {
                this.personalData = {
                    id: null,
                    nombre: '', apellido: '', dni: '', telefono: '', direccion: '', localidad: ''
                };
                this.creditData = {
                    monto_capital: '', cantidad_cuotas: '', monto_cuota: '',
                    frecuencia: 'semanal', dia_pago_semanal: '1', dia_vencimiento_mensual: '1',
                    fecha_inicio: '<?php echo date('Y-m-d'); ?>'
                };
            },

            get calculatedTotal() {
                const c = parseFloat(this.creditData.cantidad_cuotas) || 0;
                const m = parseFloat(this.creditData.monto_cuota) || 0;
                return c * m;
            },
            
            formatCurrency(value) {
                return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(value);
            }
        }))
    })
</script>

<!-- SCRIPT PDF (Configuración Vertical y Márgenes Correctos) -->
<script>
    document.getElementById('exportar-pdf').addEventListener('click', function () {
        const { jsPDF } = window.jspdf;
        // Orientación Vertical (p), mm, A4
        const doc = new jsPDF('p', 'mm', 'a4'); 
        
        const titulo = "<?= addslashes($titulo_reporte) ?>";
        // Header corregido: Solo muestra Capital (sin M. Total)
        const head = [['ID Créd.', 'Nombre y Apellido', 'Celular', 'Pag.', 'Capital', 'Cuota', 'Saldo', 'Vence']];
        const clientesData = <?= json_encode($clientes) ?>;
        const totalSaldoDia = <?= $total_saldo_deudor_dia ?>;
        const body = [];

        if (!clientesData.length) return alert("Sin datos para exportar.");

        clientesData.forEach((c) => {
            let vencimiento = c.proximo_vencimiento ? new Date(c.proximo_vencimiento).toLocaleDateString('es-AR') : 'N/A';
            body.push([
                '#' + c.prestamo_id,
                `${c.apellido}, ${c.nombre}`,
                c.telefono || 'N/A',
                `${c.cuotas_pagadas}/${c.cantidad_cuotas}`,
                '$' + new Intl.NumberFormat('es-AR').format(c.monto_capital),
                '$' + new Intl.NumberFormat('es-AR').format(c.monto_cuota),
                '$' + new Intl.NumberFormat('es-AR').format(c.saldo_deudor),
                vencimiento
            ]);
        });

        doc.autoTable({
            head: head,
            body: body,
            startY: 35,
            theme: 'striped',
            margin: { top: 35, left: 10, right: 10, bottom: 15 },
            styles: { fontSize: 8, cellPadding: 2, overflow: 'linebreak' },
            headStyles: { fillColor: [30, 41, 59], textColor: 255, fontStyle: 'bold' },
            columnStyles: {
                0: { cellWidth: 15 },
                1: { cellWidth: 'auto' },
                2: { cellWidth: 25 },
                3: { cellWidth: 15 },
                4: { cellWidth: 22 }, // Capital
                5: { cellWidth: 22 }, // Cuota
                6: { cellWidth: 22 }, // Saldo
                7: { cellWidth: 22 }  // Vence
            },
            didDrawPage: (data) => {
                doc.setFontSize(16);
                doc.setTextColor(30, 41, 59);
                doc.text(titulo, 12, 22);
                doc.setFontSize(9);
                doc.setTextColor(100, 116, 139);
                doc.text("Generado el: " + new Date().toLocaleString('es-AR'), 12, 28);
                doc.setDrawColor(203, 213, 225);
                doc.line(12, 30, 198, 30);
            },
            showFoot: 'lastPage',
            foot: [[
                { content: 'TOTAL CARTERA:', colSpan: 6, styles: { halign: 'right', fontStyle: 'bold', fillColor: [241, 245, 249] } },
                { content: '$' + new Intl.NumberFormat('es-AR').format(totalSaldoDia), styles: { fontStyle: 'bold', fillColor: [241, 245, 249] } },
                { content: '', styles: { fillColor: [241, 245, 249] } }
            ]]
        });

        doc.output('dataurlnewwindow');
    });
</script>

<style>
    .input-dark {
        background-color: #334155;
        border: 1px solid #475569;
        color: white;
        border-radius: 0.375rem;
        padding: 0.5rem 0.75rem;
        width: 100%;
        transition: all 0.2s;
    }
    .input-dark:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
    }
</style>