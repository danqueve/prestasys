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
$prestamo_id = (int)$_GET['prestamo_id'];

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
    $_SESSION['mensaje'] = "Error al cargar el detalle: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=historial'); // <-- Y te envía de vuelta
    exit;
}
?>

<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <h1 class="text-3xl font-bold text-white">
        Detalle de Crédito Finalizado
    </h1>
    <!-- BOTÓN DE RENOVAR -->
    <a href="index.php?vista=clientes&renovar_id=<?= $cliente['id'] ?>" class="w-full md:w-auto bg-green-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-green-700">
        <ion-icon name="refresh-outline" class="align-middle mr-1"></ion-icon>
        Renovar Crédito para este Cliente
    </a>
</div>

<!-- Sección 1: Datos Personales (Solo Lectura) -->
<div class="bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
    <h2 class="text-xl font-semibold text-blue-400 mb-4">Datos Personales</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-slate-700 p-3 rounded-md">
            <label class="block text-xs font-medium text-slate-400">Nombre Completo</label>
            <p class="text-white font-semibold"><?= htmlspecialchars($cliente['apellido'] . ', ' . $cliente['nombre']) ?></p>
        </div>
        <div class="bg-slate-700 p-3 rounded-md">
            <label class="block text-xs font-medium text-slate-400">DNI</label>
            <p class="text-white font-semibold"><?= htmlspecialchars($cliente['dni']) ?></p>
        </div>
        <div class="bg-slate-700 p-3 rounded-md">
            <label class="block text-xs font-medium text-slate-400">Teléfono</label>
            <p class="text-white font-semibold"><?= htmlspecialchars($cliente['telefono']) ?></p>
        </div>
        <div class="bg-slate-700 p-3 rounded-md">
            <label class="block text-xs font-medium text-slate-400">Dirección</label>
            <p class="text-white font-semibold"><?= htmlspecialchars($cliente['direccion'] . ' - ' . $cliente['localidad']) ?></p>
        </div>
    </div>
</div>

<!-- Sección 2 y 3: Cronograma y Pagos -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Cronograma de Cuotas -->
    <div class="bg-slate-800 rounded-lg shadow-lg">
        <h2 class="text-xl font-semibold text-blue-400 p-4 border-b border-slate-700">
            Cronograma de Cuotas (Pagado)
        </h2>
        <div class="overflow-y-auto max-h-[400px]">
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
                    <?php foreach ($cuotas as $c): ?>
                        <tr class="border-b border-slate-700">
                            <td class="p-3 text-white"><?= $c['numero_cuota'] ?></td>
                            <td class="p-3 text-white"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></td>
                            <td class="p-3 text-white">$<?= number_format($c['monto_esperado'], 2, ',', '.') ?></td>
                            <td class="p-3">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-700 text-green-100">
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
    <div class="bg-slate-800 rounded-lg shadow-lg">
        <h2 class="text-xl font-semibold text-blue-400 p-4 border-b border-slate-700">
            Pagos Realizados
        </h2>
        <div class="overflow-y-auto max-h-[400px]">
            <table class="w-full">
                <thead class="bg-slate-700 sticky top-0">
                    <tr>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Fecha</th>
                        <th class="p-3 text-sm font-semibold text-left text-slate-300">Monto Abonado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagos as $p): ?>
                        <tr class="border-b border-slate-700">
                            <td class="p-3 text-white"><?= date('d/m/Y H:i', strtotime($p['fecha_pago'])) ?></td>
                            <td class="p-3 text-green-400 font-semibold">$<?= number_format($p['monto'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

