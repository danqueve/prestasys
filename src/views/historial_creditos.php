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

<h1 class="text-3xl font-bold text-white mb-6">
    Historial de Créditos Finalizados
</h1>

<!-- INICIO DE LA TABLA -->
<div class="bg-slate-800 rounded-lg shadow-lg">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px]">
            <thead class="bg-slate-700">
                <tr>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cliente</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Monto del Crédito</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cuotas</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Fecha Finalización</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($creditos)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-6 text-slate-400">
                            No hay créditos finalizados en el historial.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($creditos as $c): ?>
                        <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                            <td class="p-3 text-white">
                                <?= htmlspecialchars($c['apellido'] . ', ' . $c['nombre']) ?>
                                <span class="block text-xs text-slate-400">DNI: <?= htmlspecialchars($c['dni']) ?></span>
                            </td>
                            <td class="p-3 text-slate-300">
                                $<?= number_format($c['monto_total'], 2, ',', '.') ?>
                            </td>
                            <td class="p-3 text-slate-300">
                                <?= $c['cantidad_cuotas'] ?>
                            </td>
                            <td class="p-3 text-slate-300">
                                <?= $c['fecha_fin'] ? date('d/m/Y', strtotime($c['fecha_fin'])) : 'N/A' ?>
                            </td>
                            <td class="p-3">
                                <a href="index.php?vista=detalle_historial&prestamo_id=<?= $c['prestamo_id'] ?>"
                                   class="bg-blue-600 text-white py-1 px-3 rounded-md text-sm font-semibold hover:bg-blue-700">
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

