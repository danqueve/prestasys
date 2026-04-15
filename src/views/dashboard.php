<?php
/**
 * ARCHIVO: dashboard.php
 * DESCRIPCIÓN: Panel de control principal con KPIs financieros y gráficas de estado.
 */

// 1. SEGURIDAD
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- 2. LÓGICA DE DATOS (MODELO) ---
try {
    // A. DATOS PARA LA GRÁFICA (Clientes)
    // -----------------------------------------
    // Contar clientes CON atrasos (al menos una cuota vencida)
    $stmt_atrasados = $pdo->query("
        SELECT COUNT(DISTINCT p.cliente_id) 
        FROM cuotas cu
        JOIN prestamos p ON cu.prestamo_id = p.id
        WHERE cu.estado IN ('atrasada', 'parcial') 
        AND p.estado = 'activo'
    ");
    $clientes_atrasados = (int)$stmt_atrasados->fetchColumn();

    // Contar clientes TOTALES con préstamos activos
    $stmt_totales = $pdo->query("SELECT COUNT(DISTINCT cliente_id) FROM prestamos WHERE estado = 'activo'");
    $clientes_activos_totales = (int)$stmt_totales->fetchColumn();
    
    // Calcular clientes 'Al día'
    $clientes_al_dia = max(0, $clientes_activos_totales - $clientes_atrasados);
    
    // JSON para JS
    $datos_grafica = [
        'series' => [$clientes_al_dia, $clientes_atrasados],
        'labels' => ['Al Día', 'Con Atraso']
    ];
    $datos_json = json_encode($datos_grafica);


    // B. INDICADORES FINANCIEROS (KPIs)
    // -----------------------------------------
    
    // 1. Capital Activo (Dinero prestado en la calle actualmente)
    $stmt_capital = $pdo->query("SELECT SUM(monto_capital) FROM prestamos WHERE estado = 'activo'");
    $kpi_capital_activo = (float)$stmt_capital->fetchColumn();

    // 2. Mora Acumulada (Suma de saldos de todas las cuotas vencidas)
    $stmt_mora = $pdo->query("SELECT SUM(saldo_pendiente) FROM cuotas WHERE estado IN ('atrasada', 'parcial')");
    $kpi_mora_total = (float)$stmt_mora->fetchColumn();

    // 3. Cobrado HOY (Caja diaria en tiempo real)
    $hoy = date('Y-m-d');
    $stmt_hoy = $pdo->prepare("SELECT SUM(monto) FROM pagos WHERE DATE(fecha_pago) = ?");
    $stmt_hoy->execute([$hoy]);
    $kpi_cobrado_hoy = (float)$stmt_hoy->fetchColumn();

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error de datos: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    // Valores por defecto para evitar roturas
    $datos_json = json_encode(['series' => [0, 0], 'labels' => ['Al Día', 'Atrasados']]);
    $clientes_al_dia = 0; 
    $clientes_atrasados = 0;
    $kpi_capital_activo = 0;
    $kpi_mora_total = 0;
    $kpi_cobrado_hoy = 0;
}
?>

<div class="container mx-auto px-4 py-6">

    <!-- Encabezado y Saludo -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-black text-white tracking-tight">
                Hola, <span class="text-blue-500"><?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
            </h1>
            <p class="text-slate-400 text-sm mt-1">
                Resumen financiero al <?php echo date('d/m/Y'); ?>
            </p>
        </div>
        <!-- Botón rápido flotante -->
        <a href="index.php?vista=caja" class="mt-4 md:mt-0 bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-full text-sm font-semibold border border-slate-600 transition-all flex items-center gap-2">
            <ion-icon name="wallet-outline"></ion-icon> Ver Caja
        </a>
    </div>

    <!-- Mensajes del Sistema -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div class="mb-6 p-4 rounded-lg border-l-4 shadow-lg flex items-center justify-between
            <?= $_SESSION['mensaje_tipo'] == 'error' ? 'bg-red-900/20 border-red-500 text-red-200' : 'bg-emerald-900/20 border-emerald-500 text-emerald-200' ?>">
            <div class="flex items-center gap-3">
                <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>" class="text-2xl"></ion-icon>
                <span><?= $_SESSION['mensaje'] ?></span>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
        </div>
    <?php endif; ?>

    <!-- ===== SECCIÓN 1: KPIs FINANCIEROS (Tarjetas Superiores) ===== -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        
        <!-- KPI 1: Cobrado Hoy -->
        <div class="bg-slate-800 p-6 rounded-2xl shadow-lg border border-slate-700 relative overflow-hidden group hover:border-emerald-500/50 transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                <ion-icon name="cash-outline" class="text-6xl text-emerald-500"></ion-icon>
            </div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Ingresos de Hoy</p>
            <p class="text-3xl font-black text-white">
                $<?= number_format($kpi_cobrado_hoy, 2, ',', '.') ?>
            </p>
            <div class="mt-2 text-xs text-emerald-400 font-medium flex items-center gap-1">
                <ion-icon name="trending-up"></ion-icon> Caja diaria en tiempo real
            </div>
        </div>

        <!-- KPI 2: Capital Activo -->
        <div class="bg-slate-800 p-6 rounded-2xl shadow-lg border border-slate-700 relative overflow-hidden group hover:border-blue-500/50 transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                <ion-icon name="briefcase-outline" class="text-6xl text-blue-500"></ion-icon>
            </div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Capital Prestado Activo</p>
            <p class="text-3xl font-black text-white">
                $<?= number_format($kpi_capital_activo, 0, ',', '.') ?>
            </p>
            <div class="mt-2 text-xs text-blue-400 font-medium">
                Dinero invertido actualmente
            </div>
        </div>

        <!-- KPI 3: Mora Total -->
        <div class="bg-slate-800 p-6 rounded-2xl shadow-lg border border-slate-700 relative overflow-hidden group hover:border-rose-500/50 transition-all">
            <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                <ion-icon name="alert-circle-outline" class="text-6xl text-rose-500"></ion-icon>
            </div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Mora Acumulada</p>
            <p class="text-3xl font-black text-white">
                $<?= number_format($kpi_mora_total, 2, ',', '.') ?>
            </p>
            <div class="mt-2 text-xs text-rose-400 font-medium">
                Total vencido exigible
            </div>
        </div>
    </div>

    <!-- ===== SECCIÓN 2: GRÁFICA Y ACCESOS ===== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Gráfica de Estado de Cartera (Ocupa 2 columnas en pantallas grandes) -->
        <div class="lg:col-span-2 bg-slate-800 rounded-2xl shadow-lg p-6 border border-slate-700 flex flex-col">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <ion-icon name="pie-chart-outline" class="text-blue-500"></ion-icon>
                    Salud de la Cartera
                </h2>
                <span class="bg-slate-700 text-slate-300 text-xs px-3 py-1 rounded-full font-mono">
                    Total Clientes: <?= $clientes_activos_totales ?>
                </span>
            </div>

            <!-- Contenedor Flex para Gráfica y Leyenda -->
            <div class="flex flex-col md:flex-row items-center justify-center gap-8 h-full">
                <!-- Gráfica -->
                <div id="grafica-estado-clientes" class="w-full md:w-2/3 flex justify-center"></div>
                
                <!-- Leyenda Personalizada / Resumen -->
                <div class="w-full md:w-1/3 space-y-4">
                    <div class="p-4 bg-slate-700/30 rounded-xl border border-slate-700/50">
                        <p class="text-slate-400 text-xs uppercase font-bold mb-1">Clientes al Día</p>
                        <p class="text-2xl font-black text-emerald-400"><?= $clientes_al_dia ?></p>
                        <p class="text-[10px] text-slate-500">Sin cuotas vencidas</p>
                    </div>
                    <div class="p-4 bg-slate-700/30 rounded-xl border border-slate-700/50">
                        <p class="text-slate-400 text-xs uppercase font-bold mb-1">Clientes Atrasados</p>
                        <p class="text-2xl font-black text-orange-400"><?= $clientes_atrasados ?></p>
                        <p class="text-[10px] text-slate-500">Requieren gestión</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos (Columna derecha) -->
        <div class="bg-slate-800 rounded-2xl shadow-lg p-6 border border-slate-700">
            <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
                <ion-icon name="flash-outline" class="text-yellow-400"></ion-icon>
                Accesos Rápidos
            </h2>
            
            <div class="space-y-3">
                <a href="index.php?vista=clientes" 
                   class="group block bg-gradient-to-r from-blue-600/20 to-blue-600/10 p-4 rounded-xl border border-blue-500/20 hover:border-blue-500/50 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="bg-blue-600 p-3 rounded-lg text-white shadow-lg group-hover:scale-110 transition-transform">
                            <ion-icon name="people" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3 class="font-bold text-white group-hover:text-blue-400 transition-colors">Gestionar Clientes</h3>
                            <p class="text-xs text-slate-400">Ver listado, crear nuevos y cobrar.</p>
                        </div>
                    </div>
                </a>

                <a href="index.php?vista=atrasos" 
                   class="group block bg-gradient-to-r from-orange-600/20 to-orange-600/10 p-4 rounded-xl border border-orange-500/20 hover:border-orange-500/50 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="bg-orange-600 p-3 rounded-lg text-white shadow-lg group-hover:scale-110 transition-transform">
                            <ion-icon name="warning" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3 class="font-bold text-white group-hover:text-orange-400 transition-colors">Ver Atrasos</h3>
                            <p class="text-xs text-slate-400">Gestionar cobranza de morosos.</p>
                        </div>
                    </div>
                </a>

                <a href="index.php?vista=caja" 
                   class="group block bg-gradient-to-r from-emerald-600/20 to-emerald-600/10 p-4 rounded-xl border border-emerald-500/20 hover:border-emerald-500/50 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="bg-emerald-600 p-3 rounded-lg text-white shadow-lg group-hover:scale-110 transition-transform">
                            <ion-icon name="stats-chart" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3 class="font-bold text-white group-hover:text-emerald-400 transition-colors">Reporte de Caja</h3>
                            <p class="text-xs text-slate-400">Ver movimientos y cierres.</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

    </div>
</div>

<!-- Configuración de la Gráfica -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const datosPHP = <?php echo $datos_json; ?>;

        var options = {
            series: datosPHP.series,
            labels: datosPHP.labels,
            chart: {
                type: 'donut', // Cambiado a Donut para estilo moderno
                height: 320,
                fontFamily: 'inherit',
                background: 'transparent'
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: { color: '#94a3b8' },
                            value: { color: '#ffffff', fontSize: '24px', fontWeight: 'bold' },
                            total: {
                                show: true,
                                color: '#94a3b8',
                                label: 'Total',
                                formatter: function (w) {
                                    return w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                                }
                            }
                        }
                    }
                }
            },
            colors: ['#10b981', '#f97316'], // Esmeralda (Al día) y Naranja (Atraso)
            dataLabels: { enabled: false }, // Limpiar visualmente
            stroke: { show: false }, // Quitar bordes blancos
            legend: { show: false }, // Ocultamos leyenda por defecto (usamos la personalizada)
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        return val + " Clientes"
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#grafica-estado-clientes"), options);
        chart.render();
    });
</script>