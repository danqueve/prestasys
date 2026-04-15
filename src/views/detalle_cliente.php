<?php
/**
 * ARCHIVO: detalle_cliente.php
 * DESCRIPCIÓN: Dashboard de detalle del cliente y gestión de crédito con interfaz mejorada.
 */

// 1. SEGURIDAD
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// 2. VALIDACIÓN DE ID
if (!isset($_GET['prestamo_id'])) {
    $_SESSION['mensaje'] = "No se especificó ningún préstamo.";
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=clientes');
    exit;
}
$prestamo_id = (int)$_GET['prestamo_id'];

// 3. OBTENCIÓN DE DATOS
try {
    // Datos Cliente y Préstamo
    $stmt_cliente = $pdo->prepare("
        SELECT 
            c.id as cliente_id, c.nombre, c.apellido, c.telefono, c.dni, c.direccion, c.localidad,
            p.id as prestamo_id, p.monto_capital, p.monto_total, p.monto_cuota, p.cantidad_cuotas,
            p.frecuencia, p.dia_pago_semanal, p.dia_vencimiento_mensual, p.fecha_inicio, p.estado
        FROM clientes c
        JOIN prestamos p ON c.id = p.cliente_id
        WHERE p.id = ?
    ");
    $stmt_cliente->execute([$prestamo_id]);
    $data = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    if (!$data) throw new Exception("Préstamo no encontrado.");

    // Cuotas
    $stmt_cuotas = $pdo->prepare("SELECT * FROM cuotas WHERE prestamo_id = ? ORDER BY numero_cuota ASC");
    $stmt_cuotas->execute([$prestamo_id]);
    $cuotas = $stmt_cuotas->fetchAll(PDO::FETCH_ASSOC);

    // Pagos
    $stmt_pagos = $pdo->prepare("SELECT * FROM pagos WHERE prestamo_id = ? ORDER BY fecha_pago DESC");
    $stmt_pagos->execute([$prestamo_id]);
    $pagos = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);

    // CÁLCULOS PARA EL DASHBOARD
    $total_pagado = 0;
    foreach($pagos as $p) $total_pagado += $p['monto'];
    
    $saldo_pendiente = 0;
    $cuotas_pagadas = 0;
    foreach($cuotas as $c) {
        $saldo_pendiente += $c['saldo_pendiente'];
        if($c['estado'] == 'pagada') $cuotas_pagadas++;
    }
    
    $progreso = ($data['monto_total'] > 0) ? ($total_pagado / $data['monto_total']) * 100 : 0;
    $progreso = min($progreso, 100); // Tope 100%

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    echo "<script>window.location.href='index.php?vista=clientes';</script>";
    exit;
}
?>

