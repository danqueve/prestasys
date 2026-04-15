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
    // Redirige a la lista de clientes si no hay ID de préstamo
    header("Location: ../../public/index.php?vista=clientes"); 
    exit;
}

$pago_id = (int)$_GET['pago_id'];
$prestamo_id = (int)$_GET['prestamo_id']; // Para redirigir y recalcular

/*
 * Lógica de Recalculo:
 * 1. Eliminar el pago (esto borrará el movimiento de caja asociado gracias a ON DELETE CASCADE).
 * 2. Resetear TODAS las cuotas de este préstamo.
 * 3. Re-aplicar TODOS los pagos restantes en orden.
*/

try {
    $pdo->beginTransaction();

    // --- 1. Eliminar el pago ---
    // La tabla 'movimientos_caja' tiene ON DELETE CASCADE,
    // así que el movimiento de caja se borrará automáticamente.
    $stmt_delete = $pdo->prepare("DELETE FROM pagos WHERE id = ?");
    $stmt_delete->execute([$pago_id]);

    // --- 2. Resetear TODAS las cuotas de este préstamo ---
    // Las ponemos todas como 'pendientes' (o 'atrasadas' si ya vencieron)
    $stmt_reset = $pdo->prepare(
        "UPDATE cuotas 
         SET monto_pagado = 0, saldo_pendiente = monto_esperado, 
         estado = IF(fecha_vencimiento < CURDATE(), 'atrasada', 'pendiente')
         WHERE prestamo_id = ?"
    );
    $stmt_reset->execute([$prestamo_id]);

    // --- 3. Obtener TODOS los pagos restantes de este préstamo ---
    $stmt_pagos = $pdo->prepare("SELECT * FROM pagos WHERE prestamo_id = ? ORDER BY fecha_pago ASC");
    $stmt_pagos->execute([$prestamo_id]);
    $pagos_restantes = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);

    // --- 4. Re-aplicar cada pago restante uno por uno ---
    foreach ($pagos_restantes as $pago) {
        $monto_a_aplicar = $pago['monto'];

        // Obtener cuotas pendientes/parciales/atrasadas
        $stmt_cuotas = $pdo->prepare(
            "SELECT * FROM cuotas 
             WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada') 
             ORDER BY fecha_vencimiento ASC, numero_cuota ASC"
        );
        $stmt_cuotas->execute([$prestamo_id]);

        while ($cuota = $stmt_cuotas->fetch(PDO::FETCH_ASSOC)) {
            if ($monto_a_aplicar <= 0) break; 

            $saldo_actual = $cuota['saldo_pendiente'];
            
            if ($monto_a_aplicar >= $saldo_actual) {
                // El pago cubre la cuota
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

            $monto_a_aplicar -= $monto_aplicado;
        }
    }
    
    // --- 5. Verificar estado del préstamo (si vuelve a estar 'activo') ---
    $stmt_check = $pdo->prepare(
        "SELECT COUNT(*) FROM cuotas 
         WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada')"
    );
    $stmt_check->execute([$prestamo_id]);
    if ((int)$stmt_check->fetchColumn() > 0) {
        // Si quedan cuotas pendientes, asegurarse de que el préstamo esté 'activo'
        $stmt_pay_prestamo = $pdo->prepare("UPDATE prestamos SET estado = 'activo' WHERE id = ?");
        $stmt_pay_prestamo->execute([$prestamo_id]);
    }

    // --- 6. Commit ---
    $pdo->commit();
    $_SESSION['mensaje'] = "Pago eliminado y saldos recalculados con éxito.";
    $_SESSION['mensaje_tipo'] = 'success';

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['mensaje'] = "Error al eliminar el pago: " . $e->getMessage();
    $_SESSION['mensaje_tipo'] = 'error';
}

// Redirigir de vuelta a la página de detalle
header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
exit;
?>