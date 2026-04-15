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

<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <h1 class="text-3xl font-bold text-white">
        Historial de Créditos Finalizados
    </h1>
    <span class="text-slate-400 text-sm font-semibold bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">
        <?= count($creditos) ?> créditos finalizados
    </span>
</div>

<!-- BUSCADOR EN TIEMPO REAL -->
<div class="bg-slate-800 rounded-lg shadow-lg p-4 mb-6 border border-slate-700">
    <div class="relative">
        <ion-icon name="search-outline" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xl"></ion-icon>
        <input type="text" id="buscar-historial" 
               class="w-full bg-slate-900 border border-slate-600 text-white rounded-lg py-2.5 pl-10 pr-10 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30 transition-all placeholder-slate-500"
               placeholder="Buscar por nombre, apellido o DNI...">
        <button id="limpiar-busqueda" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-white transition-colors hidden" title="Limpiar búsqueda">
            <ion-icon name="close-circle" class="text-xl"></ion-icon>
        </button>
    </div>
    <div id="resultado-busqueda" class="mt-2 text-xs text-slate-500 hidden">
        Mostrando <span id="conteo-resultados" class="text-blue-400 font-bold">0</span> resultados
    </div>
</div>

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
            <tbody id="tabla-historial">
                <?php if (empty($creditos)): ?>
                    <tr>
                        <td colspan="5" class="text-center p-6 text-slate-400">
                            No hay créditos finalizados en el historial.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($creditos as $c): ?>
                        <tr class="fila-historial border-b border-slate-700 hover:bg-slate-700/50"
                            data-nombre="<?= htmlspecialchars(strtolower($c['nombre'])) ?>"
                            data-apellido="<?= htmlspecialchars(strtolower($c['apellido'])) ?>"
                            data-dni="<?= htmlspecialchars(strtolower($c['dni'])) ?>">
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
    <!-- Mensaje sin resultados -->
    <div id="sin-resultados" class="hidden p-8 text-center">
        <ion-icon name="search-outline" class="text-4xl text-slate-600 mb-2"></ion-icon>
        <p class="text-slate-500 text-sm">No se encontraron clientes con ese criterio.</p>
    </div>
</div>
<!-- FIN DE LA TABLA -->

<!-- SCRIPT BUSCADOR EN TIEMPO REAL -->
<script>
(function() {
    const input = document.getElementById('buscar-historial');
    const btnLimpiar = document.getElementById('limpiar-busqueda');
    const filas = document.querySelectorAll('.fila-historial');
    const divResultado = document.getElementById('resultado-busqueda');
    const spanConteo = document.getElementById('conteo-resultados');
    const divSinResultados = document.getElementById('sin-resultados');

    if (!input || filas.length === 0) return;

    input.addEventListener('input', function() {
        const termino = this.value.toLowerCase().trim();
        
        // Mostrar/ocultar botón limpiar
        btnLimpiar.classList.toggle('hidden', termino === '');
        
        let visibles = 0;

        filas.forEach(fila => {
            const nombre = fila.dataset.nombre || '';
            const apellido = fila.dataset.apellido || '';
            const dni = fila.dataset.dni || '';
            const texto = nombre + ' ' + apellido + ' ' + dni;
            
            const coincide = termino === '' || texto.includes(termino);
            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        // Mostrar conteo de resultados
        if (termino !== '') {
            divResultado.classList.remove('hidden');
            spanConteo.textContent = visibles;
            divSinResultados.classList.toggle('hidden', visibles > 0);
        } else {
            divResultado.classList.add('hidden');
            divSinResultados.classList.add('hidden');
        }
    });

    // Botón limpiar
    btnLimpiar.addEventListener('click', function() {
        input.value = '';
        input.dispatchEvent(new Event('input'));
        input.focus();
    });

    // Focus automático al cargar
    input.focus();
})();
</script>

