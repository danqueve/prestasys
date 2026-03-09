<?php
// 1. Iniciar sesión siempre primero
session_start();

// 2. Incluir la conexión y helpers
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../helpers.php';

// 3. Verificar que se envíe por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validar CSRF
    try {
        validate_csrf_token($_POST['csrf_token'] ?? '');
    } catch (Exception $e) {
        $_SESSION['mensaje'] = "Error de Seguridad: Sesión Inválida.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=login");
        exit;
    }

    $usuario = $_POST['nombre_usuario'];
    $password = $_POST['password'];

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

            // ¡Éxito! Guardamos los datos del usuario en la sesión
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre_usuario'] = $user['nombre_usuario'];

            // 6. Redirigir al "dashboard" o página principal
            header("Location: ../../public/index.php?vista=dashboard");
            exit;

        } else {
            // Error de autenticación
            $_SESSION['mensaje'] = "Usuario o contraseña incorrectos.";
            $_SESSION['mensaje_tipo'] = 'error';
            header("Location: ../../public/index.php?vista=login");
            exit;
        }

    } catch (PDOException $e) {
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error en el login:  Intente nuevamente.";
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