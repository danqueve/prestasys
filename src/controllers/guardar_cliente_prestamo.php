<?php
session_start();
require_once '../../config/database.php';

// Seguridad: Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

$usuario_id = (int)$_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Recibir datos del formulario
    $cliente_id_existente = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $dni = $_POST['dni'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $localidad = $_POST['localidad'] ?? '';

    $monto_capital = !empty($_POST['monto_capital']) ? (float)$_POST['monto_capital'] : 0;
    $cantidad_cuotas = !empty($_POST['cantidad_cuotas']) ? (int)$_POST['cantidad_cuotas'] : 0;
    $monto_cuota = !empty($_POST['monto_cuota']) ? (float)$_POST['monto_cuota'] : 0;
    
    // Calcular total
    $monto_total = !empty($_POST['monto_total']) ? (float)$_POST['monto_total'] : ($cantidad_cuotas * $monto_cuota);
    
    $frecuencia = $_POST['frecuencia'] ?? 'semanal';
    $dia_pago_semanal = !empty($_POST['dia_pago_semanal']) ? (int)$_POST['dia_pago_semanal'] : null;
    $dia_vencimiento_mensual = !empty($_POST['dia_vencimiento_mensual']) ? (int)$_POST['dia_vencimiento_mensual'] : null;
    $fecha_inicio = $_POST['fecha_inicio'] ?? date('Y-m-d');

    try {
        if (!isset($pdo)) {
            throw new Exception("Error de conexión: Variable \$pdo no definida.");
        }

        $pdo->beginTransaction();

        // Gestión del Cliente
        if ($cliente_id_existente) {
            $stmt_cli = $pdo->prepare("UPDATE clientes SET nombre=?, apellido=?, dni=?, telefono=?, direccion=?, localidad=? WHERE id=?");
            $stmt_cli->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad, $cliente_id_existente]);
            $cliente_id = $cliente_id_existente;
        } else {
            $stmt_cli = $pdo->prepare("INSERT INTO clientes (nombre, apellido, dni, telefono, direccion, localidad) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_cli->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad]);
            $cliente_id = $pdo->lastInsertId();
        }

        // Insertar Préstamo
        $sql_prestamo = "INSERT INTO prestamos (
            cliente_id, monto_capital, monto_total, monto_cuota, cantidad_cuotas, 
            frecuencia, dia_pago_semanal, dia_vencimiento_mensual, fecha_inicio, estado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')";

        $stmt_prestamo = $pdo->prepare($sql_prestamo);
        $stmt_prestamo->execute([
            $cliente_id, $monto_capital, $monto_total, $monto_cuota, $cantidad_cuotas,
            $frecuencia, $dia_pago_semanal, $dia_vencimiento_mensual, $fecha_inicio
        ]);
        
        $prestamo_id = $pdo->lastInsertId();

        // Generar Cuotas
        $fecha_vencimiento = new DateTime($fecha_inicio);
        
        for ($i = 1; $i <= $cantidad_cuotas; $i++) {
            // Calcular fecha siguiente si no es la primera cuota o según lógica de negocio
            if ($i > 1 || $frecuencia != 'diario') { 
                if ($frecuencia === 'diario') $fecha_vencimiento->modify('+1 day');
                elseif ($frecuencia === 'semanal') $fecha_vencimiento->modify('+1 week');
                elseif ($frecuencia === 'quincenal') $fecha_vencimiento->modify('+15 days');
                elseif ($frecuencia === 'mensual') $fecha_vencimiento->modify('+1 month');
            }

            $stmt_cuota = $pdo->prepare("INSERT INTO cuotas (prestamo_id, numero_cuota, fecha_vencimiento, monto_esperado, saldo_pendiente, estado) VALUES (?, ?, ?, ?, ?, 'pendiente')");
            $stmt_cuota->execute([$prestamo_id, $i, $fecha_vencimiento->format('Y-m-d'), $monto_cuota, $monto_cuota]);
        }

        // Registrar Egreso de Caja
        $usuario_id_caja = $_SESSION['usuario_id']; 
        
        $stmt_caja = $pdo->prepare("INSERT INTO movimientos_caja (usuario_id, prestamo_id, tipo_movimiento, monto, concepto, fecha) VALUES (?, ?, 'egreso', ?, ?, NOW())");
        $concepto = "Préstamo entregado: " . $nombre . " " . $apellido;
        $stmt_caja->execute([$usuario_id_caja, $prestamo_id, $monto_capital, $concepto]);

        $pdo->commit();
        
        $_SESSION['mensaje'] = "Préstamo registrado exitosamente.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['mensaje'] = "Error al guardar: " . $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }
 header("Location: ../../public/index.php?vista=clientes");
    exit;

} else {
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>