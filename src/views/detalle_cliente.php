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
    $_SESSION['mensaje'] = "Error al cargar el detalle: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=clientes');
    exit;
}
?>

<!-- Mensajes de feedback (éxito o error) -->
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


<h1 class="text-3xl font-bold text-white mb-6">
    Detalle y Edición de Cliente
</h1>

<!-- Sección 1: Datos Personales (Formulario Edición) -->
<form action="../src/controllers/actualizar_cliente.php" method="POST">
    <input type="hidden" name="cliente_id" value="<?= $data['cliente_id'] ?>">
    <input type="hidden" name="prestamo_id" value="<?= $prestamo_id ?>"> <!-- Para la redirección -->

    <div class="bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between md:items-center mb-4">
            <h2 class="text-xl font-semibold text-blue-400">Datos Personales</h2>
            <!-- Botón de Eliminar Cliente -->
            <a href="../src/controllers/eliminar_cliente.php?cliente_id=<?= $data['cliente_id'] ?>"
               onclick="return confirm('¿ESTÁS SEGURO DE ELIMINAR ESTE CLIENTE?\n\nSe borrará PERMANENTEMENTE todo su historial, incluyendo préstamos, cuotas y pagos.\n\nEsta acción no se puede deshacer.')"
               class="inline-block text-sm bg-red-800 text-red-100 px-3 py-1 rounded-md font-semibold hover:bg-red-700 mt-2 md:mt-0">
                <ion-icon name="trash-outline" class="align-middle"></ion-icon>
                Eliminar Cliente
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="apellido" class="block text-sm font-medium text-slate-300 mb-2">Apellido</label>
                <input type="text" id="apellido" name="apellido" value="<?= htmlspecialchars($data['apellido']) ?>" class="w-full input-dark" required>
            </div>
            <div>
                <label for="nombre" class="block text-sm font-medium text-slate-300 mb-2">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>" class="w-full input-dark" required>
            </div>
            <div>
                <label for="dni" class="block text-sm font-medium text-slate-300 mb-2">DNI</label>
                <input type="text" id="dni" name="dni" value="<?= htmlspecialchars($data['dni']) ?>" class="w-full input-dark" required>
            </div>
            <div>
                <label for="telefono" class="block text-sm font-medium text-slate-300 mb-2">Teléfono</label>
                <input type="text" id="telefono" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>" class="w-full input-dark">
            </div>
            <div class="md:col-span-2">
                <label for="direccion" class="block text-sm font-medium text-slate-300 mb-2">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>" class="w-full input-dark">
            </div>
            <div>
                <label for="localidad" class="block text-sm font-medium text-slate-300 mb-2">Localidad</label>
                <input type="text" id="localidad" name="localidad" value="<?= htmlspecialchars($data['localidad']) ?>" class="w-full input-dark">
            </div>
        </div>
        <div class="text-right mt-6">
            <button type="submit" class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                <ion-icon name="save-outline" class="align-middle"></ion-icon>
                Guardar Datos Personales
            </button>
        </div>
    </div>
</form>


