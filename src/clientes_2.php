<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- LÓGICA DE RENOVACIÓN (PHP) ---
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
// Convertir a JSON seguro
$json_renovacion = $datos_renovacion ? json_encode($datos_renovacion) : 'null';

// --- FILTROS Y CONSULTA (PHP) ---
$dia_filtro = $_GET['dia_filtro'] ?? null;
$search_nombre = $_GET['search_nombre'] ?? '';

$sql = "
    SELECT 
        c.id as cliente_id, c.nombre, c.apellido, c.telefono, c.dni,
        p.id as prestamo_id, p.monto_capital, p.monto_total, p.monto_cuota, p.dia_pago_semanal, p.cantidad_cuotas,
        (SELECT SUM(cu.saldo_pendiente) FROM cuotas cu WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as saldo_deudor,
        (SELECT MIN(cu.fecha_vencimiento) FROM cuotas cu WHERE cu.prestamo_id = p.id AND cu.estado IN ('pendiente', 'parcial', 'atrasada')) as proximo_vencimiento,
        (SELECT MAX(pa.fecha_pago) FROM pagos pa WHERE pa.prestamo_id = p.id) as ultimo_pago,
        (SELECT SUM(cu.monto_pagado) FROM cuotas cu WHERE cu.prestamo_id = p.id AND cu.estado = 'parcial') as pago_parcial_total,
        (SELECT COUNT(*) FROM cuotas cu_pagadas WHERE cu_pagadas.prestamo_id = p.id AND cu_pagadas.estado = 'pagada') as cuotas_pagadas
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
    $clientes = $stmt->fetchAll();
} catch (Exception $e) {
    $clientes = [];
}

// Calcular total
$total_saldo_deudor_dia = 0;
foreach ($clientes as $c) {
    $total_saldo_deudor_dia += $c['saldo_deudor'] ?? 0;
}

$titulo_reporte = "Reporte de Clientes";
if ($dia_filtro) {
    $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $titulo_reporte = "Reporte Clientes - Día: " . ($dias[$dia_filtro - 1] ?? 'Todos');
}
?>

<!-- INYECTAR DATOS PHP A JS DE FORMA SEGURA -->
<script>
    window.serverRenovacion = <?php echo $json_renovacion; ?>;
</script>

