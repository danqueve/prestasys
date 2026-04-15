<?php
require_once __DIR__ . '/../funciones.php';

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

    // Pagos Realizados (ASC para cálculo de cobertura)
    $stmt_pagos = $pdo->prepare("SELECT * FROM pagos WHERE prestamo_id = ? ORDER BY fecha_pago ASC");
    $stmt_pagos->execute([$prestamo_id]);
    $pagos_asc = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);
    // Copia DESC para la tabla visual
    $pagos = array_reverse($pagos_asc);

    // --- LÓGICA DE COMPARATIVA: cuándo se cubrió cada cuota ---
    $comparativa = [];
    $acumulado_pagado = 0;
    $acumulado_esperado = 0;
    $idx_pago = 0;
    $total_pagos = count($pagos_asc);

    foreach ($cuotas as $cuota) {
        $acumulado_esperado += (float)$cuota['monto_esperado'];
        $fecha_cobertura = null;

        // Avanzar pagos hasta cubrir el acumulado esperado
        while ($idx_pago < $total_pagos && $acumulado_pagado < $acumulado_esperado) {
            $acumulado_pagado += (float)$pagos_asc[$idx_pago]['monto'];
            $fecha_cobertura = $pagos_asc[$idx_pago]['fecha_pago'];
            $idx_pago++;
        }

        // Si ya estaba cubierto con pagos anteriores
        if ($acumulado_pagado >= $acumulado_esperado && $fecha_cobertura === null && $idx_pago > 0) {
            $fecha_cobertura = $pagos_asc[$idx_pago - 1]['fecha_pago'];
        }

        $dias_diff = null;
        if ($fecha_cobertura) {
            // Días hábiles (Lun-Sáb): negativo = pagó antes, positivo = pagó después
            $dias_diff = dias_habiles_entre($cuota['fecha_vencimiento'], $fecha_cobertura);
        }

        $comparativa[] = [
            'numero_cuota' => $cuota['numero_cuota'],
            'fecha_vencimiento' => $cuota['fecha_vencimiento'],
            'fecha_pago_real' => $fecha_cobertura,
            'monto' => (float)$cuota['monto_esperado'],
            'dias_diferencia' => $dias_diff
        ];
    }

    // --- CÁLCULO DE CALIFICACIÓN ---
    $total_cuotas = count($comparativa);
    $cuotas_a_tiempo = 0;   // <= 0 días de atraso
    $cuotas_leve = 0;       // 1-3 días
    $cuotas_moderado = 0;   // 4-7 días
    $cuotas_grave = 0;      // > 7 días
    $suma_dias_atraso = 0;
    $max_atraso = 0;

    foreach ($comparativa as $comp) {
        $d = $comp['dias_diferencia'];
        if ($d === null) continue;

        if ($d <= 0) {
            $cuotas_a_tiempo++;
        } elseif ($d <= 3) {
            $cuotas_leve++;
        } elseif ($d <= 7) {
            $cuotas_moderado++;
        } else {
            $cuotas_grave++;
        }

        if ($d > 0) {
            $suma_dias_atraso += $d;
            $max_atraso = max($max_atraso, $d);
        }
    }

    $pct_a_tiempo = ($total_cuotas > 0) ? ($cuotas_a_tiempo / $total_cuotas) * 100 : 0;
    $promedio_atraso = ($total_cuotas - $cuotas_a_tiempo > 0) 
        ? $suma_dias_atraso / ($total_cuotas - $cuotas_a_tiempo) 
        : 0;

    // Puntuación numérica (0-100)
    $score = 100;
    $score -= ($cuotas_leve * 2);
    $score -= ($cuotas_moderado * 5);
    $score -= ($cuotas_grave * 10);
    $score = max(0, min(100, $score));

    // Calificación letra
    if ($score >= 90) {
        $calificacion = 'A+';
        $calificacion_texto = 'Excelente';
        $calificacion_color = '#10b981'; // emerald
        $recomendacion = 'Cliente altamente confiable. Se recomienda renovar sin restricciones.';
    } elseif ($score >= 75) {
        $calificacion = 'A';
        $calificacion_texto = 'Muy Bueno';
        $calificacion_color = '#22c55e'; // green
        $recomendacion = 'Buen historial de pago. Se recomienda renovar con confianza.';
    } elseif ($score >= 60) {
        $calificacion = 'B';
        $calificacion_texto = 'Bueno';
        $calificacion_color = '#eab308'; // yellow
        $recomendacion = 'Historial aceptable con algunos atrasos menores. Renovar con precaución moderada.';
    } elseif ($score >= 40) {
        $calificacion = 'C';
        $calificacion_texto = 'Regular';
        $calificacion_color = '#f97316'; // orange
        $recomendacion = 'Atrasos frecuentes. Evaluar monto y plazo con cuidado antes de renovar.';
    } else {
        $calificacion = 'D';
        $calificacion_texto = 'Deficiente';
        $calificacion_color = '#ef4444'; // red
        $recomendacion = 'Historial de pago problemático. No se recomienda renovar o hacerlo con monto reducido.';
    }

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al cargar el detalle: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    header('Location: index.php?vista=historial');
    exit;
}
?>

