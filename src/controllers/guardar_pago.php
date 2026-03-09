<?php
session_start();
require_once '../../config/database.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../../public/index.php?vista=login');
    exit;
}

// Verificar que se envíen datos por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- 1. OBTENER DATOS DEL FORMULARIO ---
    $prestamo_id = (int)$_POST['prestamo_id'];
    $usuario_id = (int)$_POST['usuario_id']; // El usuario que cobra
    $monto_pagado_total = (float)$_POST['monto_pago'];
    $fecha_pago = date('Y-m-d H:i:s'); // Fecha y hora actual

    // Validación básica
    if (empty($prestamo_id) || empty($usuario_id) || empty($monto_pagado_total) || $monto_pagado_total <= 0) {
        $_SESSION['mensaje'] = "Error: Datos de pago inválidos o monto incorrecto.";
        $_SESSION['mensaje_tipo'] = 'error';
        header('Location: ../../public/index.php?vista=clientes');
        exit;
    }

    // --- 2. INICIAR TRANSACCIÓN ---
    // Asegura que todas las operaciones (guardar pago y actualizar cuotas) se hagan
    // o no se haga ninguna si hay un error.
    try {
        $pdo->beginTransaction();

        // --- 3. REGISTRAR EL PAGO EN LA CAJA (TABLA 'pagos') ---
        // Esto cumple tu Punto 5 (Historial de caja)
        $stmt_pago = $pdo->prepare("INSERT INTO pagos (prestamo_id, usuario_id, monto, fecha_pago) VALUES (?, ?, ?, ?)");
        $stmt_pago->execute([$prestamo_id, $usuario_id, $monto_pagado_total, $fecha_pago]);
        
        // --- 4. LÓGICA DE APLICACIÓN DE PAGO A CUOTAS (Punto 3) ---
        
        // Seleccionamos todas las cuotas que tengan saldo pendiente,
        // ordenadas por la más antigua primero (FIFO).
        $stmt_cuotas = $pdo->prepare(
            "SELECT * FROM cuotas 
             WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada') 
             ORDER BY fecha_vencimiento ASC, numero_cuota ASC"
        );
        $stmt_cuotas->execute([$prestamo_id]);
        $cuotas_pendientes = $stmt_cuotas->fetchAll();

        $monto_restante_a_aplicar = $monto_pagado_total;

        foreach ($cuotas_pendientes as $cuota) {
            if ($monto_restante_a_aplicar <= 0) {
                break; // Ya aplicamos todo el monto
            }

            $saldo_actual_cuota = (float)$cuota['saldo_pendiente'];
            $cuota_id = $cuota['id'];

            if ($monto_restante_a_aplicar >= $saldo_actual_cuota) {
                // El pago cubre esta cuota (o es exacto)
                $monto_a_aplicar_en_cuota = $saldo_actual_cuota;
                
                $nuevo_saldo_pendiente = 0;
                $nuevo_monto_pagado = (float)$cuota['monto_pagado'] + $monto_a_aplicar_en_cuota;
                $nuevo_estado = 'pagada';

                // Restamos lo aplicado del monto total
                $monto_restante_a_aplicar -= $monto_a_aplicar_en_cuota;

            } else {
                // El pago NO cubre esta cuota (Pago Parcial)
                $monto_a_aplicar_en_cuota = $monto_restante_a_aplicar;

                $nuevo_saldo_pendiente = $saldo_actual_cuota - $monto_a_aplicar_en_cuota;
                $nuevo_monto_pagado = (float)$cuota['monto_pagado'] + $monto_a_aplicar_en_cuota;
                $nuevo_estado = 'parcial'; // Queda en estado parcial

                // Ya no queda más monto por aplicar
                $monto_restante_a_aplicar = 0;
            }

            // Actualizamos la cuota en la BD
            $stmt_update_cuota = $pdo->prepare(
                "UPDATE cuotas 
                 SET monto_pagado = ?, saldo_pendiente = ?, estado = ? 
                 WHERE id = ?"
            );
            $stmt_update_cuota->execute([$nuevo_monto_pagado, $nuevo_saldo_pendiente, $nuevo_estado, $cuota_id]);
        }

        // --- 5. (Opcional) MARCAR PRÉSTAMO COMO 'pagado' ---
        // Si ya no quedan cuotas pendientes, actualizamos el préstamo
        $stmt_check_final = $pdo->prepare("SELECT COUNT(*) FROM cuotas WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada')");
        $stmt_check_final->execute([$prestamo_id]);
        if ($stmt_check_final->fetchColumn() == 0) {
            $pdo->prepare("UPDATE prestamos SET estado = 'pagado' WHERE id = ?")->execute([$prestamo_id]);
        }
        
        // --- 6. CONFIRMAR TRANSACCIÓN ---
        $pdo->commit();
        
        $_SESSION['mensaje'] = "¡Pago de $".number_format($monto_pagado_total, 2)." registrado con éxito!";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        // --- 7. REVERTIR TRANSACCIÓN SI ALGO FALLÓ ---
        $pdo->rollBack();
        
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al guardar el pago:  Intente nuevamente.";
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // Redirigir de vuelta a la lista de clientes
    header('Location: ../../public/index.php?vista=clientes');
    exit;

} else {
    // Redirigir si no es POST
    header('Location: ../../public/index.php?vista=clientes');
    exit;
}
?>