<!-- APLICACIÓN ALPINE (Componente 'clientesApp' definido al final) -->
<div x-data="clientesApp">

    <!-- Título y Botón Nuevo Cliente -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <h1 class="text-3xl font-bold text-white">
            Gestión de Clientes
        </h1>
        <button @click="abrirModalNuevo()" 
                class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <ion-icon name="add-outline" class="align-middle mr-1"></ion-icon>
            Nuevo Cliente
        </button>
    </div>

    <!-- Mensajes de Feedback -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="p-4 mb-4 text-sm rounded-md 
            <?php echo ($_SESSION['mensaje_tipo'] == 'error') ? 'bg-red-900 border-red-700 text-red-100' : 'bg-green-900 border-green-700 text-green-100'; ?>" 
            role="alert">
            <?php 
                echo $_SESSION['mensaje']; 
                unset($_SESSION['mensaje']);
                unset($_SESSION['mensaje_tipo']);
            ?>
        </div>
    <?php endif; ?>

    <!-- Filtros -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-4 mb-6">
        <form method="GET" action="index.php">
            <input type="hidden" name="vista" value="clientes">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Filtrar por Día de Pago</label>
                    <div class="flex flex-wrap gap-2">
                        <?php $dias_semana = ['L', 'M', 'X', 'J', 'V', 'S']; ?>
                        <?php foreach ($dias_semana as $i => $dia): ?>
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
                    <label class="block text-sm font-medium text-slate-300 mb-2">Buscar</label>
                    <input type="text" name="search_nombre" class="w-full input-dark" value="<?php echo htmlspecialchars($search_nombre); ?>" placeholder="Nombre o Apellido...">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full md:w-auto bg-blue-600 text-white py-2 px-4 rounded-md">Filtrar</button>
                    <a href="index.php?vista=clientes" class="w-full md:w-auto bg-slate-600 text-white text-center py-2 px-4 rounded-md">Limpiar</a>
                </div>
            </div>
        </form>
    </div>

    <!-- MODAL NUEVO CLIENTE / RENOVACIÓN -->
    <div x-show="openModal" 
         x-transition.opacity
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4 overflow-y-auto"
         @click.self="cerrarModal()"
         style="display: none;">
        
        <div class="bg-slate-800 rounded-lg shadow-xl w-full max-w-3xl max-h-[95vh] flex flex-col">
            <div class="flex justify-between items-center border-b border-slate-700 p-4 sticky top-0 bg-slate-800 z-10">
                <h3 class="text-xl font-semibold text-white">
                    <span x-text="personalData.id ? 'Renovar Crédito' : 'Registrar Nuevo Cliente'"></span>
                </h3>
                <button @click="cerrarModal()" class="text-slate-400 hover:text-white">
                    <ion-icon name="close-outline" class="text-3xl"></ion-icon>
                </button>
            </div>

            <form action="../src/controllers/guardar_cliente_prestamo.php" method="POST" class="overflow-y-auto">
                <input type="hidden" name="cliente_id" :value="personalData.id">

                <div class="p-6">
                    <!-- Datos Personales -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos Personales</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Nombre</label>
                            <input type="text" name="nombre" x-model="personalData.nombre" required class="w-full input-dark">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Apellido</label>
                            <input type="text" name="apellido" x-model="personalData.apellido" required class="w-full input-dark">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">DNI</label>
                            <input type="text" name="dni" x-model="personalData.dni" required class="w-full input-dark">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Teléfono</label>
                            <input type="text" name="telefono" x-model="personalData.telefono" class="w-full input-dark">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-300 mb-2">Dirección</label>
                            <input type="text" name="direccion" x-model="personalData.direccion" class="w-full input-dark">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-300 mb-2">Localidad</label>
                            <input type="text" name="localidad" x-model="personalData.localidad" class="w-full input-dark">
                        </div>
                    </div>

                    <!-- Datos del Crédito -->
                    <h4 class="text-lg font-semibold text-blue-400 mb-3">Datos del Nuevo Crédito</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Capital Prestado</label>
                            <input type="number" step="0.01" name="monto_capital" x-model="creditData.monto_capital" required class="w-full input-dark" placeholder="Ej: 10000">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Cantidad de Cuotas</label>
                            <input type="number" name="cantidad_cuotas" x-model="creditData.cantidad_cuotas" required class="w-full input-dark" placeholder="Ej: 10">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Monto por Cuota</label>
                            <input type="number" step="0.01" name="monto_cuota" x-model="creditData.monto_cuota" required class="w-full input-dark" placeholder="Ej: 1500">
                        </div>
                        
                        <!-- Calculado (Readonly) -->
                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Total a Devolver</label>
                            <input type="text" :value="formatCurrency(calculatedTotal)" readonly class="w-full input-dark bg-slate-700 cursor-not-allowed text-green-400 font-bold">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Frecuencia</label>
                            <select name="frecuencia" x-model="creditData.frecuencia" class="w-full input-dark">
                                <option value="diario">Diario</option>
                                <option value="semanal">Semanal</option>
                                <option value="mensual">Mensual</option>
                            </select>
                        </div>

                        <!-- Condicionales -->
                        <div x-show="creditData.frecuencia === 'semanal'">
                            <label class="block text-sm font-medium text-slate-300 mb-2">Día de Pago</label>
                            <select name="dia_pago_semanal" x-model="creditData.dia_pago_semanal" class="w-full input-dark">
                                <option value="1">Lunes</option>
                                <option value="2">Martes</option>
                                <option value="3">Miércoles</option>
                                <option value="4">Jueves</option>
                                <option value="5">Viernes</option>
                                <option value="6">Sábado</option>
                            </select>
                        </div>

                        <div x-show="creditData.frecuencia === 'mensual'">
                            <label class="block text-sm font-medium text-slate-300 mb-2">Día Vencimiento</label>
                            <select name="dia_vencimiento_mensual" x-model="creditData.dia_vencimiento_mensual" class="w-full input-dark">
                                <?php for ($i = 1; $i <= 31; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-300 mb-2">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" x-model="creditData.fecha_inicio" required class="w-full input-dark">
                        </div>
                    </div>
                </div>

                <div class="bg-slate-700 p-4 text-right sticky bottom-0 z-10">
                    <button type="button" @click="cerrarModal()" class="bg-slate-600 text-white py-2 px-4 rounded-md mr-2">Cancelar</button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLA DE CLIENTES -->
    <div class="bg-slate-800 rounded-lg shadow-lg mt-6">
        <div class="p-4 border-b border-slate-700 text-right">
            <button id="exportar-pdf" class="bg-green-600 text-white py-2 px-4 rounded-md text-sm">
                <ion-icon name="document-text-outline" class="align-middle mr-1"></ion-icon> Exportar Lista
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1024px]">
                <thead class="bg-slate-700">
                    <tr>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Cliente</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Saldo Deudor</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Capital Prestado</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Valor Cuota</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Próx. Venc.</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Último Pago</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Pago Parcial</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr><td colspan="8" class="text-center p-6 text-slate-400">No se encontraron clientes.</td></tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                                <td class="p-3 text-white">
                                    <a href="index.php?vista=detalle_cliente&prestamo_id=<?= $c['prestamo_id'] ?>" class="font-semibold hover:text-blue-400">
                                        <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                    </a>
                                    <span class="block text-xs text-slate-400">DNI: <?= htmlspecialchars($c['dni']) ?></span>
                                </td>
                                <td class="p-3 text-yellow-400 font-bold">$<?= number_format($c['saldo_deudor'] ?? 0, 2, ',', '.') ?></td>
                                <td class="p-3 text-slate-300">$<?= number_format($c['monto_capital'], 2, ',', '.') ?></td>
                                <td class="p-3 text-slate-300">$<?= number_format($c['monto_cuota'], 2, ',', '.') ?></td>
                                <td class="p-3 text-slate-300"><?= $c['proximo_vencimiento'] ? date('d/m/Y', strtotime($c['proximo_vencimiento'])) : 'Pagado' ?></td>
                                <td class="p-3 text-slate-300"><?= $c['ultimo_pago'] ? date('d/m/Y H:i', strtotime($c['ultimo_pago'])) : 'N/A' ?></td>
                                <td class="p-3 text-cyan-400"><?= ($c['pago_parcial_total'] > 0) ? '$' . number_format($c['pago_parcial_total'], 2, ',', '.') : 'N/A' ?></td>
                                <td class="p-3">
                                    <button @click="abrirModalPago(<?= htmlspecialchars(json_encode($c)) ?>)" class="bg-green-600 text-white py-1 px-3 rounded-md text-sm hover:bg-green-700">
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

    <!-- MODAL PAGO -->
    <div x-show="openPagoModal" 
         x-transition.opacity
         class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center p-4"
         @click.self="openPagoModal = false"
         style="display: none;">
        <div class="bg-slate-800 rounded-lg shadow-xl w-full max-w-md">
            <form action="../src/controllers/guardar_pago.php" method="POST">
                <div class="flex justify-between items-center border-b border-slate-700 p-4">
                    <h3 class="text-xl font-semibold text-white">Registrar Pago</h3>
                    <button type="button" @click="openPagoModal = false" class="text-slate-400 hover:text-white"><ion-icon name="close-outline" class="text-3xl"></ion-icon></button>
                </div>
                <div class="p-6">
                    <p class="text-slate-300 mb-4">Cliente: <strong class="text-white" x-text="clienteSeleccionado.apellido + ', ' + clienteSeleccionado.nombre"></strong></p>
                    <input type="hidden" name="prestamo_id" :value="clienteSeleccionado.prestamo_id">
                    <input type="hidden" name="usuario_id" value="<?= $_SESSION['usuario_id'] ?>">
                    <label class="block text-sm font-medium text-slate-300 mb-2">Monto a Pagar</label>
                    <input type="number" step="0.01" name="monto_pago" required class="w-full input-dark text-2xl" :placeholder="'Cuota: $' + clienteSeleccionado.monto_cuota">
                </div>
                <div class="bg-slate-700 p-4 text-right">
                    <button type="button" @click="openPagoModal = false" class="bg-slate-600 text-white py-2 px-4 rounded-md mr-2">Cancelar</button>
                    <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md">Guardar Pago</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- LÓGICA JAVASCRIPT (Alpine.data) -->
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('clientesApp', () => ({
            openModal: false,
            openPagoModal: false,
            clienteSeleccionado: {},
            
            // Datos personales
            personalData: {
                id: null,
                nombre: '',
                apellido: '',
                dni: '',
                telefono: '',
                direccion: '',
                localidad: ''
            },
            
            // Datos del crédito
            creditData: {
                monto_capital: '',
                cantidad_cuotas: '',
                monto_cuota: '',
                frecuencia: 'diario',
                dia_pago_semanal: '1',
                dia_vencimiento_mensual: '1',
                fecha_inicio: '<?php echo date('Y-m-d'); ?>'
            },

            init() {
                // Si hay datos del servidor (renovación), cargar el formulario
                if (window.serverRenovacion) {
                    this.personalData = { ...window.serverRenovacion };
                    this.openModal = true;
                }
            },

            abrirModalNuevo() {
                this.resetForm();
                this.openModal = true;
            },

            cerrarModal() {
                this.openModal = false;
                this.resetForm();
            },

            abrirModalPago(cliente) {
                this.clienteSeleccionado = cliente;
                this.openPagoModal = true;
            },

            resetForm() {
                this.personalData = {
                    id: null,
                    nombre: '',
                    apellido: '',
                    dni: '',
                    telefono: '',
                    direccion: '',
                    localidad: ''
                };
                this.creditData = {
                    monto_capital: '',
                    cantidad_cuotas: '',
                    monto_cuota: '',
                    frecuencia: 'diario',
                    dia_pago_semanal: '1',
                    dia_vencimiento_mensual: '1',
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

    // PDF Script (Igual que antes)
    document.getElementById('exportar-pdf').addEventListener('click', function () {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        const titulo = "<?php echo addslashes($titulo_reporte); ?>";
        const totalSaldo = <?php echo $total_saldo_deudor_dia; ?>;
        const clientesData = <?php echo json_encode($clientes); ?>;
        
        if (clientesData.length === 0) { alert("No hay datos."); return; }

        const body = clientesData.map((c, i) => [
            i + 1,
            `${c.apellido}, ${c.nombre}`,
            c.telefono || 'N/A',
            `${c.cuotas_pagadas}/${c.cantidad_cuotas}`,
            new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(c.monto_cuota),
            new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(c.saldo_deudor || 0),
            c.ultimo_pago ? new Date(c.ultimo_pago).toLocaleDateString('es-AR') : 'N/A'
        ]);

        doc.autoTable({
            head: [['N°', 'Cliente', 'Celular', 'Cuotas', 'Cuota', 'Saldo', 'Último Pago']],
            body: body,
            foot: [[{ content: 'Total a Cobrar:', colSpan: 5, styles: { halign: 'right', fontStyle: 'bold' } }, { content: new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(totalSaldo), styles: { halign: 'left', fontStyle: 'bold' } }, '']],
            didDrawPage: (d) => { doc.setFontSize(18); doc.text(titulo, 14, 22); },
            startY: 35
        });
        doc.output('dataurlnewwindow');
    });
</script>

<style>
    .input-dark { background-color: #334155; border: 1px solid #475569; color: white; border-radius: 0.375rem; padding: 0.5rem 0.75rem; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
    .input-dark:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px #3b82f6; }
</style>