<!-- Sección 2: Datos del Crédito (Formulario de Edición) -->
<div>
    <form action="../src/controllers/actualizar_credito.php" method="POST" x-data="{ frecuencia: '<?= $data['frecuencia'] ?>' }">
        <input type="hidden" name="prestamo_id" value="<?= $prestamo_id ?>">
        
        <div class="bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-semibold text-blue-400 mb-2">Datos del Crédito</h2>
            <p class="text-sm text-yellow-400 mb-4">
                <ion-icon name="warning-outline" class="align-middle"></ion-icon>
                ¡Atención! Cambiar estos datos regenerará el cronograma de cuotas y **borrará los pagos existentes** de este préstamo.
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                
                <div>
                    <label for="frecuencia" class="block text-sm font-medium text-slate-300 mb-2">Frecuencia</label>
                    <select id="frecuencia" name="frecuencia" x-model="frecuencia" class="w-full input-dark">
                        <option value="semanal" <?= $data['frecuencia'] == 'semanal' ? 'selected' : '' ?>>Semanal</option>
                        <option value="quincenal" <?= $data['frecuencia'] == 'quincenal' ? 'selected' : '' ?>>Quincenal</option>
                        <option value="mensual" <?= $data['frecuencia'] == 'mensual' ? 'selected' : '' ?>>Mensual</option>
                    </select>
                </div>
                <div x-show="frecuencia === 'semanal'" x-transition>
                    <label for="dia_pago_semanal" class="block text-sm font-medium text-slate-300 mb-2">Día de Pago</label>
                    <select id="dia_pago_semanal" name="dia_pago_semanal" class="w-full input-dark">
                        <?php for ($i = 1; $i <= 6; $i++): 
                            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                        ?>
                            <option value="<?= $i ?>" <?= $data['dia_pago_semanal'] == $i ? 'selected' : '' ?>><?= $dias[$i-1] ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div x-show="frecuencia !== 'semanal'" class="hidden md:block"></div> 

                <div>
                    <label for="fecha_inicio" class="block text-sm font-medium text-slate-300 mb-2">Fecha de Inicio</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($data['fecha_inicio']) ?>" required class="w-full input-dark">
                </div>
                <div>
                    <label for="cantidad_cuotas" class="block text-sm font-medium text-slate-300 mb-2">Total de Cuotas</label>
                    <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" value="<?= htmlspecialchars($data['cantidad_cuotas']) ?>" required class="w-full input-dark">
                </div>
                <div>
                    <label for="monto_cuota" class="block text-sm font-medium text-slate-300 mb-2">Monto de Cuota</label>
                    <input type="number" step="0.01" id="monto_cuota" name="monto_cuota" value="<?= htmlspecialchars($data['monto_cuota']) ?>" required class="w-full input-dark">
                </div>
            </div>
            
            <div class="text-right mt-6">
                <a href="index.php?vista=clientes" class="bg-slate-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-slate-500 mr-2">
                    Volver
                </a>
                <button type="submit" 
                        onclick="return confirm('¿Regenerar cronograma?\n\nEsta acción borrará todas las cuotas y pagos actuales de este préstamo y creará un nuevo plan de pagos.\n\n¿Estás seguro?')"
                        class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700">
                    <ion-icon name="refresh-outline" class="align-middle"></ion-icon>
                    Regenerar Crédito
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Sección 3 y 4: Cronograma y Pagos -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Cronograma de Cuotas -->
    <div class="bg-slate-800 rounded-lg shadow-lg">
        <h2 class="text-xl font-semibold text-blue-400 p-4 border-b border-slate-700">
            Cronograma de Cuotas
        </h2>
        <div class="overflow-y-auto max-h-[400px]"> <!-- Scrollable -->
            <table class="w-full">
                <thead class="bg-slate-700 sticky top-0">
                    <tr>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">#</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Vencimiento</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Importe</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cuotas)): ?>
                        <tr><td colspan="4" class="p-4 text-center text-slate-400">No hay cuotas generadas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cuotas as $c): ?>
                            <tr class="border-b border-slate-700">
                                <td class="p-3 text-white"><?= $c['numero_cuota'] ?></td>
                                <td class="p-3 text-white"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></td>
                                <td class="p-3 text-white">$<?= number_format($c['monto_esperado'], 2, ',', '.') ?></td>
                                <td class="p-3">
                                    <!-- 
                                      CAMBIO: Mostrar el monto pagado si es 'parcial'
                                    -->
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full
                                        <?php if ($c['estado'] == 'pagada'): ?> bg-green-700 text-green-100
                                        <?php elseif ($c['estado'] == 'parcial'): ?> bg-yellow-700 text-yellow-100
                                        <?php elseif ($c['estado'] == 'atrasada'): ?> bg-red-700 text-red-100
                                        <?php else: ?> bg-slate-600 text-slate-100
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
    <div class="bg-slate-800 rounded-lg shadow-lg">
        <h2 class="text-xl font-semibold text-blue-400 p-4 border-b border-slate-700">
            Pagos Realizados
        </h2>
        <div class="overflow-y-auto max-h-[400px]"> <!-- Scrollable -->
            <table class="w-full">
                <thead class="bg-slate-700 sticky top-0">
                    <tr>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Fecha</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Monto Abonado</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pagos)): ?>
                        <tr><td colspan="3" class="p-4 text-center text-slate-400">No hay pagos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pagos as $p): ?>
                            <tr class="border-b border-slate-700">
                                <td class="p-3 text-white"><?= date('d/m/Y H:i', strtotime($p['fecha_pago'])) ?></td>
                                <td class="p-3 text-green-400 font-semibold">$<?= number_format($p['monto'], 2, ',', '.') ?></td>
                                <td class="p-3">
                                    <a href="../src/controllers/eliminar_pago.php?pago_id=<?= $p['id'] ?>&prestamo_id=<?= $prestamo_id ?>"
                                       class="text-red-500 hover:text-red-400"
                                       onclick="return confirm('¿Estás seguro de que quieres eliminar este pago? Esta acción es irreversible y recalculará los saldos.');">
                                        <ion-icon name="trash-outline" class="text-xl"></ion-icon>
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

<!-- Estilos (necesarios para los inputs) -->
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

