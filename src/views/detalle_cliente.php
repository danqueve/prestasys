<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// 1. Obtener ID del Préstamo
if (!isset($_GET['prestamo_id'])) {
    $_SESSION['mensaje'] = "No se especificó ningún préstamo.";
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=clientes');
    exit;
}
$prestamo_id = (int)$_GET['prestamo_id'];

// 2. Obtener toda la información (Cliente, Préstamo, Cuotas, Pagos)
try {
    // Datos del Cliente y Préstamo
    $stmt_cliente = $pdo->prepare("
        SELECT 
            c.id as cliente_id, c.nombre, c.apellido, c.telefono, c.dni, c.direccion, c.localidad,
            p.id as prestamo_id, p.monto_total, p.monto_cuota, p.cantidad_cuotas,
            p.frecuencia, p.dia_pago_semanal, p.fecha_inicio
        FROM clientes c
        JOIN prestamos p ON c.id = p.cliente_id
        WHERE p.id = ?
    ");
    $stmt_cliente->execute([$prestamo_id]);
    $data = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        throw new Exception("Préstamo no encontrado.");
    }

    // Cronograma de Cuotas
    $stmt_cuotas = $pdo->prepare("SELECT * FROM cuotas WHERE prestamo_id = ? ORDER BY numero_cuota ASC");
    $stmt_cuotas->execute([$prestamo_id]);
    $cuotas = $stmt_cuotas->fetchAll(PDO::FETCH_ASSOC);

    // Pagos Realizados
    $stmt_pagos = $pdo->prepare("SELECT * FROM pagos WHERE prestamo_id = ? ORDER BY fecha_pago DESC");
    $stmt_pagos->execute([$prestamo_id]);
    $pagos = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al cargar el detalle:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=clientes');
    exit;
}
?>

<!-- Mensajes de feedback (éxito o error) -->
<?php
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-8 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400
        <?php else: ?>
            bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400
        <?php endif; ?>
        rounded-xl shadow-sm flex items-center gap-3" role="alert">
        <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>" class="text-xl"></ion-icon>
        <?php 
            echo $_SESSION['mensaje']; 
            unset($_SESSION['mensaje']);
            unset($_SESSION['mensaje_tipo']);
        ?>
    </div>
<?php endif; ?>

<div class="flex items-center gap-4 mb-8">
    <a href="index.php?vista=clientes" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-white p-2 rounded-full shadow-sm transition-colors flex items-center justify-center w-10 h-10">
        <ion-icon name="arrow-back-outline" class="text-xl"></ion-icon>
    </a>
    <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">
        Detalle y Edición de Cliente
    </h1>
</div>

<!-- Sección 1: Datos Personales (Formulario Edición) -->
<form action="../src/controllers/actualizar_cliente.php" method="POST">
    <input type="hidden" name="cliente_id" value="<?= $data['cliente_id'] ?>">
    <input type="hidden" name="prestamo_id" value="<?= $prestamo_id ?>"> <!-- Para la redirección -->

    <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 p-6 md:p-8 mb-8 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-1 h-full bg-blue-500 rounded-l-3xl"></div>
        <div class="flex flex-col md:flex-row justify-between md:items-center mb-6 border-b border-slate-100 dark:border-slate-800 pb-4">
            <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <ion-icon name="person" class="text-blue-500"></ion-icon>
                Datos Personales
            </h2>
            <!-- Botón de Eliminar Cliente -->
            <a href="../src/controllers/eliminar_cliente.php?cliente_id=<?= $data['cliente_id'] ?>"
               onclick="return confirm('¿ESTÁS SEGURO DE ELIMINAR ESTE CLIENTE?\n\nSe borrará PERMANENTEMENTE todo su historial, incluyendo préstamos, cuotas y pagos.\n\nEsta acción no se puede deshacer.')"
               class="inline-flex items-center gap-1.5 text-sm bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400 px-4 py-2 rounded-full font-bold hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors mt-2 md:mt-0 shadow-sm border border-red-100 dark:border-red-800/50">
                <ion-icon name="trash" class="text-base"></ion-icon>
                Eliminar Cliente
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="apellido" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Apellido</label>
                <input type="text" id="apellido" name="apellido" value="<?= htmlspecialchars($data['apellido']) ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none" required>
            </div>
            <div>
                <label for="nombre" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none" required>
            </div>
            <div>
                <label for="dni" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">DNI</label>
                <input type="text" id="dni" name="dni" value="<?= htmlspecialchars($data['dni']) ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none" required>
            </div>
            <div>
                <label for="telefono" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Teléfono</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400"><ion-icon name="call-outline"></ion-icon></span>
                    <input type="text" id="telefono" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>" class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                </div>
            </div>
            <div class="md:col-span-2">
                <label for="direccion" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
            </div>
            <div>
                <label for="localidad" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Localidad</label>
                <input type="text" id="localidad" name="localidad" value="<?= htmlspecialchars($data['localidad']) ?>" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
            </div>
        </div>
        <div class="flex justify-end mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
            <button type="submit" class="bg-blue-600 text-white py-3 px-8 rounded-full font-bold tracking-wide hover:bg-blue-700 shadow-sm hover:shadow-md hover:-translate-y-0.5 focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 transition-all flex items-center justify-center gap-2">
                <ion-icon name="save" class="text-xl"></ion-icon>
                Guardar Datos Personales
            </button>
        </div>
    </div>