<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <a href="index.php?vista=historial" class="inline-flex items-center gap-1 text-slate-400 hover:text-white transition-colors mb-2 text-sm font-medium">
            <ion-icon name="arrow-back-outline"></ion-icon> Volver al historial
        </a>
        <h1 class="text-3xl font-bold text-white">
            Detalle de Crédito Finalizado
        </h1>
    </div>
    <div class="flex gap-3">
        <button id="exportar-comparativa-pdf" class="bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700 flex items-center gap-2 shadow-lg">
            <ion-icon name="document-text-outline"></ion-icon>
            Exportar Reporte PDF
        </button>
        <a href="index.php?vista=clientes&renovar_id=<?= $cliente['id'] ?>" class="bg-green-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-green-700 flex items-center gap-2">
            <ion-icon name="refresh-outline"></ion-icon>
            Renovar Crédito
        </a>
    </div>
</div>

<!-- Calificación Rápida (Badge visual) -->
<div class="bg-slate-800 rounded-2xl shadow-lg border border-slate-700 p-5 mb-6 flex flex-col md:flex-row items-center gap-6">
    <div class="flex items-center gap-4">
        <div class="w-20 h-20 rounded-2xl flex items-center justify-center text-3xl font-black text-white shadow-lg" 
             style="background-color: <?= $calificacion_color ?>;">
            <?= $calificacion ?>
        </div>
        <div>
            <p class="text-xs text-slate-400 font-bold uppercase tracking-wider">Calificación del Cliente</p>
            <p class="text-2xl font-bold text-white"><?= $calificacion_texto ?></p>
            <p class="text-sm text-slate-400">Puntuación: <?= $score ?>/100</p>
        </div>
    </div>
    <div class="flex-1 bg-slate-700/50 rounded-xl p-4 border-l-4" style="border-color: <?= $calificacion_color ?>;">
        <p class="text-slate-300 text-sm"><ion-icon name="bulb-outline" class="text-amber-400 mr-1 align-middle"></ion-icon> <?= $recomendacion ?></p>
    </div>
    <div class="grid grid-cols-3 gap-3 text-center">
        <div class="bg-emerald-500/10 border border-emerald-500/20 rounded-lg px-3 py-2">
            <p class="text-xl font-black text-emerald-400"><?= $cuotas_a_tiempo ?></p>
            <p class="text-[10px] text-emerald-500 font-bold uppercase">A tiempo</p>
        </div>
        <div class="bg-amber-500/10 border border-amber-500/20 rounded-lg px-3 py-2">
            <p class="text-xl font-black text-amber-400"><?= $cuotas_leve + $cuotas_moderado ?></p>
            <p class="text-[10px] text-amber-500 font-bold uppercase">Con atraso</p>
        </div>
        <div class="bg-rose-500/10 border border-rose-500/20 rounded-lg px-3 py-2">
            <p class="text-xl font-black text-rose-400"><?= $cuotas_grave ?></p>
            <p class="text-[10px] text-rose-500 font-bold uppercase">Grave</p>
        </div>
    </div>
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

