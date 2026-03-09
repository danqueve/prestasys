<?php
// 1. Iniciar sesión para poder guardar mensajes
session_start();

// 2. Incluir la conexión a la BD
require_once '../../config/database.php';

// 3. Verificar que los datos se envían por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $usuario = $_POST['nombre_usuario'];
    $password = $_POST['password'];
    $confirmar_password = $_POST['confirmar_password'];

    // 4. Validaciones
    if (empty($usuario) || empty($password) || empty($confirmar_password)) {
        $_SESSION['mensaje'] = "Todos los campos son obligatorios.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=registro");
        exit;
    }

    if ($password !== $confirmar_password) {
        $_SESSION['mensaje'] = "Las contraseñas no coinciden.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=registro");
        exit;
    }

    // 5. Verificar si el usuario ya existe (usando PDO)
    try {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE nombre_usuario = ?");
        $stmt_check->execute([$usuario]);
        
        if ($stmt_check->fetchColumn() > 0) {
            $_SESSION['mensaje'] = "El nombre de usuario ya está en uso.";
            $_SESSION['mensaje_tipo'] = 'error';
            header("Location: ../../public/index.php?vista=registro");
            exit;
        }

        // 6. Encriptar (Hashear) la contraseña
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // 7. Insertar el nuevo usuario en la BD
        $stmt_insert = $pdo->prepare("INSERT INTO usuarios (nombre_usuario, password_hash) VALUES (?, ?)");
        
        if ($stmt_insert->execute([$usuario, $password_hash])) {
            // Éxito
            $_SESSION['mensaje'] = "¡Usuario registrado con éxito! Por favor, inicia sesión.";
            $_SESSION['mensaje_tipo'] = 'success';
            header("Location: ../../public/index.php?vista=login");
            exit;
        }

    } catch (PDOException $e) {
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al registrar:  Intente nuevamente.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=registro");
        exit;
    }

} else {
    // Si alguien intenta acceder a este archivo directamente
    header("Location: ../../public/index.php?vista=registro");
    exit;
}
?>