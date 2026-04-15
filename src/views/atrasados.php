<?php
/**
 * ARCHIVO: atrasos.php
 * DESCRIPCIÓN: Listado paginado de cuotas vencidas con reporte consolidado PDF.
 */

// 1. SEGURIDAD
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// 2. CONFIGURACIÓN DE PAGINACIÓN
$por_pagina = 20;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$offset = ($pagina_actual - 1) * $por_pagina;

/**
 * Función para generar URLs de paginación manteniendo filtros (si los hubiera)
 */
function generarUrlPagina($num_pagina) {
    $params = $_GET;
    $params['pagina'] = $num_pagina;
    return "?" . http_build_query($params);
}

// 3. ACTUALIZACIÓN AUTOMÁTICA DE ESTADOS
$cuotas_actualizadas = 0;
try {
    $sql_update = "UPDATE cuotas 
                   SET estado = 'atrasada' 
                   WHERE fecha_vencimiento < CURDATE() 
                   AND estado = 'pendiente'";
    $stmt_upd = $pdo->prepare($sql_update);
    $stmt_upd->execute();
    $cuotas_actualizadas = $stmt_upd->rowCount();
} catch (Exception $e) {
    error_log("Error actualizando cuotas: " . $e->getMessage());
}

// 4. OBTENER TOTAL DE REGISTROS (Para paginación)
try {
    $sql_count = "SELECT COUNT(*) FROM cuotas cu 
                  JOIN prestamos p ON cu.prestamo_id = p.id
                  WHERE cu.estado IN ('atrasada', 'parcial') 
                  AND cu.saldo_pendiente > 0 
                  AND p.estado = 'activo'";
    $total_registros = $pdo->query($sql_count)->fetchColumn();
    $total_paginas = ceil($total_registros / $por_pagina);
} catch (Exception $e) {
    $total_registros = 0;
    $total_paginas = 1;
}

// 5. CONSULTA PRINCIPAL (VISTA WEB - DETALLADA)
$atrasos = [];
$total_mora_global = 0;

