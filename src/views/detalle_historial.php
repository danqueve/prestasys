<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// 1. Obtener ID del Préstamo
if (!isset($_GET['prestamo_id'])) {
    header('Location: index.php?vista=historial');
    exit;
}
$prestamo_id = (int) $_GET['prestamo_id'];

// 2. Obtener toda la información
try {
    // Datos del Cliente y Préstamo
    $stmt_cliente = $pdo->prepare("
        SELECT c.*, p.estado 
        FROM clientes c
        JOIN prestamos p ON c.id = p.cliente_id
        WHERE p.id = ?
    ");
    $stmt_cliente->execute([$prestamo_id]);
    $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    // ESTA ES LA LÍNEA DE SEGURIDAD QUE TE REDIRIGÍA
    // Si el crédito no se encuentra, o si NO está 'pagado', te bota.
    if (!$cliente || $cliente['estado'] != 'pagado') {
        throw new Exception("Crédito no encontrado o no está finalizado.");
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
    // Si la seguridad falla (estado != 'pagado'), caerá aquí
    error_log($e->getMessage());
    $_SESSION['mensaje'] = "Error al cargar el detalle:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=historial'); // <-- Y te envía de vuelta
    exit;
}
?>

<div class="flex flex-col md:flex-row justify-between md:items-center mb-8 gap-4">
    <div class="flex items-center gap-4">
        <a href="index.php?vista=historial"
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-white p-2 rounded-full shadow-sm transition-colors flex items-center justify-center w-10 h-10">
            <ion-icon name="arrow-back-outline" class="text-xl"></ion-icon>
        </a>
        <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">
            Detalle de Crédito Finalizado
        </h1>
    </div>
    <!-- BOTÓN DE RENOVAR -->
    <a href="index.php?vista=clientes&renovar_id=<?= $cliente['id'] ?>"
        class="w-full md:w-auto bg-emerald-500 text-white py-2.5 px-6 rounded-full font-bold shadow-sm hover:bg-emerald-600 hover:shadow-md hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
        <ion-icon name="refresh" class="text-xl"></ion-icon>
        Renovar Crédito
    </a>
</div>

<!-- Sección 1: Datos Personales (Solo Lectura) -->
<div
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 p-6 md:p-8 mb-8 relative overflow-hidden">
    <div class="absolute top-0 left-0 w-1 h-full bg-blue-500 rounded-l-3xl"></div>
    <h2
        class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-6 border-b border-slate-100 dark:border-slate-800 pb-4">
        <ion-icon name="person" class="text-blue-500"></ion-icon>
        Datos Personales
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/50">
            <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Nombre Completo</span>
            <p class="text-slate-900 dark:text-white font-bold text-lg">
                <?= htmlspecialchars($cliente['apellido'] . ', ' . $cliente['nombre']) ?></p>
        </div>
        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/50">
            <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">DNI</span>
            <p class="text-slate-900 dark:text-white font-bold text-lg flex items-center gap-2">
                <ion-icon name="id-card" class="text-slate-400"></ion-icon>
                <?= htmlspecialchars($cliente['dni']) ?>
            </p>
        </div>
        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/50">
            <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Teléfono</span>
            <p class="text-slate-900 dark:text-white font-bold text-lg flex items-center gap-2">
                <ion-icon name="call" class="text-slate-400"></ion-icon>
                <?= htmlspecialchars($cliente['telefono']) ?>
            </p>
        </div>
        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-100 dark:border-slate-700/50">
            <span class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Dirección</span>
            <p class="text-slate-900 dark:text-white font-bold text-lg">
                <?= htmlspecialchars($cliente['direccion'] . ' - ' . $cliente['localidad']) ?></p>
        </div>
    </div>
</div>

<!-- Sección 2 y 3: Cronograma y Pagos -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Cronograma de Cuotas -->
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 overflow-hidden flex flex-col h-[500px]">
        <h2
            class="text-xl font-bold text-slate-900 dark:text-white p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 flex items-center gap-2">
            <ion-icon name="calendar" class="text-blue-500"></ion-icon>
            Cronograma de Cuotas
        </h2>
        <div class="overflow-y-auto flex-1 p-0">
            <table class="w-full text-left border-collapse">
                <thead
                    class="bg-white dark:bg-slate-900 sticky top-0 shadow-sm z-10 border-b border-slate-200 dark:border-slate-700/80">
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400">
                        <th class="p-4">#</th>
                        <th class="p-4">Vencimiento</th>
                        <th class="p-4">Importe</th>
                        <th class="p-4 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php foreach ($cuotas as $c): ?>
                        <tr
                            class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <td class="p-4 font-bold text-slate-900 dark:text-white"><?= $c['numero_cuota'] ?></td>
                            <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                <?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></td>
                            <td class="p-4 font-bold text-slate-700 dark:text-slate-200">
                                $<?= number_format($c['monto_esperado'], 2, ',', '.') ?></td>
                            <td class="p-4 text-center">
                                <span
                                    class="inline-flex px-3 py-1.5 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                                    Pagada
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagos Realizados -->
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 overflow-hidden flex flex-col h-[500px]">
        <h2
            class="text-xl font-bold text-slate-900 dark:text-white p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 flex items-center gap-2">
            <ion-icon name="wallet" class="text-emerald-500"></ion-icon>
            Pagos Realizados
        </h2>
        <div class="overflow-y-auto flex-1 p-0">
            <table class="w-full text-left border-collapse">
                <thead
                    class="bg-white dark:bg-slate-900 sticky top-0 shadow-sm z-10 border-b border-slate-200 dark:border-slate-700/80">
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400">
                        <th class="p-4">Fecha y Hora</th>
                        <th class="p-4 text-right pr-6">Monto Abonado</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    <?php foreach ($pagos as $p): ?>
                        <tr
                            class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                        <ion-icon name="checkmark"></ion-icon>
                                    </div>
                                    <?= date('d/m/Y <b\r> H:i', strtotime($p['fecha_pago'])) ?>
                                </div>
                            </td>
                            <td class="p-4 text-right pr-6 text-emerald-600 dark:text-emerald-400 font-bold text-lg">
                                $<?= number_format($p['monto'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>