<!-- Contenedor Principal -->
<div class="container mx-auto px-4 py-6 max-w-7xl">

    <!-- Mensajes de Feedback -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="mb-6 p-4 rounded-lg border-l-4 shadow-md flex items-center justify-between
            <?= $_SESSION['mensaje_tipo'] == 'error' ? 'bg-red-900/20 border-red-500 text-red-200' : 'bg-emerald-900/20 border-emerald-500 text-emerald-200' ?>">
            <div class="flex items-center gap-2">
                <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>" class="text-xl"></ion-icon>
                <span><?= $_SESSION['mensaje'] ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-white/50 hover:text-white"><ion-icon name="close"></ion-icon></button>
        </div>
        <?php unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
    <?php endif; ?>

    <!-- Encabezado de Navegación -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
        <div>
            <a href="index.php?vista=clientes" class="inline-flex items-center gap-1 text-slate-400 hover:text-white transition-colors mb-2 text-sm font-medium">
                <ion-icon name="arrow-back-outline"></ion-icon> Volver al listado
            </a>
            <h1 class="text-3xl font-bold text-white flex items-center gap-3">
                <span class="bg-blue-600 w-10 h-10 rounded-lg flex items-center justify-center text-lg shadow-lg">
                    <?= strtoupper(substr($data['nombre'], 0, 1)) ?>
                </span>
                <?= htmlspecialchars($data['nombre'] . ' ' . $data['apellido']) ?>
            </h1>
            <p class="text-slate-400 text-sm mt-1 ml-14 flex items-center gap-2">
                <span class="bg-slate-700 px-2 py-0.5 rounded text-xs font-mono text-slate-300">ID: <?= $data['prestamo_id'] ?></span>
                <span class="w-1.5 h-1.5 rounded-full <?= $data['estado'] == 'activo' ? 'bg-emerald-500' : 'bg-slate-500' ?>"></span>
                Crédito <?= ucfirst($data['estado']) ?>
            </p>
        </div>
        
        <a href="index.php?vista=clientes&renovar_id=<?= $data['cliente_id'] ?>" 
           class="group bg-gradient-to-r from-emerald-600 to-emerald-500 text-white py-2.5 px-5 rounded-xl font-bold hover:shadow-lg hover:shadow-emerald-500/20 transition-all flex items-center gap-2">
            <div class="bg-white/20 p-1 rounded-full group-hover:scale-110 transition-transform">
                <ion-icon name="add" class="text-lg"></ion-icon>
            </div>
            <span>Renovar Crédito</span>
        </a>
    </div>

    <!-- Panel de Métricas (Dashboard) -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <!-- Tarjeta 1: Total Prestado -->
        <div class="bg-slate-800 p-5 rounded-2xl border border-slate-700 shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5"><ion-icon name="cash" class="text-6xl"></ion-icon></div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Monto Total</p>
            <p class="text-2xl font-black text-white">$<?= number_format($data['monto_total'], 2, ',', '.') ?></p>
            <div class="mt-3 text-xs text-slate-500">Capital: $<?= number_format($data['monto_capital'], 0, ',', '.') ?></div>
        </div>

        <!-- Tarjeta 2: Total Pagado -->
        <div class="bg-slate-800 p-5 rounded-2xl border border-slate-700 shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5"><ion-icon name="wallet" class="text-6xl text-emerald-500"></ion-icon></div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Pagado hasta hoy</p>
            <p class="text-2xl font-black text-emerald-400">$<?= number_format($total_pagado, 2, ',', '.') ?></p>
            <div class="mt-3 w-full bg-slate-700 h-1.5 rounded-full overflow-hidden">
                <div class="bg-emerald-500 h-full rounded-full" style="width: <?= $progreso ?>%"></div>
            </div>
            <div class="mt-1 text-xs text-emerald-500 text-right font-bold"><?= number_format($progreso, 1) ?>%</div>
        </div>

        <!-- Tarjeta 3: Saldo Pendiente -->
        <div class="bg-slate-800 p-5 rounded-2xl border border-slate-700 shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5"><ion-icon name="time" class="text-6xl text-amber-500"></ion-icon></div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Saldo Restante</p>
            <p class="text-2xl font-black text-amber-400">$<?= number_format($saldo_pendiente, 2, ',', '.') ?></p>
            <div class="mt-3 text-xs text-slate-500"><?= count($cuotas) - $cuotas_pagadas ?> cuotas pendientes</div>
        </div>

        <!-- Tarjeta 4: Próximo Vencimiento -->
        <?php 
            $prox_venc = 'Finalizado';
            foreach($cuotas as $c) {
                if($c['estado'] != 'pagada') {
                    $prox_venc = date('d/m/Y', strtotime($c['fecha_vencimiento']));
                    break;
                }
            }
        ?>
        <div class="bg-slate-800 p-5 rounded-2xl border border-slate-700 shadow-lg relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5"><ion-icon name="calendar" class="text-6xl text-blue-500"></ion-icon></div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Próximo Vencimiento</p>
            <p class="text-2xl font-black text-white"><?= $prox_venc ?></p>
            <div class="mt-3 text-xs text-blue-400 font-bold">Cuota de $<?= number_format($data['monto_cuota'], 2, ',', '.') ?></div>
        </div>
    </div>

    <!-- Grid Principal de Contenido -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        
        <!-- COLUMNA IZQUIERDA: FORMULARIOS (LG: 4/12) -->
        <div class="lg:col-span-4 space-y-6">
            
            <!-- Formulario Datos Personales -->
            <div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 overflow-hidden">
                <div class="p-4 border-b border-slate-700 bg-slate-700/30 flex justify-between items-center">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <ion-icon name="person" class="text-blue-500"></ion-icon> Datos del Cliente
                    </h2>
                    <a href="../src/controllers/eliminar_cliente.php?cliente_id=<?= $data['cliente_id'] ?>" 
                       onclick="return confirm('¿Eliminar cliente y todo su historial?');"
                       class="text-xs text-red-400 hover:text-red-300 hover:underline flex items-center gap-1">
                       <ion-icon name="trash"></ion-icon> Eliminar
                    </a>
                </div>
                
                <form action="../src/controllers/actualizar_cliente.php" method="POST" class="p-5 space-y-4">
                    <input type="hidden" name="cliente_id" value="<?= $data['cliente_id'] ?>">
                    <input type="hidden" name="prestamo_id" value="<?= $data['prestamo_id'] ?>">

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Nombre</label>
                            <input type="text" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>" class="input-dark-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Apellido</label>
                            <input type="text" name="apellido" value="<?= htmlspecialchars($data['apellido']) ?>" class="input-dark-sm">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">DNI</label>
                        <input type="text" name="dni" value="<?= htmlspecialchars($data['dni']) ?>" class="input-dark-sm">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Teléfono</label>
                        <div class="flex gap-2">
                            <input type="text" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>" class="input-dark-sm">
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $data['telefono']) ?>" target="_blank" class="bg-green-600 text-white px-3 rounded-lg flex items-center justify-center hover:bg-green-700 transition">
                                <ion-icon name="logo-whatsapp"></ion-icon>
                            </a>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Dirección</label>
                        <input type="text" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>" class="input-dark-sm">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Localidad</label>
                        <input type="text" name="localidad" value="<?= htmlspecialchars($data['localidad']) ?>" class="input-dark-sm">
                    </div>

                    <button type="submit" name="actualizar_cliente" class="w-full bg-slate-700 hover:bg-slate-600 text-white py-2 rounded-lg text-sm font-semibold transition-colors mt-2">
                        Guardar Cambios Cliente
                    </button>
                </form>
            </div>

            <!-- Formulario Datos del Crédito -->
            <div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 overflow-hidden">
                <div class="p-4 border-b border-slate-700 bg-slate-700/30">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <ion-icon name="card" class="text-amber-500"></ion-icon> Configuración Crédito
                    </h2>
                </div>

                <form action="../src/controllers/actualizar_credito.php" method="POST" class="p-5 space-y-4"
                      x-data="{ 
                          frecuencia: '<?= $data['frecuencia'] ?>',
                          montoCapital: <?= (float)$data['monto_capital'] ?>,
                          cantidadCuotas: <?= (int)$data['cantidad_cuotas'] ?>,
                          montoCuota: <?= (float)$data['monto_cuota'] ?>
                      }">
                    <input type="hidden" name="prestamo_id" value="<?= $prestamo_id ?>">

                    <div class="bg-yellow-500/10 border border-yellow-500/20 p-3 rounded-lg flex items-start gap-2">
                        <ion-icon name="warning" class="text-yellow-500 text-lg mt-0.5"></ion-icon>
                        <p class="text-xs text-yellow-200">Editar esto regenerará las cuotas y borrará pagos previos.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Capital ($)</label>
                            <input type="number" step="0.01" name="monto_capital" x-model.number="montoCapital" class="input-dark-sm">
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Cuotas</label>
                            <input type="number" name="cantidad_cuotas" x-model.number="cantidadCuotas" class="input-dark-sm">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Valor Cuota ($)</label>
                        <input type="number" step="0.01" name="monto_cuota" x-model.number="montoCuota" class="input-dark-sm font-bold text-green-400">
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Total a Devolver</label>
                        <div class="w-full bg-slate-900 border border-slate-600 rounded-lg px-3 py-2 text-slate-300 font-mono text-sm" x-text="'$ ' + (cantidadCuotas * montoCuota).toFixed(2)"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Frecuencia</label>
                            <select name="frecuencia" x-model="frecuencia" class="input-dark-sm">
                                <option value="diario">Diario</option>
                                <option value="semanal">Semanal</option>
                                <option value="mensual">Mensual</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-bold text-slate-400 uppercase">Inicio</label>
                            <input type="date" name="fecha_inicio" value="<?= $data['fecha_inicio'] ?>" class="input-dark-sm">
                        </div>
                    </div>

                    <div x-show="frecuencia === 'semanal'" class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Día de Pago</label>
                        <select name="dia_pago_semanal" class="input-dark-sm">
                            <?php 
                            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
                            for ($i = 1; $i <= 6; $i++): ?>
                                <option value="<?= $i ?>" <?= $data['dia_pago_semanal'] == $i ? 'selected' : '' ?>><?= $dias[$i-1] ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div x-show="frecuencia === 'mensual'" class="space-y-1">
                        <label class="text-xs font-bold text-slate-400 uppercase">Día del Mes</label>
                        <select name="dia_vencimiento_mensual" class="input-dark-sm">
                            <?php for ($i = 1; $i <= 31; $i++): ?>
                                <option value="<?= $i ?>" <?= $data['dia_vencimiento_mensual'] == $i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <button type="submit" name="actualizar_credito" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg text-sm font-bold transition-colors shadow-lg shadow-blue-500/30">
                        Regenerar Crédito
                    </button>
                </form>
            </div>

        </div>

        <!-- COLUMNA DERECHA: TABLAS (LG: 8/12) -->
        <div class="lg:col-span-8 space-y-6">
            
            <!-- Tabla Cronograma -->
            <div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 overflow-hidden flex flex-col h-[500px]">
                <div class="p-4 border-b border-slate-700 bg-slate-700/30 flex justify-between items-center">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <ion-icon name="calendar" class="text-purple-500"></ion-icon> Cronograma de Cuotas
                    </h2>
                    <span class="text-xs font-bold bg-slate-700 text-slate-300 px-2 py-1 rounded-md">
                        <?= count($cuotas) ?> Cuotas
                    </span>
                </div>
                
                <div class="overflow-y-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-700 sticky top-0 z-10 shadow-sm">
                            <tr>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase w-12 text-center">#</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase">Vencimiento</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase text-right">Importe</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase text-right">Pagado</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700">
                            <?php if (empty($cuotas)): ?>
                                <tr><td colspan="5" class="p-8 text-center text-slate-500 italic">No hay cuotas generadas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($cuotas as $c): 
                                    // Lógica de colores de fila
                                    $rowBg = 'hover:bg-slate-700/40';
                                    $badgeColor = 'bg-slate-600 text-slate-200';
                                    
                                    if ($c['estado'] == 'pagada') {
                                        $rowBg = 'bg-emerald-900/10 hover:bg-emerald-900/20';
                                        $badgeColor = 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                                    } elseif ($c['estado'] == 'atrasada') {
                                        $badgeColor = 'bg-rose-500/20 text-rose-400 border border-rose-500/30';
                                    } elseif ($c['estado'] == 'parcial') {
                                        $badgeColor = 'bg-amber-500/20 text-amber-400 border border-amber-500/30';
                                    }
                                ?>
                                    <tr class="<?= $rowBg ?> transition-colors border-b border-slate-700/50">
                                        <td class="p-3 text-center text-slate-500 font-mono text-sm"><?= $c['numero_cuota'] ?></td>
                                        <td class="p-3 text-white text-sm">
                                            <?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?>
                                            <?php if ($c['estado'] == 'atrasada'): ?>
                                                <span class="ml-2 text-[10px] text-rose-500 font-bold bg-rose-500/10 px-1.5 py-0.5 rounded">VENCIDA</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="p-3 text-right text-slate-300 font-medium text-sm">$<?= number_format($c['monto_esperado'], 2, ',', '.') ?></td>
                                        <td class="p-3 text-right font-bold text-sm <?= $c['monto_pagado'] > 0 ? 'text-emerald-400' : 'text-slate-600' ?>">
                                            $<?= number_format($c['monto_pagado'], 2, ',', '.') ?>
                                        </td>
                                        <td class="p-3 text-center">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider <?= $badgeColor ?>">
                                                <?= $c['estado'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabla Historial de Pagos -->
            <div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 overflow-hidden flex flex-col h-[400px]">
                <div class="p-4 border-b border-slate-700 bg-slate-700/30 flex justify-between items-center">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <ion-icon name="receipt" class="text-emerald-500"></ion-icon> Historial de Pagos Recibidos
                    </h2>
                    <?php if (!empty($pagos)): ?>
                    <button id="exportar-pagos-pdf" class="bg-emerald-600 hover:bg-emerald-700 text-white py-1.5 px-4 rounded-lg text-xs font-bold transition-colors shadow-md flex items-center gap-1.5">
                        <ion-icon name="document-text-outline"></ion-icon> Exportar PDF
                    </button>
                    <?php endif; ?>
                </div>
                
                <div class="overflow-y-auto flex-1">
                    <table class="w-full text-left">
                        <thead class="bg-slate-700 sticky top-0 z-10 shadow-sm">
                            <tr>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase">Fecha y Hora</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase text-right">Monto</th>
                                <th class="p-3 text-xs font-bold text-slate-300 uppercase text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700">
                            <?php if (empty($pagos)): ?>
                                <tr><td colspan="3" class="p-8 text-center text-slate-500 italic">No se han registrado pagos.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pagos as $p): ?>
                                    <tr class="hover:bg-slate-700/40 transition-colors">
                                        <td class="p-3 text-white text-sm flex flex-col">
                                            <span class="font-semibold"><?= date('d/m/Y', strtotime($p['fecha_pago'])) ?></span>
                                            <span class="text-xs text-slate-500"><?= date('H:i', strtotime($p['fecha_pago'])) ?> hs</span>
                                        </td>
                                        <td class="p-3 text-right text-emerald-400 font-bold text-base">
                                            +$<?= number_format($p['monto'], 2, ',', '.') ?>
                                        </td>
                                        <td class="p-3 text-center">
                                            <a href="../src/controllers/eliminar_pago.php?pago_id=<?= $p['id'] ?>&prestamo_id=<?= $prestamo_id ?>" 
                                               onclick="return confirm('¿Eliminar pago de $<?= $p['monto'] ?>? Esto revertirá el saldo de la cuota.');"
                                               class="text-slate-500 hover:text-rose-500 transition-colors p-2 rounded-lg hover:bg-rose-500/10 inline-block" title="Eliminar Pago">
                                                <ion-icon name="trash-outline" class="text-lg"></ion-icon>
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
    </div>

