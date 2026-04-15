<?php
// 1. Iniciar sesión siempre primero
session_start();

// 2. Incluir la conexión
require_once '../../config/database.php';

// 3. Verificar que se envíe por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- VALIDACIÓN CSRF ---
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) 
        || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['mensaje'] = "Error de seguridad. Recargá la página e intentá de nuevo.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=login");
        exit;
    }

    // --- RATE LIMITING (máx. 5 intentos en 15 min) ---
    $max_intentos = 5;
    $bloqueo_segundos = 900; // 15 minutos

    if (!isset($_SESSION['login_intentos'])) {
        $_SESSION['login_intentos'] = 0;
        $_SESSION['login_primer_intento'] = time();
    }

    // Resetear si ya pasaron los 15 minutos
    if (isset($_SESSION['login_primer_intento']) && (time() - $_SESSION['login_primer_intento']) > $bloqueo_segundos) {
        $_SESSION['login_intentos'] = 0;
        $_SESSION['login_primer_intento'] = time();
        unset($_SESSION['login_bloqueo']);
    }

    // Verificar si está bloqueado
    if (isset($_SESSION['login_bloqueo']) && time() < $_SESSION['login_bloqueo']) {
        $_SESSION['mensaje'] = "Demasiados intentos fallidos. Esperá " . ceil(($_SESSION['login_bloqueo'] - time()) / 60) . " minutos.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=login");
        exit;
    }

    // --- SANITIZACIÓN ---
    $usuario = trim(htmlspecialchars($_POST['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8'));
    $password = $_POST['password'] ?? '';

    if (empty($usuario) || empty($password)) {
        $_SESSION['mensaje'] = "Usuario y contraseña son obligatorios.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=login");
        exit;
    }

    try {
        // 4. Buscar al usuario en la BD
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE nombre_usuario = ?");
        $stmt->execute([$usuario]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 5. Verificar si el usuario existe Y si la contraseña es correcta
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // Limpiar rate limiting
            unset($_SESSION['login_intentos'], $_SESSION['login_primer_intento'], $_SESSION['login_bloqueo']);

            // Regenerar session ID (previene session fixation)
            session_regenerate_id(true);

            // Guardar datos del usuario en la sesión
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
            
            // Regenerar token CSRF
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            // 6. Redirigir al dashboard
            header("Location: ../../public/index.php?vista=dashboard");
            exit;
            
        } else {
            // Incrementar intentos fallidos
            $_SESSION['login_intentos']++;
            
            if ($_SESSION['login_intentos'] >= $max_intentos) {
                $_SESSION['login_bloqueo'] = time() + $bloqueo_segundos;
                $_SESSION['mensaje'] = "Demasiados intentos fallidos. Tu cuenta fue bloqueada temporalmente por 15 minutos.";
            } else {
                $restantes = $max_intentos - $_SESSION['login_intentos'];
                $_SESSION['mensaje'] = "Usuario o contraseña incorrectos. Intentos restantes: {$restantes}";
            }
            $_SESSION['mensaje_tipo'] = 'error';
            header("Location: ../../public/index.php?vista=login");
            exit;
        }

    } catch (PDOException $e) {
        $_SESSION['mensaje'] = "Error en el sistema. Intentá más tarde.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=login");
        exit;
    }

} else {
    // Redirigir si no es POST
    header("Location: ../../public/index.php?vista=login");
    exit;
}
?>