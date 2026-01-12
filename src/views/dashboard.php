<?php
// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?vista=login');
    exit;
}

// --- CONSULTA PARA LA GRÁFICA (PUNTO 6) ---
try {
    // 1. Contar clientes CON atrasos
    // Un cliente se considera 'atrasado' si tiene al menos UNA cuota 'atrasada' o 'parcial'
    $stmt_atrasados = $pdo->query("
        SELECT COUNT(DISTINCT p.cliente_id) 
        FROM cuotas cu
        JOIN prestamos p ON cu.prestamo_id = p.id
        WHERE cu.estado IN ('atrasada', 'parcial') 
        AND p.estado = 'activo'
    ");
    $clientes_atrasados = (int)$stmt_atrasados->fetchColumn();

    // 2. Contar clientes TOTALES activos
    $stmt_totales = $pdo->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'activo'");
    $clientes_totales_activos = (int)$stmt_totales->fetchColumn();
    
    // 3. Calcular clientes 'Al día'
    $clientes_al_dia = $clientes_totales_activos - $clientes_atrasados;
    
    // Preparamos los datos para JavaScript
    $datos_grafica = [
        'series' => [$clientes_al_dia, $clientes_atrasados],
        'labels' => ['Clientes al Día', 'Clientes Atrasados']
    ];
    
    // Convertimos el array PHP a un objeto JSON
    $datos_json = json_encode($datos_grafica);

} catch (Exception $e) {
    $_SESSION['mensaje'] = "Error al generar datos de gráfica: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
    // Datos por defecto en caso de error
    $datos_json = json_encode(['series' => [0, 0], 'labels' => ['Clientes al Día', 'Clientes Atrasados']]);
    $clientes_al_dia = 0; // Asegurarse de que existan para mostrar
    $clientes_atrasados = 0; // Asegurarse de que existan para mostrar
}
?>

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

<!-- Saludo -->
<h1 class="text-3xl font-bold text-white mb-6">
    Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?>!
</h1>

<!-- ===== INICIO DE LA GRÁFICA ===== -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-slate-800 rounded-lg shadow-lg p-6">
        <h2 class="text-xl font-semibold text-white mb-4">
            Estado General de Clientes
        </h2>

        <!-- ===== NUEVO: Resumen Numérico ===== -->
        <div class="grid grid-cols-2 gap-4 mb-6">
            <div>
                <span class="text-sm font-medium text-slate-400">Clientes al Día</span>
                <p class="text-3xl font-bold text-green-500">
                    <?php echo $clientes_al_dia; ?>
                </p>
            </div>
            <div>
                <span class="text-sm font-medium text-slate-400">Clientes Atrasados</span>
                <p class="text-3xl font-bold text-orange-500">
                    <?php echo $clientes_atrasados; ?>
                </p>
            </div>
        </div>
        <!-- ===== FIN Resumen Numérico ===== -->
        
        <!-- Aquí se dibujará la gráfica -->
        <div id="grafica-estado-clientes"></div>
    </div>
    
    <!-- Aquí puedes agregar más tarjetas o resúmenes -->
    <div class="bg-slate-800 rounded-lg shadow-lg p-6">
        <h2 class="text-xl font-semibold text-white mb-4">
            Accesos Rápidos
        </h2>
        <div class="flex flex-col gap-4">
            <a href="index.php?vista=clientes" class="bg-blue-600/20 text-blue-300 p-4 rounded-lg hover:bg-blue-600/40 font-semibold transition-colors">
                Gestionar Clientes
            </a>
            <a href="index.php?vista=atrasados" class="bg-yellow-600/20 text-yellow-300 p-4 rounded-lg hover:bg-yellow-600/40 font-semibold transition-colors">
                Ver Listado de Atrasos
            </a>
            <a href="index.php?vista=caja" class="bg-green-600/20 text-green-300 p-4 rounded-lg hover:bg-green-600/40 font-semibold transition-colors">
                Consultar Caja
            </a>
        </div>
    </div>
</div>
<!-- ===== FIN DE LA GRÁFICA ===== -->


<!-- ===== SCRIPT DE APEXCHARTS ===== -->
<script>
    // Esperamos a que el DOM esté cargado
    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. Obtenemos los datos que PHP preparó
        const datosPHP = <?php echo $datos_json; ?>;

        // 2. Opciones de configuración para la gráfica
        var options = {
            // Los datos
            series: datosPHP.series,
            
            // Las etiquetas
            labels: datosPHP.labels,
            
            // Tipo de gráfica: "pie" (torta)
            chart: {
                type: 'pie',
                height: 350,
                foreColor: '#94a3b8' // Color de texto (slate-400)
            },
            
            // Colores (Verde para 'Al día', Rojo/Naranja para 'Atrasados')
            colors: ['#22c55e', '#f97316'], // green-500, orange-500
            
            // Leyenda (los nombres de las series)
            legend: {
                position: 'bottom',
                fontSize: '14px',
                labels: {
                    colors: '#cbd5e1' // slate-300
                }
            },
            
            // Responsive
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: {
                        width: "100%"
                    },
                    legend: {
                        position: 'bottom'
                    }
                }
            }]
        };

        // 3. Crear y renderizar la gráfica
        var chart = new ApexCharts(document.querySelector("#grafica-estado-clientes"), options);
        chart.render();
    });
</script>

