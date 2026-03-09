<?php
// 1. Iniciar la sesión
session_start();

// 2. Lógica de "solo lógica" (Logout)
// (Esto previene el error 'headers already sent')
if (isset($_GET['vista']) && $_GET['vista'] == 'logout') {
    require_once '../src/views/logout.php';
    exit;
}

// 3. Incluir el archivo de conexión y helpers
require_once '../config/database.php';
require_once '../src/helpers.php';

// 4. Incluir el Header
$vista_actual = $_GET['vista'] ?? 'login';

if ($vista_actual === 'login' || $vista_actual === 'registro') {
    require_once '../templates/header_auth.php';
} else {
    // Para rutas que no son auth, obligamos a que esté logueado
    if (isset($_SESSION['usuario_id'])) {
        require_once '../templates/header.php';
    } else {
        header('Location: index.php?vista=login');
        exit;
    }
}

// 5. Lógica de enrutamiento
$vista = $_GET['vista'] ?? 'login';

// 6. Cargar la vista solicitada
switch ($vista) {
    case 'login':
        require_once '../src/views/login.php';
        break;

    case 'registro':
        require_once '../src/views/registro_usuario.php';
        break;

    case 'dashboard':
        require_once '../src/controllers/DashboardController.php';
        $controller = new DashboardController($pdo);
        $controller->index();
        break;

    case 'detalle_cliente':
        require_once '../src/views/detalle_cliente.php';
        break;

    case 'clientes':
        require_once '../src/views/clientes.php';
        break;

    case 'atrasados':
        require_once '../src/views/atrasados.php';
        break;

    case 'caja':
        require_once '../src/controllers/CajaController.php';
        $controller = new CajaController($pdo);
        $controller->index();
        break;

    // --- NUEVAS RUTAS AÑADIDAS ---
    case 'historial':
        // Esta es la vista que tienes en el Canvas
        require_once '../src/views/historial_creditos.php';
        break;

    case 'detalle_historial':
        // Esta es la vista para el botón "Ver Detalle"
        require_once '../src/views/detalle_historial.php';
        break;
    // --- FIN NUEVAS RUTAS ---

    default:
        // Si la vista no existe, mostramos un error 404
        echo '<div class="p-6">
                <div class="bg-red-900 border border-red-700 text-red-100 px-4 py-3 rounded" role="alert">
                    <strong class="font-bold">Error 404:</strong>
                    <span class="block sm:inline">La página solicitada no fue encontrada.</span>
                </div>
              </div>';
        break;
}

// 7. Incluir el Footer
if ($vista_actual === 'login' || $vista_actual === 'registro') {
    require_once '../templates/footer_auth.php';
} elseif (isset($_SESSION['usuario_id'])) {
    require_once '../templates/footer.php';
}
?>