</form>


<!-- Sección 2: Datos del Crédito (Formulario de Edición) -->
<div>
    <form action="../src/controllers/actualizar_credito.php" method="POST" x-data="{ frecuencia: '<?= $data['frecuencia'] ?>' }">
        <input type="hidden" name="prestamo_id" value="<?= $prestamo_id ?>">
        
        <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 p-6 md:p-8 mb-8 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full bg-orange-400 rounded-l-3xl"></div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white mb-2 flex items-center gap-2 pb-4 border-b border-slate-100 dark:border-slate-800">
                <ion-icon name="cash" class="text-orange-400"></ion-icon>
                Datos del Crédito
            </h2>
            <div class="bg-orange-50 dark:bg-orange-500/10 border border-orange-200 dark:border-orange-500/20 text-orange-700 dark:text-orange-400 p-4 rounded-xl flex items-start gap-3 mt-6 mb-6">
                <ion-icon name="warning" class="text-xl mt-0.5 flex-shrink-0"></ion-icon>
                <p class="text-sm font-medium">
                    ¡Atención! Cambiar estos datos regenerará el cronograma de cuotas y <strong>borrará los pagos existentes</strong> de este préstamo.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                
                <div>
                    <label for="frecuencia" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Frecuencia</label>
                    <select id="frecuencia" name="frecuencia" x-model="frecuencia" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none appearance-none">
                        <option value="semanal" <?= $data['frecuencia'] == 'semanal' ? 'selected' : '' ?>>Semanal</option>
                        <option value="quincenal" <?= $data['frecuencia'] == 'quincenal' ? 'selected' : '' ?>>Quincenal</option>
                        <option value="mensual" <?= $data['frecuencia'] == 'mensual' ? 'selected' : '' ?>>Mensual</option>
                    </select>
                </div>
                <div x-show="frecuencia === 'semanal'" x-transition>
                    <label for="dia_pago_semanal" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Día de Pago</label>
                    <select id="dia_pago_semanal" name="dia_pago_semanal" class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                        <?php for ($i = 1; $i <= 6; $i++): 
                            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                        ?>
                            <option value="<?= $i ?>" <?= $data['dia_pago_semanal'] == $i ? 'selected' : '' ?>><?= $dias[$i-1] ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div x-show="frecuencia !== 'semanal'" class="hidden md:block"></div> 

                <div>
                    <label for="fecha_inicio" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Fecha de Inicio</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($data['fecha_inicio']) ?>" required class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                </div>
                <div>
                    <label for="cantidad_cuotas" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Total de Cuotas</label>
                    <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" value="<?= htmlspecialchars($data['cantidad_cuotas']) ?>" required class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                </div>
                <div>
                    <label for="monto_cuota" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Monto de Cuota</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 font-bold">$</span>
                        <input type="number" step="0.01" id="monto_cuota" name="monto_cuota" value="<?= htmlspecialchars($data['monto_cuota']) ?>" required class="w-full pl-8 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-sm transition-all outline-none">
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                <button type="submit" 
                        onclick="return confirm('¿Regenerar cronograma?\n\nEsta acción borrará todas las cuotas y pagos actuales de este préstamo y creará un nuevo plan de pagos.\n\n¿Estás seguro?')"
                        class="bg-orange-500 text-white py-3 px-8 rounded-full font-bold tracking-wide hover:bg-orange-600 shadow-sm hover:shadow-md hover:-translate-y-0.5 focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-all flex items-center gap-2">
                    <ion-icon name="refresh" class="text-xl"></ion-icon>
                    Regenerar Crédito
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Sección 3 y 4: Cronograma y Pagos -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Cronograma de Cuotas -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 overflow-hidden flex flex-col h-[500px]">
        <h2 class="text-xl font-bold text-slate-900 dark:text-white p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 flex items-center gap-2">
            <ion-icon name="calendar" class="text-blue-500"></ion-icon>
            Cronograma de Cuotas
        </h2>
        <div class="overflow-y-auto flex-1 p-0"> 
            <table class="w-full text-left border-collapse">
                <thead class="bg-white dark:bg-slate-900 sticky top-0 shadow-sm z-10 border-b border-slate-200 dark:border-slate-700/80">
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400">
                        <th class="p-4">#</th>
                        <th class="p-4">Vencimiento</th>
                        <th class="p-4">Importe</th>
                        <th class="p-4 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php if (empty($cuotas)): ?>
                        <tr><td colspan="4" class="p-8 text-center text-slate-500 dark:text-slate-400">No hay cuotas generadas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cuotas as $c): ?>
                            <tr class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                <td class="p-4 font-bold text-slate-900 dark:text-white"><?= $c['numero_cuota'] ?></td>
                                <td class="p-4 font-medium text-slate-600 dark:text-slate-300"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></td>
                                <td class="p-4 font-bold text-slate-700 dark:text-slate-200">$<?= number_format($c['monto_esperado'], 2, ',', '.') ?></td>
                                <td class="p-4 text-center">
                                    <span class="inline-flex px-3 py-1.5 text-xs font-bold rounded-full
                                        <?php if ($c['estado'] == 'pagada'): ?> bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50
                                        <?php elseif ($c['estado'] == 'parcial'): ?> bg-orange-50 text-orange-700 dark:bg-orange-500/10 dark:text-orange-400 border border-orange-200 dark:border-orange-800/50
                                        <?php elseif ($c['estado'] == 'atrasada'): ?> bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400 border border-red-200 dark:border-red-800/50
                                        <?php else: ?> bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700
                                        <?php endif; ?>">
                                        
                                        <?php 
                                            if ($c['estado'] == 'parcial') {
                                                echo 'Parcial ($' . number_format($c['monto_pagado'], 2, ',', '.') . ')';
                                            } else {
                                                echo ucfirst($c['estado']);
                                            }
                                        ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagos Realizados -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 overflow-hidden flex flex-col h-[500px]">
        <h2 class="text-xl font-bold text-slate-900 dark:text-white p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 flex items-center gap-2">
            <ion-icon name="wallet" class="text-emerald-500"></ion-icon>
            Pagos Realizados
        </h2>
        <div class="overflow-y-auto flex-1 p-0"> 
            <table class="w-full text-left border-collapse">
                <thead class="bg-white dark:bg-slate-900 sticky top-0 shadow-sm z-10 border-b border-slate-200 dark:border-slate-700/80">
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400">
                        <th class="p-4">Fecha y Hora</th>
                        <th class="p-4">Monto Abonado</th>
                        <th class="p-4 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php if (empty($pagos)): ?>
                        <tr><td colspan="3" class="p-8 text-center text-slate-500 dark:text-slate-400">No hay pagos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pagos as $p): ?>
                            <tr class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                            <ion-icon name="checkmark"></ion-icon>
                                        </div>
                                        <?= date('d/m/Y <b\r> H:i', strtotime($p['fecha_pago'])) ?>
                                    </div>
                                </td>
                                <td class="p-4 text-emerald-600 dark:text-emerald-400 font-bold text-lg">$<?= number_format($p['monto'], 2, ',', '.') ?></td>
                                <td class="p-4 text-right">
                                    <a href="../src/controllers/eliminar_pago.php?pago_id=<?= $p['id'] ?>&prestamo_id=<?= $prestamo_id ?>"
                                       class="inline-flex w-10 h-10 items-center justify-center rounded-full bg-red-50 text-red-500 hover:bg-red-500 hover:text-white dark:bg-red-500/10 dark:hover:bg-red-600 dark:text-red-400 dark:hover:text-white transition-all shadow-sm focus:outline-none"
                                       onclick="return confirm('¿Estás seguro de que quieres eliminar este pago? Esta acción es irreversible y recalculará los saldos.');"
                                       title="Eliminar pago">
                                        <ion-icon name="trash" class="text-lg"></ion-icon>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


