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
    $_SESSION['mensaje'] = "Error al actualizar estados de cuotas: " . $e->getMessage();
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
    $_SESSION['mensaje'] = "Error al cargar el listado de atrasos: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    $atrasos = [];
}
?>

<!-- Título -->
<h1 class="text-3xl font-bold text-white mb-4">
    Listado de Atrasos
</h1>
<p class="text-slate-400 mb-6">
    Este reporte se actualiza automáticamente y muestra todas las cuotas (incluyendo parciales) que han superado su fecha de vencimiento.
    <?php if ($cuotas_actualizadas > 0): ?>
        <span class="text-yellow-400 block mt-2">Se marcaron <?= $cuotas_actualizadas ?> cuota(s) como atrasadas en esta consulta.</span>
    <?php endif; ?>
</p>

<!-- Mensajes de feedback (por si hay errores) -->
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

<!-- ===== INICIO DE LA TABLA DE ATRASOS ===== -->
<div class="bg-slate-800 rounded-lg shadow-lg">
    
    <!-- Contenedor responsive para la tabla -->
    <div class="overflow-x-auto">
        <table class="w-full min-w-[768px]"> <!-- min-w para forzar scroll en móvil -->
            <thead class="bg-slate-700">
                <tr>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cliente</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Teléfono</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Cuota</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Vencimiento</th>
                    <th class="p-3 text-sm font-semibold text-center text-slate-300">Días Atraso</th>
                    <th class="p-3 text-sm font-semibold text-left text-slate-300">Saldo Pendiente</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($atrasos)): ?>
                    <tr>
                        <td colspan="6" class="text-center p-6 text-slate-400">
                            <span class="text-2xl block mb-2">🎉</span>
                            ¡Excelente! No hay clientes atrasados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($atrasos as $a): ?>
                        <tr class="border-b border-slate-700 hover:bg-slate-700/50">
                            <td class="p-3 text-white">
                                <?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre']) ?>
                            </td>
                            <td class="p-3 text-slate-300">
                                <!-- Opcional: hacer clic para llamar en móvil -->
                                <a href="tel:<?= htmlspecialchars($a['telefono']) ?>" class="hover:text-blue-400">
                                    <?= htmlspecialchars($a['telefono']) ?>
                                </a>
                            </td>
                            <td class="p-3 text-slate-300 text-center">
                                <?= $a['numero_cuota'] ?>/<?= $a['cantidad_cuotas'] ?>
                            </td>
                            <td class="p-3 text-slate-300">
                                <?= date('d/m/Y', strtotime($a['fecha_vencimiento'])) ?>
                            </td>
                            <td class="p-3 text-red-400 font-bold text-center">
                                <?= $a['dias_atraso'] ?> días
                            </td>
                            <td class="p-3 text-yellow-400 font-bold">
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

