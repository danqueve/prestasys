<?php
session_start();
require_once '../../config/database.php';

// Seguridad: Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

// 1. Verificar que los datos se envían por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 2. Obtener datos del formulario
    $tipo_movimiento = $_POST['tipo_movimiento'];
    $concepto = $_POST['concepto'];
    $monto = (float)$_POST['monto'];
    $usuario_id = (int)$_SESSION['usuario_id'];

    // 3. Validaciones
    if (empty($concepto) || empty($monto) || !in_array($tipo_movimiento, ['ingreso', 'egreso'])) {
        $_SESSION['mensaje'] = "Error: Faltan datos o el tipo de movimiento es incorrecto.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=caja");
        exit;
    }

    if ($monto <= 0) {
        $_SESSION['mensaje'] = "Error: El monto debe ser un número positivo.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=caja");
        exit;
    }

    // 4. Insertar en la base de datos
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO movimientos_caja (fecha, tipo_movimiento, concepto, monto, usuario_id) 
             VALUES (NOW(), ?, ?, ?, ?)"
        );
        
        $stmt->execute([
            $tipo_movimiento,
            $concepto,
            $monto,
            $usuario_id
        ]);

        $_SESSION['mensaje'] = "Movimiento manual registrado con éxito.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        $_SESSION['mensaje'] = "Error al registrar el movimiento: ". $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // 5. Redirigir de vuelta a la caja
    header("Location: ../../public/index.php?vista=caja");
    exit;

} else {
    // Si no es POST, redirigir
    header("Location: ../../public/index.php?vista=caja");
    exit;
}
?>