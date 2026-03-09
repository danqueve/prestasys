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
    
    // 1. Obtener todos los datos del formulario (SIN ZONA)
    $prestamo_id = (int)$_POST['prestamo_id'];
    // $zona = $_POST['zona']; // ELIMINADO
    $frecuencia = $_POST['frecuencia'];
    $dia_pago_semanal = ($frecuencia == 'semanal') ? (int)$_POST['dia_pago_semanal'] : null;
    $fecha_inicio_str = $_POST['fecha_inicio'];
    $cantidad_cuotas = (int)$_POST['cantidad_cuotas'];
    $monto_cuota = (float)$_POST['monto_cuota'];

    // Validaciones
    if (empty($prestamo_id) || empty($frecuencia) || empty($fecha_inicio_str) || $cantidad_cuotas <= 0 || $monto_cuota <= 0) {
        $_SESSION['mensaje'] = "Error: Faltan datos obligatorios para actualizar el crédito.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
        exit;
    }

    try {
        // Iniciar Transacción
        $pdo->beginTransaction();

        // 2. Actualizar el préstamo principal (SIN ZONA)
        $stmt_update = $pdo->prepare("
            UPDATE prestamos SET
                frecuencia = ?,
                dia_pago_semanal = ?,
                fecha_inicio = ?,
                cantidad_cuotas = ?,
                monto_cuota = ?
            WHERE id = ?
        ");
        $stmt_update->execute([
            $frecuencia,
            $dia_pago_semanal,
            $fecha_inicio_str,
            $cantidad_cuotas,
            $monto_cuota,
            $prestamo_id
        ]);

        // 3. Borrar pagos existentes de este préstamo (¡IMPORTANTE!)
        // Al regenerar cuotas, los pagos viejos no coincidirán.
        // La advertencia en el botón dice que se borrarán.
        $stmt_delete_pagos = $pdo->prepare("DELETE FROM pagos WHERE prestamo_id = ?");
        $stmt_delete_pagos->execute([$prestamo_id]);
        
        // 4. Borrar el cronograma de cuotas anterior
        $stmt_delete_cuotas = $pdo->prepare("DELETE FROM cuotas WHERE prestamo_id = ?");
        $stmt_delete_cuotas->execute([$prestamo_id]);

        // 5. Regenerar el nuevo cronograma de cuotas
        $fecha_actual = new DateTime($fecha_inicio_str);
        
        for ($i = 1; $i <= $cantidad_cuotas; $i++) {
            $fecha_vencimiento = clone $fecha_actual;

            if ($frecuencia == 'semanal') {
                if ($i == 1) {
                    $dia_semana_inicio = (int)$fecha_actual->format('N'); 
                    if ($dia_semana_inicio < $dia_pago_semanal) {
                        $dias_a_sumar = $dia_pago_semanal - $dia_semana_inicio;
                    } else {
                        $dias_a_sumar = (7 - $dia_semana_inicio) + $dia_pago_semanal;
                    }
                    $fecha_actual->modify("+$dias_a_sumar days");
                } else {
                    $fecha_actual->modify('+7 days');
                }
                $fecha_vencimiento = clone $fecha_actual;
            } 
            elseif ($frecuencia == 'quincenal') {
                if ($i > 1) $fecha_actual->modify('+15 days');
                $fecha_vencimiento = clone $fecha_actual;
            } 
            elseif ($frecuencia == 'mensual') {
                if ($i > 1) $fecha_actual->modify('+1 month');
                $fecha_vencimiento = clone $fecha_actual;
            }

            // Insertar la nueva cuota
            $stmt_cuota = $pdo->prepare(
                "INSERT INTO cuotas (prestamo_id, numero_cuota, fecha_vencimiento, monto_esperado, saldo_pendiente, estado) 
                 VALUES (?, ?, ?, ?, ?, 'pendiente')"
            );
            $stmt_cuota->execute([
                $prestamo_id,
                $i,
                $fecha_vencimiento->format('Y-m-d'),
                $monto_cuota,
                $monto_cuota
            ]);
        }

        // 6. Comprometer (guardar) la transacción
        $pdo->commit();

        $_SESSION['mensaje'] = "Crédito actualizado y cronograma regenerado con éxito. Se eliminaron los pagos anteriores.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        // Revertir en caso de error
        $pdo->rollBack();
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al actualizar el crédito:  Intente nuevamente.";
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