try {
    // Listado paginado (Detalle por cuota)
    $sql_main = "SELECT 
                    c.nombre, c.apellido, c.telefono,
                    cu.fecha_vencimiento,
                    cu.saldo_pendiente,
                    cu.numero_cuota,
                    p.cantidad_cuotas,
                    dias_atraso_habiles(cu.fecha_vencimiento, CURDATE()) as dias_atraso
                FROM cuotas cu
                JOIN prestamos p ON cu.prestamo_id = p.id
                JOIN clientes c ON p.cliente_id = c.id
                WHERE cu.estado IN ('atrasada', 'parcial') 
                AND cu.saldo_pendiente > 0
                AND p.estado = 'activo'
                ORDER BY dias_atraso DESC, cu.fecha_vencimiento ASC
                LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql_main);
    $stmt->bindValue(':limit', $por_pagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $atrasos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Suma total global de mora
    $total_mora_global = $pdo->query("
        SELECT SUM(cu.saldo_pendiente) 
        FROM cuotas cu 
        JOIN prestamos p ON cu.prestamo_id = p.id
        WHERE cu.estado IN ('atrasada', 'parcial') 
        AND cu.saldo_pendiente > 0
        AND p.estado = 'activo'
    ")->fetchColumn() ?: 0;

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al cargar atrasos: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
}

// 6. CONSULTA PARA PDF (CONSOLIDADA POR CLIENTE)
// Esta consulta agrupa por cliente para sumar sus deudas
$datos_pdf = [];
try {
    // CORRECCIÓN: Agregamos todos los campos del SELECT al GROUP BY para evitar errores de SQL strict mode
    // y aseguramos que se sumen TODAS las cuotas vencidas de préstamos activos.
    $sql_pdf = "SELECT 
                    c.nombre, c.apellido, c.telefono,
                    SUM(cu.saldo_pendiente) as total_deuda,
                    COUNT(cu.id) as cantidad_cuotas_vencidas,
                    MIN(cu.fecha_vencimiento) as fecha_mas_antigua
                FROM cuotas cu
                JOIN prestamos p ON cu.prestamo_id = p.id
                JOIN clientes c ON p.cliente_id = c.id
                WHERE cu.estado IN ('atrasada', 'parcial') 
                AND cu.saldo_pendiente > 0
                AND p.estado = 'activo'
                GROUP BY c.id, c.nombre, c.apellido, c.telefono
                ORDER BY total_deuda DESC"; 
    
    $datos_pdf = $pdo->query($sql_pdf)->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    // Si falla, el array queda vacío y JS mostrará alerta
}

// Convertimos a JSON para JS
$json_pdf = json_encode($datos_pdf);
?>

<!-- Librerías PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<div class="container mx-auto px-4 py-6">
    
    <!-- Encabezado e Indicadores -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-black text-white tracking-tight">Listado de Atrasos</h1>
            <p class="text-slate-400">Gestión de cartera vencida.</p>
        </div>
        
        <div class="flex gap-4 items-center">
            <!-- Botón Exportar PDF -->
            <button id="btn-exportar-morosos" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg transition-all">
                <ion-icon name="document-text-outline" class="text-xl"></ion-icon>
                Exportar Lista Deudores
            </button>

            <div class="bg-rose-500/10 border border-rose-500/20 p-4 rounded-2xl flex items-center gap-4">
                <div class="bg-rose-500 p-3 rounded-xl text-white shadow-lg shadow-rose-500/20">
                    <ion-icon name="alert-circle" class="text-2xl"></ion-icon>
                </div>
                <div>
                    <p class="text-xs font-bold text-rose-400 uppercase tracking-widest">Total en Mora</p>
                    <p class="text-2xl font-black text-white">$<?= number_format($total_mora_global, 2, ',', '.') ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerta de actualización -->
    <?php if ($cuotas_actualizadas > 0): ?>
        <div class="bg-amber-500/10 border border-amber-500/20 text-amber-400 p-4 rounded-xl mb-6 flex items-center gap-3 animate-pulse">
            <ion-icon name="sync-outline" class="text-xl"></ion-icon>
            <span class="text-sm font-medium">Se han actualizado automáticamente <b><?= $cuotas_actualizadas ?></b> cuota(s) al estado de atraso.</span>
        </div>
    <?php endif; ?>

    <!-- Tabla Principal (Detallada) -->
    <div class="bg-slate-800 border border-slate-700 rounded-3xl shadow-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-700 bg-slate-700/30">
            <h3 class="text-slate-300 text-sm font-bold uppercase tracking-wider">Detalle de Cuotas Vencidas</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-700/50 text-slate-400 text-[10px] uppercase font-black tracking-widest">
                        <th class="p-5">Cliente</th>
                        <th class="p-5">Contacto</th>
                        <th class="p-5 text-center">Cuota</th>
                        <th class="p-5">Vencimiento</th>
                        <th class="p-5 text-center">Días</th>
                        <th class="p-5 text-right">Saldo Pendiente</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-700/50">
                    <?php if (empty($atrasos)): ?>
                        <tr>
                            <td colspan="6" class="p-20 text-center">
                                <div class="flex flex-col items-center opacity-30">
                                    <ion-icon name="checkmark-done-circle" class="text-6xl mb-2"></ion-icon>
                                    <p class="text-xl font-bold italic">¡Cartera al día! No hay atrasos pendientes.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($atrasos as $a): ?>
                            <tr class="hover:bg-slate-700/30 transition-all group">
                                <td class="p-5">
                                    <div class="text-white font-bold text-sm"><?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre']) ?></div>
                                </td>
                                <td class="p-5">
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $a['telefono']) ?>" target="_blank" class="flex items-center gap-2 text-slate-400 hover:text-green-400 transition-colors">
                                        <ion-icon name="logo-whatsapp"></ion-icon>
                                        <span class="text-sm"><?= htmlspecialchars($a['telefono']) ?></span>
                                    </a>
                                </td>
                                <td class="p-5 text-center">
                                    <span class="bg-slate-900 text-slate-400 text-xs px-2 py-1 rounded-md border border-slate-700">
                                        <?= $a['numero_cuota'] ?> / <?= $a['cantidad_cuotas'] ?>
                                    </span>
                                </td>
                                <td class="p-5">
                                    <div class="text-xs text-slate-300"><?= date('d/m/Y', strtotime($a['fecha_vencimiento'])) ?></div>
                                </td>
                                <td class="p-5 text-center">
                                    <span class="inline-block bg-rose-500/20 text-rose-500 text-xs font-black px-3 py-1 rounded-full">
                                        <?= $a['dias_atraso'] ?> DÍAS
                                    </span>
                                </td>
                                <td class="p-5 text-right">
                                    <div class="text-lg font-black text-amber-400">
                                        $<?= number_format($a['saldo_pendiente'], 2, ',', '.') ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
            <div class="bg-slate-900/50 p-4 border-t border-slate-700 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-xs text-slate-500">
                    Página <b><?= $pagina_actual ?></b> de <b><?= $total_paginas ?></b> (Total: <?= $total_registros ?> registros)
                </div>
                
                <div class="flex items-center gap-1">
                    <?php if ($pagina_actual > 1): ?>
                        <a href="<?= generarUrlPagina($pagina_actual - 1) ?>" class="p-2 bg-slate-800 text-white rounded-lg hover:bg-blue-600 transition flex items-center">
                            <ion-icon name="chevron-back-outline"></ion-icon>
                        </a>
                    <?php endif; ?>

                    <?php 
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);
                    
                    for ($i = $inicio; $i <= $fin; $i++): ?>
                        <a href="<?= generarUrlPagina($i) ?>" 
                           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all <?= ($i == $pagina_actual) ? 'bg-blue-600 text-white shadow-lg shadow-blue-500/20' : 'bg-slate-800 text-slate-400 hover:bg-slate-700' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagina_actual < $total_paginas): ?>
                        <a href="<?= generarUrlPagina($pagina_actual + 1) ?>" class="p-2 bg-slate-800 text-white rounded-lg hover:bg-blue-600 transition flex items-center">
                            <ion-icon name="chevron-forward-outline"></ion-icon>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- SCRIPT PDF CONSOLIDADO Y ORDENADO -->
