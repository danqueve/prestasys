<?php
/**
 * ARCHIVO: dashboard.php
 * DESCRIPCIÓN: Panel de control principal con KPIs financieros y gráficas de estado.
 * NOTA: La lógica de base de datos fue movida a DashboardController.php
 */

// 1. SEGURIDAD
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}
?>


<div class="container mx-auto px-4 py-6">

    <!-- Encabezado y Saludo -->
    <div class="flex flex-col md:flex-row justify-between items-center mb-10">
        <div>
            <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight">
                Hola, <span class="text-blue-600"><?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?></span>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                Resumen financiero al <?php echo date('d/m/Y'); ?>
            </p>
        </div>
        <!-- Botón rápido flotante -->
        <a href="index.php?vista=caja"
            class="mt-4 md:mt-0 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 px-5 py-2.5 rounded-full text-sm font-semibold border border-slate-200 dark:border-slate-700 shadow-sm transition-all focus:outline-none focus:ring-2 focus:ring-blue-500 flex items-center gap-2">
            <ion-icon name="wallet-outline" class="text-lg"></ion-icon> Ver Caja
        </a>
    </div>

    <!-- Mensajes del Sistema -->
    <?php if (isset($_SESSION['mensaje'])): ?>
        <div
            class="mb-6 p-4 rounded-lg border-l-4 shadow-lg flex items-center justify-between
            <?= $_SESSION['mensaje_tipo'] == 'error' ? 'bg-red-900/20 border-red-500 text-red-200' : 'bg-emerald-900/20 border-emerald-500 text-emerald-200' ?>">
            <div class="flex items-center gap-3">
                <ion-icon name="<?= $_SESSION['mensaje_tipo'] == 'error' ? 'alert-circle' : 'checkmark-circle' ?>"
                    class="text-2xl"></ion-icon>
                <span><?= $_SESSION['mensaje'] ?></span>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
        </div>
    <?php endif; ?>

    <!-- ===== SECCIÓN 1: KPIs FINANCIEROS (Tarjetas Superiores) ===== -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">

        <!-- KPI 1: Cobrado Hoy -->
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 relative overflow-hidden group hover:border-emerald-200 dark:hover:border-emerald-500/50 transition-all duration-300">
            <div
                class="absolute top-0 right-0 p-6 opacity-5 dark:opacity-10 group-hover:opacity-10 dark:group-hover:opacity-20 transition-opacity">
                <ion-icon name="cash-outline" class="text-7xl text-emerald-500"></ion-icon>
            </div>
            <p class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Ingresos de
                Hoy</p>
            <p class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">
                $<?= number_format($kpi_cobrado_hoy, 2, ',', '.') ?>
            </p>
            <div
                class="mt-4 text-xs text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1 bg-emerald-50 dark:bg-emerald-500/10 w-fit px-2 py-1 rounded-md">
                <ion-icon name="trending-up"></ion-icon> Caja diaria en tiempo real
            </div>
        </div>

        <!-- KPI 2: Capital Activo -->
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 relative overflow-hidden group hover:border-blue-200 dark:hover:border-blue-500/50 transition-all duration-300">
            <div
                class="absolute top-0 right-0 p-6 opacity-5 dark:opacity-10 group-hover:opacity-10 dark:group-hover:opacity-20 transition-opacity">
                <ion-icon name="briefcase-outline" class="text-7xl text-blue-500"></ion-icon>
            </div>
            <p class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Capital
                Prestado Activo</p>
            <p class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">
                $<?= number_format($kpi_capital_activo, 0, ',', '.') ?>
            </p>
            <div
                class="mt-4 text-xs text-blue-600 dark:text-blue-400 font-medium bg-blue-50 dark:bg-blue-500/10 w-fit px-2 py-1 rounded-md">
                Dinero invertido actualmente
            </div>
        </div>

        <!-- KPI 3: Mora Total -->
        <div
            class="bg-white dark:bg-slate-900 p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800 relative overflow-hidden group hover:border-rose-200 dark:hover:border-rose-500/50 transition-all duration-300">
            <div
                class="absolute top-0 right-0 p-6 opacity-5 dark:opacity-10 group-hover:opacity-10 dark:group-hover:opacity-20 transition-opacity">
                <ion-icon name="alert-circle-outline" class="text-7xl text-rose-500"></ion-icon>
            </div>
            <p class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Mora
                Acumulada</p>
            <p class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">
                $<?= number_format($kpi_mora_total, 2, ',', '.') ?>
            </p>
            <div
                class="mt-4 text-xs text-rose-600 dark:text-rose-400 font-medium bg-rose-50 dark:bg-rose-500/10 w-fit px-2 py-1 rounded-md">
                Total vencido exigible
            </div>
        </div>
    </div>

    <!-- ===== SECCIÓN 2: GRÁFICA Y ACCESOS ===== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Gráfica de Estado de Cartera (Ocupa 2 columnas en pantallas grandes) -->
        <div
            class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-8 border border-slate-100 dark:border-slate-800 flex flex-col">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <div class="p-2 bg-blue-50 dark:bg-blue-500/10 rounded-lg">
                        <ion-icon name="pie-chart-outline" class="text-blue-600 dark:text-blue-500"></ion-icon>
                    </div>
                    Salud de la Cartera
                </h2>
                <span
                    class="bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs px-4 py-1.5 rounded-full font-medium">
                    Total Clientes: <?= $clientes_activos_totales ?>
                </span>
            </div>

            <!-- Contenedor Flex para Gráfica y Leyenda -->
            <div class="flex flex-col md:flex-row items-center justify-center gap-8 h-full">
                <!-- Gráfica -->
                <div id="grafica-estado-clientes" class="w-full md:w-2/3 flex justify-center"></div>

                <!-- Leyenda Personalizada / Resumen -->
                <div class="w-full md:w-1/3 space-y-4">
                    <div
                        class="p-5 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-700/50">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <p class="text-slate-600 dark:text-slate-400 text-xs uppercase font-bold tracking-wide">
                                Clientes al Día</p>
                        </div>
                        <p class="text-3xl font-black text-slate-900 dark:text-white"><?= $clientes_al_dia ?></p>
                        <p class="text-xs text-slate-500 mt-1">Sin cuotas vencidas</p>
                    </div>

                    <div
                        class="p-5 bg-slate-50 dark:bg-slate-800/50 rounded-2xl border border-slate-100 dark:border-slate-700/50">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="w-3 h-3 rounded-full bg-orange-500"></span>
                            <p class="text-slate-600 dark:text-slate-400 text-xs uppercase font-bold tracking-wide">
                                Atrasados</p>
                        </div>
                        <p class="text-3xl font-black text-slate-900 dark:text-white"><?= $clientes_atrasados ?></p>
                        <p class="text-xs text-slate-500 mt-1">Requieren gestión</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos (Columna derecha) -->
        <div
            class="bg-white dark:bg-slate-900 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] p-8 border border-slate-100 dark:border-slate-800">
            <h2 class="text-xl font-bold text-slate-900 dark:text-white mb-6 flex items-center gap-2">
                <div class="p-2 bg-yellow-50 dark:bg-yellow-500/10 rounded-lg">
                    <ion-icon name="flash-outline" class="text-yellow-600 dark:text-yellow-500"></ion-icon>
                </div>
                Accesos Rápidos
            </h2>

            <div class="space-y-4">
                <a href="index.php?vista=clientes"
                    class="group block bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 hover:border-blue-300 dark:hover:border-blue-500/50 hover:shadow-md transition-all duration-200">
                    <div class="flex items-center gap-4">
                        <div
                            class="bg-blue-50 dark:bg-blue-500/20 p-3.5 rounded-xl text-blue-600 dark:text-blue-400 group-hover:scale-110 group-hover:bg-blue-600 group-hover:text-white transition-all">
                            <ion-icon name="people" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3
                                class="font-bold text-slate-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                Gestionar
                                Clientes</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Ver listado y cobrar</p>
                        </div>
                    </div>
                </a>

                <a href="index.php?vista=atrasados"
                    class="group block bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 hover:border-orange-300 dark:hover:border-orange-500/50 hover:shadow-md transition-all duration-200">
                    <div class="flex items-center gap-4">
                        <div
                            class="bg-orange-50 dark:bg-orange-500/20 p-3.5 rounded-xl text-orange-600 dark:text-orange-400 group-hover:scale-110 group-hover:bg-orange-600 group-hover:text-white transition-all">
                            <ion-icon name="warning" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3
                                class="font-bold text-slate-900 dark:text-white group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                                Ver Atrasos
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Cobranza de morosos</p>
                        </div>
                    </div>
                </a>

                <a href="index.php?vista=caja"
                    class="group block bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200 dark:border-slate-700 hover:border-emerald-300 dark:hover:border-emerald-500/50 hover:shadow-md transition-all duration-200">
                    <div class="flex items-center gap-4">
                        <div
                            class="bg-emerald-50 dark:bg-emerald-500/20 p-3.5 rounded-xl text-emerald-600 dark:text-emerald-400 group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white transition-all">
                            <ion-icon name="stats-chart" class="text-xl"></ion-icon>
                        </div>
                        <div>
                            <h3
                                class="font-bold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                Reporte de Caja</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Ver movimientos del día</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

    </div>
</div>

<!-- Configuración de la Gráfica -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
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
                    formatter: function (val) {
                        return val + " Clientes"
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector("#grafica-estado-clientes"), options);
        chart.render();
    });
</script>