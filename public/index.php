<?php
// 1. Iniciar la sesión
session_start();

// 2. Lógica de "solo lógica" (Logout)
// (Esto previene el error 'headers already sent')
if (isset($_GET['vista']) && $_GET['vista'] == 'logout') {
    require_once '../src/views/logout.php'; // Carga solo la lógica y sale
    exit;
}

// 3. Incluir el archivo de conexión
require_once '../config/database.php';

// 4. Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 5. Lógica de enrutamiento
$vista = $_GET['vista'] ?? 'login';

// 6. Vistas que usan layout fullscreen (sin navbar)
$vistas_auth = ['login', 'registro'];

if (in_array($vista, $vistas_auth)) {
    // Layout fullscreen para login/registro
    require_once '../src/views/' . ($vista === 'registro' ? 'registro_usuario' : 'login') . '.php';
} else {
    // Layout normal con header y footer
    require_once '../templates/header.php';

    switch ($vista) {
        case 'dashboard':
            require_once '../src/views/dashboard.php';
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
            require_once '../src/views/caja.php';
            break;
        
        case 'historial':
            require_once '../src/views/historial_creditos.php';
            break;

        case 'detalle_historial':
            require_once '../src/views/detalle_historial.php';
            break;

        default:
            echo '<div class="p-6">
                    <div class="bg-red-900 border border-red-700 text-red-100 px-4 py-3 rounded" role="alert">
                        <strong class="font-bold">Error 404:</strong>
                        <span class="block sm:inline">La página solicitada no fue encontrada.</span>
                    </div>
                  </div>';
            break;
    }

    require_once '../templates/footer.php';
}
?>