<script>
    document.getElementById('btn-exportar-morosos').addEventListener('click', function() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        
        // Datos agrupados desde PHP (Ya vienen ordenados por deuda DESC)
        const datos = <?= $json_pdf ?>;
        const totalMora = <?= $total_mora_global ?>;
        const fechaHoy = new Date().toLocaleDateString('es-AR');

        if (datos.length === 0) {
            alert('No hay deudores para exportar.');
            return;
        }

        // Título
        doc.setFontSize(22);
        doc.setTextColor(220, 38, 38); // Rojo
        doc.text("Reporte de Morosos (Mayor Deuda)", 14, 20);
        
        doc.setFontSize(10);
        doc.setTextColor(100);
        doc.text("Fecha de emisión: " + fechaHoy, 14, 28);

        // Cuerpo de la tabla
        const body = datos.map(cliente => {
            return [
                cliente.apellido + ', ' + cliente.nombre,
                cliente.telefono || 'N/A',
                cliente.cantidad_cuotas_vencidas,
                new Date(cliente.fecha_mas_antigua).toLocaleDateString('es-AR'), // Vencimiento más antiguo
                '$ ' + new Intl.NumberFormat('es-AR').format(cliente.total_deuda)
            ];
        });

        doc.autoTable({
            head: [['Cliente', 'Teléfono', 'Cuotas Venc.', '1er Vencimiento', 'Deuda Total']],
            body: body,
            startY: 35,
            theme: 'striped',
            headStyles: { fillColor: [185, 28, 28] }, // Rojo oscuro
            columnStyles: {
                4: { halign: 'right', fontStyle: 'bold' },
                2: { halign: 'center' }
            },
            showFoot: 'lastPage',
            foot: [[
                { content: 'DEUDA TOTAL ACUMULADA:', colSpan: 4, styles: { halign: 'right', fontStyle: 'bold' } },
                { content: '$ ' + new Intl.NumberFormat('es-AR').format(totalMora), styles: { halign: 'right', fontStyle: 'bold', fontSize: 12, textColor: [220, 38, 38] } }
            ]]
        });

        // CAMBIO CLAVE: Abrir en nueva pestaña en lugar de descargar
        window.open(doc.output('bloburl'), '_blank');
    });
</script>

<style>
    .overflow-x-auto::-webkit-scrollbar {
        height: 6px;
    }
    .overflow-x-auto::-webkit-scrollbar-track {
        background: #1e293b;
    }
    .overflow-x-auto::-webkit-scrollbar-thumb {
        background: #334155;
        border-radius: 10px;
    }
</style>