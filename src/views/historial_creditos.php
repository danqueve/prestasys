<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- Consultar créditos pagados ---
try {
    // ESTA ES LA LÍNEA CLAVE: "WHERE p.estado = 'pagado'"
    $stmt = $pdo->query("
        SELECT 
            c.id as cliente_id, c.nombre, c.apellido, c.dni,
            p.id as prestamo_id, p.monto_total, p.cantidad_cuotas,
            (SELECT MAX(cu.fecha_vencimiento) FROM cuotas cu WHERE cu.prestamo_id = p.id) as fecha_fin
        FROM prestamos p
        JOIN clientes c ON p.cliente_id = c.id
        WHERE p.estado = 'pagado'
        ORDER BY fecha_fin DESC
    ");
    $creditos = $stmt->fetchAll();
} catch (Exception $e) {
    $creditos = [];
    // Aquí podrías mostrar un error
}
?>

<div class="mb-8 relative">
    <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
        <ion-icon name="checkmark-done-circle" class="text-emerald-500"></ion-icon>
        Historial de Créditos Finalizados
    </h1>
    <p class="text-slate-600 dark:text-slate-400 mt-2 font-medium">
        Listado de todos los préstamos que han sido cancelados en su totalidad.
    </p>
</div>

<!-- INICIO DE LA TABLA -->
<div
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] overflow-hidden border border-slate-100 dark:border-slate-800 relative mb-12">
    <div class="absolute top-0 left-0 w-full h-1 bg-emerald-500"></div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px] text-left border-collapse">
            <thead
                class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                <tr>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Cliente</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Monto del Crédito</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-center">Cuotas</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Fecha Finalización</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                <?php if (empty($creditos)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-12 text-slate-500 dark:text-slate-400">
                            <div
                                class="bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                <ion-icon name="folder-open" class="text-3xl"></ion-icon>
                            </div>
                            <span class="text-lg font-bold text-slate-700 dark:text-slate-300 block mb-1">Sin
                                Registros</span>
                            No hay créditos finalizados en el historial.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($creditos as $c): ?>
                        <tr
                            class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <td class="p-4 font-bold text-slate-900 dark:text-white">
                                <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                <span class="block text-xs text-slate-500 dark:text-slate-400 font-normal mt-0.5"><ion-icon
                                        name="id-card" class="align-text-bottom"></ion-icon> DNI:
                                    <?= htmlspecialchars($c['dni']) ?></span>
                            </td>
                            <td class="p-4 font-bold text-emerald-600 dark:text-emerald-400">
                                $<?= number_format($c['monto_total'], 2, ',', '.') ?>
                            </td>
                            <td class="p-4 font-bold text-slate-600 dark:text-slate-300 text-center">
                                <span
                                    class="bg-slate-100 dark:bg-slate-800 px-2 py-1 rounded-md text-xs"><?= $c['cantidad_cuotas'] ?></span>
                            </td>
                            <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                <?= $c['fecha_fin'] ? date('d/m/Y', strtotime($c['fecha_fin'])) : 'N/A' ?>
                            </td>
                            <td class="p-4 text-right">
                                <a href="index.php?vista=detalle_historial&prestamo_id=<?= $c['prestamo_id'] ?>"
                                    class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 py-2 px-4 rounded-full text-sm font-bold hover:bg-blue-100 dark:hover:bg-blue-500/20 transition-colors border border-blue-200 dark:border-blue-800/50">
                                    <ion-icon name="eye"></ion-icon>
                                    Ver Detalle
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- FIN DE LA TABLA -->