</div>

<style>
    /* Estilos personalizados para inputs más compactos */
    .input-dark-sm {
        background-color: #1e293b; /* slate-800 darken */
        border: 1px solid #475569; /* slate-600 */
        color: white;
        border-radius: 0.5rem;
        padding: 0.4rem 0.6rem;
        font-size: 0.875rem;
        width: 100%;
        transition: all 0.2s;
    }
    .input-dark-sm:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.3);
        background-color: #0f172a;
    }
    
    /* Scrollbars personalizados */
    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }
    ::-webkit-scrollbar-track {
        background: #1e293b;
    }
    ::-webkit-scrollbar-thumb {
        background: #475569;
        border-radius: 3px;
    }
    ::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }
</style>

<!-- SCRIPT EXPORTAR PDF HISTORIAL DE PAGOS -->
<?php if (!empty($pagos)): ?>
<script>
document.getElementById('exportar-pagos-pdf').addEventListener('click', function () {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');

    // --- DATOS DEL CLIENTE (inyectados desde PHP) ---
    const clienteNombre = <?= json_encode($data['nombre'] . ' ' . $data['apellido']) ?>;
    const prestamoId = <?= (int)$data['prestamo_id'] ?>;
    const montoTotal = <?= (float)$data['monto_total'] ?>;
    const totalPagado = <?= (float)$total_pagado ?>;
    const saldoPendiente = <?= (float)$saldo_pendiente ?>;
    const progreso = <?= round($progreso, 1) ?>;

    const pagosData = <?= json_encode(array_map(function($p) {
        return [
            'fecha' => date('d/m/Y', strtotime($p['fecha_pago'])),
            'hora' => date('H:i', strtotime($p['fecha_pago'])),
            'monto' => (float)$p['monto']
        ];
    }, $pagos)) ?>;

    const formatMoney = (n) => '$' + new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2 }).format(n);

    // --- ENCABEZADO ---
    const pageWidth = doc.internal.pageSize.getWidth();

    // Barra superior decorativa
    doc.setFillColor(30, 41, 59); // slate-800
    doc.rect(0, 0, pageWidth, 40, 'F');

    doc.setFontSize(18);
    doc.setTextColor(255, 255, 255);
    doc.text('Historial de Pagos', 14, 18);

    doc.setFontSize(11);
    doc.setTextColor(148, 163, 184); // slate-400
    doc.text(clienteNombre + '  |  Crédito #' + prestamoId, 14, 27);

    doc.setFontSize(8);
    doc.text('Generado: ' + new Date().toLocaleString('es-AR'), 14, 34);

    // --- RESUMEN FINANCIERO ---
    const startY = 48;
    const boxW = (pageWidth - 28 - 12) / 3; // 3 cajas con gap de 6mm

    // Caja 1: Monto Total
    doc.setFillColor(241, 245, 249); // slate-100
    doc.roundedRect(14, startY, boxW, 22, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('MONTO TOTAL', 14 + boxW / 2, startY + 7, { align: 'center' });
    doc.setFontSize(12);
    doc.setTextColor(30, 41, 59);
    doc.text(formatMoney(montoTotal), 14 + boxW / 2, startY + 16, { align: 'center' });

    // Caja 2: Total Pagado
    const box2X = 14 + boxW + 6;
    doc.setFillColor(236, 253, 245); // emerald-50
    doc.roundedRect(box2X, startY, boxW, 22, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('TOTAL PAGADO (' + progreso + '%)', box2X + boxW / 2, startY + 7, { align: 'center' });
    doc.setFontSize(12);
    doc.setTextColor(16, 185, 129); // emerald-500
    doc.text(formatMoney(totalPagado), box2X + boxW / 2, startY + 16, { align: 'center' });

    // Caja 3: Saldo Pendiente
    const box3X = box2X + boxW + 6;
    doc.setFillColor(254, 252, 232); // amber-50
    doc.roundedRect(box3X, startY, boxW, 22, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('SALDO PENDIENTE', box3X + boxW / 2, startY + 7, { align: 'center' });
    doc.setFontSize(12);
    doc.setTextColor(245, 158, 11); // amber-500
    doc.text(formatMoney(saldoPendiente), box3X + boxW / 2, startY + 16, { align: 'center' });

    // --- TABLA DE PAGOS ---
    const head = [['#', 'Fecha', 'Hora', 'Monto']];
    const body = pagosData.map((p, i) => [
        (pagosData.length - i).toString(),
        p.fecha,
        p.hora + ' hs',
        formatMoney(p.monto)
    ]);

    doc.autoTable({
        head: head,
        body: body,
        startY: startY + 30,
        theme: 'striped',
        margin: { left: 14, right: 14, bottom: 20 },
        styles: { fontSize: 9, cellPadding: 3 },
        headStyles: { fillColor: [30, 41, 59], textColor: 255, fontStyle: 'bold' },
        columnStyles: {
            0: { cellWidth: 12, halign: 'center', textColor: [148, 163, 184] },
            1: { cellWidth: 30 },
            2: { cellWidth: 22 },
            3: { halign: 'right', fontStyle: 'bold', textColor: [16, 185, 129] }
        },
        // Fila de totales
        showFoot: 'lastPage',
        foot: [[
            { content: '', styles: { fillColor: [241, 245, 249] } },
            { content: 'TOTAL', colSpan: 2, styles: { halign: 'right', fontStyle: 'bold', fillColor: [241, 245, 249], textColor: [30, 41, 59] } },
            { content: formatMoney(totalPagado), styles: { halign: 'right', fontStyle: 'bold', fillColor: [241, 245, 249], textColor: [16, 185, 129] } }
        ]],
        // Footer de página
        didDrawPage: (data) => {
            const pageCount = doc.internal.getNumberOfPages();
            doc.setFontSize(7);
            doc.setTextColor(148, 163, 184);
            doc.text(
                'Página ' + data.pageNumber + ' de ' + pageCount,
                pageWidth / 2, doc.internal.pageSize.getHeight() - 10,
                { align: 'center' }
            );
        }
    });

    doc.output('dataurlnewwindow');
});
</script>
<?php endif; ?>