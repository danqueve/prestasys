<?php
session_start();
require_once '../../config/database.php';

// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Obtener datos
    $cliente_id = (int)$_POST['cliente_id'];
    $prestamo_id = (int)$_POST['prestamo_id']; // Para la redirección
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $dni = $_POST['dni'];
    $telefono = $_POST['telefono'];
    $direccion = $_POST['direccion'];
    $localidad = $_POST['localidad'];

    // Validaciones
    if (empty($cliente_id) || empty($prestamo_id) || empty($nombre) || empty($apellido) || empty($dni)) {
        $_SESSION['mensaje'] = "Error: Faltan datos obligatorios (Nombre, Apellido, DNI).";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
        exit;
    }

    try {
        // 2. Actualizar la tabla 'clientes'
        $stmt = $pdo->prepare("
            UPDATE clientes SET
                nombre = ?,
                apellido = ?,
                dni = ?,
                telefono = ?,
                direccion = ?,
                localidad = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $nombre,
            $apellido,
            $dni,
            $telefono,
            $direccion,
            $localidad,
            $cliente_id
        ]);

        $_SESSION['mensaje'] = "Datos del cliente actualizados con éxito.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al actualizar el cliente:  Intente nuevamente.";
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // Redirigir de vuelta a la página de detalle
    header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
    exit;

} else {
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>

