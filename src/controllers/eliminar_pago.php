<?php
session_start();
require_once '../../config/database.php';

// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

if (!isset($_GET['pago_id']) || !isset($_GET['prestamo_id'])) {
    $_SESSION['mensaje'] = "Datos insuficientes para eliminar el pago.";
    $_SESSION['mensaje_tipo'] = 'error';
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}

$pago_id = (int)$_GET['pago_id'];
$prestamo_id = (int)$_GET['prestamo_id']; // Para redirigir

/*
 * NOTA IMPORTANTE:
 * Eliminar un pago es una operación COMPLEJA. No solo es borrar el registro,
 * sino que se debe "revertir" la aplicación de ese pago en las cuotas.
 * La forma más segura de hacerlo es RECALCULAR TODO el estado de cuenta.
*/

try {
    $pdo->beginTransaction();

    // 1. Borrar el pago
    $stmt_delete = $pdo->prepare("DELETE FROM pagos WHERE id = ?");
    $stmt_delete->execute([$pago_id]);

    // 2. Resetear TODAS las cuotas de este préstamo a su estado original
    $stmt_reset = $pdo->prepare(
        "UPDATE cuotas 
         SET monto_pagado = 0, saldo_pendiente = monto_esperado, estado = 'pendiente'
         WHERE prestamo_id = ?"
    );
    $stmt_reset->execute([$prestamo_id]);

    // 3. Obtener TODOS los pagos restantes de este préstamo
    $stmt_pagos = $pdo->prepare("SELECT * FROM pagos WHERE prestamo_id = ? ORDER BY fecha_pago ASC");
    $stmt_pagos->execute([$prestamo_id]);
    $pagos_restantes = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);

    // 4. Re-aplicar cada pago restante uno por uno
    // (Esta es la misma lógica de 'guardar_pago.php' en un bucle)
    foreach ($pagos_restantes as $pago) {
        $monto_a_aplicar = $pago['monto'];

        // Obtener cuotas pendientes/parciales
        $stmt_cuotas = $pdo->prepare(
            "SELECT * FROM cuotas 
             WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada') 
             ORDER BY fecha_vencimiento ASC"
        );
        $stmt_cuotas->execute([$prestamo_id]);

        while ($cuota = $stmt_cuotas->fetch(PDO::FETCH_ASSOC)) {
            if ($monto_a_aplicar <= 0) break; // No hay más dinero que aplicar

            $saldo_actual = $cuota['saldo_pendiente'];
            
            if ($monto_a_aplicar >= $saldo_actual) {
                // El pago cubre la cuota (o es exacto)
                $monto_aplicado = $saldo_actual;
                $nuevo_saldo = 0;
                $nuevo_estado = 'pagada';
            } else {
                // El pago es parcial
                $monto_aplicado = $monto_a_aplicar;
                $nuevo_saldo = $saldo_actual - $monto_a_aplicar;
                $nuevo_estado = 'parcial';
            }

            // Actualizar la cuota
            $stmt_update_cuota = $pdo->prepare(
                "UPDATE cuotas 
                 SET monto_pagado = monto_pagado + ?, saldo_pendiente = ?, estado = ?
                 WHERE id = ?"
            );
            $stmt_update_cuota->execute([$monto_aplicado, $nuevo_saldo, $nuevo_estado, $cuota['id']]);

            // Reducir el monto a aplicar
            $monto_a_aplicar -= $monto_aplicado;
        }
    }

    $pdo->commit();
    $_SESSION['mensaje'] = "Pago eliminado y saldos recalculados con éxito.";
    $_SESSION['mensaje_tipo'] = 'success';

} catch (Exception $e) {
    $pdo->rollBack();
    error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al eliminar el pago:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
}

// Redirigir de vuelta
header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
exit;
?>