<!-- SCRIPT EXPORTAR PDF COMPARATIVA -->
<script>
document.getElementById('exportar-comparativa-pdf').addEventListener('click', function () {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');
    const pageWidth = doc.internal.pageSize.getWidth();
    const pageHeight = doc.internal.pageSize.getHeight();

    // --- DATOS INYECTADOS DESDE PHP ---
    const clienteNombre = <?= json_encode($cliente['nombre'] . ' ' . $cliente['apellido']) ?>;
    const clienteDni = <?= json_encode($cliente['dni']) ?>;
    const prestamoId = <?= (int)$prestamo_id ?>;

    const calificacion = <?= json_encode($calificacion) ?>;
    const calificacionTexto = <?= json_encode($calificacion_texto) ?>;
    const score = <?= (int)$score ?>;
    const recomendacion = <?= json_encode($recomendacion) ?>;
    const calColor = <?= json_encode($calificacion_color) ?>;

    const stats = {
        aTiempo: <?= $cuotas_a_tiempo ?>,
        leve: <?= $cuotas_leve ?>,
        moderado: <?= $cuotas_moderado ?>,
        grave: <?= $cuotas_grave ?>,
        maxAtraso: <?= $max_atraso ?>,
        promedioAtraso: <?= round($promedio_atraso, 1) ?>,
        pctATiempo: <?= round($pct_a_tiempo, 1) ?>
    };

    const comparativa = <?= json_encode(array_map(function($c) {
        return [
            'num' => $c['numero_cuota'],
            'venc' => date('d/m/Y', strtotime($c['fecha_vencimiento'])),
            'pago' => $c['fecha_pago_real'] ? date('d/m/Y', strtotime($c['fecha_pago_real'])) : 'N/A',
            'monto' => (float)$c['monto'],
            'dias' => $c['dias_diferencia']
        ];
    }, $comparativa)) ?>;

    const formatMoney = (n) => '$' + new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2 }).format(n);

    // Función para convertir hex a RGB
    const hexToRgb = (hex) => {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return [r, g, b];
    };

    // =============================================
    // 1. ENCABEZADO
    // =============================================
    doc.setFillColor(30, 41, 59);
    doc.rect(0, 0, pageWidth, 42, 'F');

    doc.setFontSize(18);
    doc.setTextColor(255, 255, 255);
    doc.text('Reporte de Evaluación Crediticia', 14, 16);

    doc.setFontSize(11);
    doc.setTextColor(148, 163, 184);
    doc.text(clienteNombre + '  |  DNI: ' + clienteDni + '  |  Crédito #' + prestamoId, 14, 25);

    doc.setFontSize(8);
    doc.text('Generado: ' + new Date().toLocaleString('es-AR'), 14, 34);

    // =============================================
    // 2. CALIFICACIÓN (Badge grande)
    // =============================================
    let y = 50;

    // Caja de calificación
    const rgb = hexToRgb(calColor);
    doc.setFillColor(rgb[0], rgb[1], rgb[2]);
    doc.roundedRect(14, y, 30, 28, 3, 3, 'F');
    doc.setFontSize(22);
    doc.setTextColor(255, 255, 255);
    doc.text(calificacion, 29, y + 14, { align: 'center' });
    doc.setFontSize(7);
    doc.text(score + '/100', 29, y + 22, { align: 'center' });

    // Texto de calificación
    doc.setFontSize(14);
    doc.setTextColor(30, 41, 59);
    doc.text(calificacionTexto, 50, y + 10);

    doc.setFontSize(8);
    doc.setTextColor(100, 116, 139);
    const splitRec = doc.splitTextToSize(recomendacion, pageWidth - 64);
    doc.text(splitRec, 50, y + 17);

    // =============================================
    // 3. ESTADÍSTICAS RÁPIDAS
    // =============================================
    y = 86;
    const statBoxW = (pageWidth - 28 - 18) / 4;

    // Box 1: A tiempo
    doc.setFillColor(236, 253, 245);
    doc.roundedRect(14, y, statBoxW, 18, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('A TIEMPO', 14 + statBoxW / 2, y + 6, { align: 'center' });
    doc.setFontSize(13);
    doc.setTextColor(16, 185, 129);
    doc.text(stats.aTiempo + ' (' + stats.pctATiempo + '%)', 14 + statBoxW / 2, y + 14, { align: 'center' });

    // Box 2: Con atraso leve
    const s2x = 14 + statBoxW + 6;
    doc.setFillColor(254, 252, 232);
    doc.roundedRect(s2x, y, statBoxW, 18, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('ATRASO LEVE (1-3d)', s2x + statBoxW / 2, y + 6, { align: 'center' });
    doc.setFontSize(13);
    doc.setTextColor(245, 158, 11);
    doc.text(String(stats.leve), s2x + statBoxW / 2, y + 14, { align: 'center' });

    // Box 3: Atraso moderado
    const s3x = s2x + statBoxW + 6;
    doc.setFillColor(255, 247, 237);
    doc.roundedRect(s3x, y, statBoxW, 18, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('ATRASO MODERADO (4-7d)', s3x + statBoxW / 2, y + 6, { align: 'center' });
    doc.setFontSize(13);
    doc.setTextColor(249, 115, 22);
    doc.text(String(stats.moderado), s3x + statBoxW / 2, y + 14, { align: 'center' });

    // Box 4: Grave
    const s4x = s3x + statBoxW + 6;
    doc.setFillColor(254, 242, 242);
    doc.roundedRect(s4x, y, statBoxW, 18, 2, 2, 'F');
    doc.setFontSize(7);
    doc.setTextColor(100, 116, 139);
    doc.text('ATRASO GRAVE (+7d)', s4x + statBoxW / 2, y + 6, { align: 'center' });
    doc.setFontSize(13);
    doc.setTextColor(239, 68, 68);
    doc.text(String(stats.grave), s4x + statBoxW / 2, y + 14, { align: 'center' });

    // =============================================
    // 4. TABLA COMPARATIVA
    // =============================================
    const head = [['#', 'Vencimiento', 'Fecha Pago Real', 'Monto', 'Días Dif.', 'Resultado']];
    const body = comparativa.map(c => {
        let resultado = '';
        let dias = '';
        if (c.dias === null) {
            resultado = 'Sin dato';
            dias = '-';
        } else if (c.dias <= 0) {
            resultado = c.dias === 0 ? 'Puntual' : Math.abs(c.dias) + 'd anticipado';
            dias = String(c.dias);
        } else {
            resultado = c.dias + 'd de atraso';
            dias = '+' + c.dias;
        }
        return [c.num, c.venc, c.pago, formatMoney(c.monto), dias, resultado];
    });

    doc.autoTable({
        head: head,
        body: body,
        startY: y + 26,
        theme: 'striped',
        margin: { left: 14, right: 14, bottom: 20 },
        styles: { fontSize: 8, cellPadding: 2.5 },
        headStyles: { fillColor: [30, 41, 59], textColor: 255, fontStyle: 'bold', fontSize: 7 },
        columnStyles: {
            0: { cellWidth: 10, halign: 'center' },
            1: { cellWidth: 26 },
            2: { cellWidth: 26 },
            3: { cellWidth: 28, halign: 'right' },
            4: { cellWidth: 18, halign: 'center' },
            5: { cellWidth: 'auto' }
        },
        didParseCell: (data) => {
            // Colorear columna "Resultado" según el resultado
            if (data.section === 'body' && data.column.index === 5) {
                const val = data.cell.raw;
                if (val.includes('anticipado') || val === 'Puntual') {
                    data.cell.styles.textColor = [16, 185, 129];
                    data.cell.styles.fontStyle = 'bold';
                } else if (val.includes('atraso')) {
                    const dias = comparativa[data.row.index]?.dias || 0;
                    if (dias > 7) {
                        data.cell.styles.textColor = [239, 68, 68];
                    } else if (dias > 3) {
                        data.cell.styles.textColor = [249, 115, 22];
                    } else {
                        data.cell.styles.textColor = [245, 158, 11];
                    }
                    data.cell.styles.fontStyle = 'bold';
                }
            }
            // Colorear columna "Días Dif."
            if (data.section === 'body' && data.column.index === 4) {
                const d = comparativa[data.row.index]?.dias;
                if (d !== null && d <= 0) {
                    data.cell.styles.textColor = [16, 185, 129];
                } else if (d !== null && d > 0) {
                    data.cell.styles.textColor = [239, 68, 68];
                }
                data.cell.styles.fontStyle = 'bold';
            }
        },
        didDrawPage: (data) => {
            // Footer de página
            const pageCount = doc.internal.getNumberOfPages();
            doc.setFontSize(7);
            doc.setTextColor(148, 163, 184);
            doc.text(
                'Página ' + data.pageNumber + ' de ' + pageCount + '  |  Reporte de evaluación crediticia - ' + clienteNombre,
                pageWidth / 2, pageHeight - 8,
                { align: 'center' }
            );
        }
    });

    // =============================================
    // 5. RESUMEN FINAL (después de la tabla)
    // =============================================
    let finalY = doc.lastAutoTable.finalY + 10;

    // Si no entra en la página, agregar una nueva
    if (finalY + 35 > pageHeight - 20) {
        doc.addPage();
        finalY = 20;
    }

    doc.setFillColor(241, 245, 249);
    doc.roundedRect(14, finalY, pageWidth - 28, 30, 3, 3, 'F');

    doc.setFontSize(9);
    doc.setTextColor(30, 41, 59);
    doc.text('RESUMEN DE EVALUACIÓN', 20, finalY + 8);

    doc.setFontSize(8);
    doc.setTextColor(100, 116, 139);
    doc.text('Cuotas pagadas a tiempo: ' + stats.aTiempo + '/' + comparativa.length + ' (' + stats.pctATiempo + '%)', 20, finalY + 15);
    doc.text('Promedio de atraso (cuando hubo): ' + stats.promedioAtraso + ' días  |  Máximo atraso: ' + stats.maxAtraso + ' días', 20, finalY + 21);

    doc.setFontSize(8);
    doc.setTextColor(rgb[0], rgb[1], rgb[2]);
    doc.text('Calificación: ' + calificacion + ' - ' + calificacionTexto + '  |  ' + recomendacion, 20, finalY + 27);

    doc.output('dataurlnewwindow');
});
</script>
