<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- 1. PROCESO DE ACTUALIZACIÓN AUTOMÁTICA ---
// Antes de mostrar, marcamos como "atrasadas" las cuotas pendientes que ya vencieron.
try {
    $sql_update = "UPDATE cuotas 
                   SET estado = 'atrasada' 
                   WHERE fecha_vencimiento < CURDATE() 
                   AND estado = 'pendiente'";
    $pdo->exec($sql_update);
    $cuotas_actualizadas = $pdo->query("SELECT ROW_COUNT()")->fetchColumn();

} catch (Exception $e) {
    // Manejar error si la actualización falla
    error_log($e->getMessage());
    $_SESSION['mensaje'] = "Error al actualizar estados de cuotas:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
    $cuotas_actualizadas = 0;
}

// --- 2. OBTENER DATOS PARA LA TABLA DE ATRASOS ---
try {
    // Seleccionamos cuotas 'atrasadas' o 'parciales' que aún tengan saldo
    $stmt = $pdo->query("
        SELECT 
            c.nombre, c.apellido, c.telefono,
            cu.fecha_vencimiento,
            cu.saldo_pendiente,
            cu.numero_cuota,
            p.cantidad_cuotas,
            DATEDIFF(CURDATE(), cu.fecha_vencimiento) as dias_atraso
        FROM cuotas cu
        JOIN prestamos p ON cu.prestamo_id = p.id
        JOIN clientes c ON p.cliente_id = c.id
        WHERE cu.estado IN ('atrasada', 'parcial') 
        AND cu.saldo_pendiente > 0
        ORDER BY dias_atraso DESC, cu.fecha_vencimiento ASC
    ");
    $atrasos = $stmt->fetchAll();
} catch (Exception $e) {
    error_log($e->getMessage());
    $_SESSION['mensaje'] = "Error al cargar el listado de atrasos:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
    $atrasos = [];
}
?>

<div class="mb-8 relative">
    <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight flex items-center gap-3">
        <ion-icon name="alert-circle" class="text-red-500"></ion-icon>
        Listado de Atrasos
    </h1>
    <p class="text-slate-600 dark:text-slate-400 mt-2 font-medium">
        Este reporte se actualiza automáticamente y muestra todas las cuotas (incluyendo parciales) que han superado su
        fecha de vencimiento.
        <?php if ($cuotas_actualizadas > 0): ?>
            <span class="text-orange-500 dark:text-orange-400 block mt-1"><ion-icon name="information-circle"
                    class="align-text-bottom"></ion-icon> Se marcaron <?= $cuotas_actualizadas ?> cuota(s) como atrasadas en
                esta consulta.</span>
        <?php endif; ?>
    </p>
</div>

<!-- Mensajes de feedback (por si hay errores) -->
<?php
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-8 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400
        <?php else: ?>
            bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400
        <?php endif; ?>
        rounded-xl shadow-sm flex items-center gap-3" role="alert">
        <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>"
            class="text-xl"></ion-icon>
        <?php
        echo $_SESSION['mensaje'];
        unset($_SESSION['mensaje']);
        unset($_SESSION['mensaje_tipo']);
        ?>
    </div>
<?php endif; ?>

<!-- ===== INICIO DE LA TABLA DE ATRASOS ===== -->
<div
    class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] overflow-hidden border border-slate-100 dark:border-slate-800 relative mb-12">
    <div class="absolute top-0 left-0 w-full h-1 bg-red-500"></div>
    <!-- Contenedor responsive para la tabla -->
    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px] text-left border-collapse">
            <thead
                class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold">
                <tr>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Cliente</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Teléfono</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-center">Cuota</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Vencimiento</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700 text-center">Días Atraso</th>
                    <th class="p-4 border-b border-slate-200 dark:border-slate-700">Saldo Pendiente</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                <?php if (empty($atrasos)): ?>
                    <tr>
                        <td colspan="6" class="text-center p-12 text-slate-500 dark:text-slate-400">
                            <div
                                class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 tracking-normal">
                                <ion-icon name="happy" class="text-4xl"></ion-icon>
                            </div>
                            <span class="text-lg font-bold text-slate-900 dark:text-white block mb-1">¡Excelente!</span>
                            No hay clientes atrasados registrados en el sistema.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($atrasos as $a): ?>
                        <tr
                            class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                            <td class="p-4 font-bold text-slate-900 dark:text-white">
                                <?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre']) ?>
                            </td>
                            <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                <!-- Opcional: hacer clic para llamar en móvil -->
                                <a href="tel:<?= htmlspecialchars($a['telefono']) ?>"
                                    class="hover:text-blue-600 dark:hover:text-blue-400 flex items-center gap-1.5 transition-colors">
                                    <ion-icon name="call" class="text-slate-400"></ion-icon>
                                    <?= htmlspecialchars($a['telefono']) ?>
                                </a>
                            </td>
                            <td class="p-4 text-slate-600 dark:text-slate-300 font-bold text-center">
                                <span
                                    class="bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-md text-xs border border-slate-200 dark:border-slate-700"><?= $a['numero_cuota'] ?>/<?= $a['cantidad_cuotas'] ?></span>
                            </td>
                            <td class="p-4 font-medium text-slate-600 dark:text-slate-300">
                                <span><?= date('d/m/Y', strtotime($a['fecha_vencimiento'])) ?></span>
                            </td>
                            <td class="p-4 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400 px-3 py-1 rounded-full font-bold text-xs border border-red-200 dark:border-red-800/50">
                                    <ion-icon name="time"></ion-icon>
                                    <?= $a['dias_atraso'] ?> días
                                </span>
                            </td>
                            <td class="p-4 text-orange-600 dark:text-orange-400 font-bold text-right pr-6">
                                $<?= number_format($a['saldo_pendiente'], 2, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- ===== FIN DE LA TABLA DE ATRASOS ===== -->