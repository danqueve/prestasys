<?php
session_start();
require_once '../../config/database.php';

// Seguridad: Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_credito'])) {
    
    // --- 1. OBTENER DATOS DEL CRÉDITO (CON LÓGICA DE CAPITAL) ---
    $prestamo_id = (int)$_POST['prestamo_id'];
    $monto_capital = (float)$_POST['monto_capital']; // Dinero real (Ej: 100)
    $cantidad_cuotas = (int)$_POST['cantidad_cuotas'];
    $monto_cuota = (float)$_POST['monto_cuota'];     // Valor cuota (Ej: 15)
    
    // Calculamos el total a devolver (Ej: 10 * 15 = 150)
    $monto_total_a_devolver = $monto_cuota * $cantidad_cuotas;

    $frecuencia = $_POST['frecuencia'];
    $fecha_inicio_str = $_POST['fecha_inicio'];
    $usuario_id = (int)$_SESSION['usuario_id'];

    $dia_pago_semanal = ($frecuencia == 'semanal') ? (int)$_POST['dia_pago_semanal'] : null;
    $dia_vencimiento_mensual = ($frecuencia == 'mensual') ? (int)$_POST['dia_vencimiento_mensual'] : null;

    // Validaciones
    if (empty($prestamo_id) || $monto_capital <= 0 || $cantidad_cuotas <= 0 || $monto_cuota <= 0) {
        $_SESSION['mensaje'] = "Error: Faltan datos obligatorios para actualizar el crédito.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
        exit;
    }

    try {
        // --- INICIAR TRANSACCIÓN ---
        $pdo->beginTransaction();

        // --- 2. ACTUALIZAR EL PRÉSTAMO PRINCIPAL ---
        $stmt_update = $pdo->prepare("
            UPDATE prestamos SET
                monto_capital = ?,
                monto_total = ?,
                monto_cuota = ?,
                cantidad_cuotas = ?,
                frecuencia = ?,
                dia_pago_semanal = ?,
                dia_vencimiento_mensual = ?,
                fecha_inicio = ?
            WHERE id = ?
        ");
        $stmt_update->execute([
            $monto_capital,
            $monto_total_a_devolver,
            $monto_cuota,
            $cantidad_cuotas,
            $frecuencia,
            $dia_pago_semanal,
            $dia_vencimiento_mensual,
            $fecha_inicio_str,
            $prestamo_id
        ]);

        // --- 3. ACTUALIZAR CAJA ---
        // Borramos el egreso de caja ANTERIOR asociado a este préstamo
        $stmt_delete_caja = $pdo->prepare("DELETE FROM movimientos_caja WHERE prestamo_id = ? AND concepto LIKE 'Nuevo Préstamo:%'");
        $stmt_delete_caja->execute([$prestamo_id]);

        // Creamos el NUEVO egreso de caja con el monto_capital actualizado
        $stmt_cliente = $pdo->prepare("SELECT c.nombre, c.apellido FROM clientes c JOIN prestamos p ON c.id = p.cliente_id WHERE p.id = ?");
        $stmt_cliente->execute([$prestamo_id]);
        $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
        $concepto_caja = "Nuevo Préstamo: " . $cliente['apellido'] . ', ' . $cliente['nombre'];

        $stmt_caja = $pdo->prepare(
            "INSERT INTO movimientos_caja (fecha, tipo_movimiento, concepto, monto, usuario_id, prestamo_id) 
             VALUES (NOW(), 'egreso', ?, ?, ?, ?)"
        );
        $stmt_caja->execute([
            $concepto_caja,
            $monto_capital, // El nuevo capital
            $usuario_id,
            $prestamo_id
        ]);

        // --- 4. REGENERAR CRONOGRAMA ---
        // (Advertencia: Esto borra todos los pagos anteriores de este préstamo)

        // Borrar pagos anteriores
        $stmt_delete_pagos = $pdo->prepare("DELETE FROM pagos WHERE prestamo_id = ?");
        $stmt_delete_pagos->execute([$prestamo_id]);
        
        // Borrar cuotas anteriores
        $stmt_delete_cuotas = $pdo->prepare("DELETE FROM cuotas WHERE prestamo_id = ?");
        $stmt_delete_cuotas->execute([$prestamo_id]);

        // Generar nuevas cuotas
        $fecha_actual = new DateTime($fecha_inicio_str);
        
        for ($i = 1; $i <= $cantidad_cuotas; $i++) {
            
            if ($frecuencia == 'diario') {
                if ($i > 1) {
                    $fecha_actual->modify('+1 day');
                    if ($fecha_actual->format('N') == 7) { // Omitir Domingo
                        $fecha_actual->modify('+1 day');
                    }
                }
                $fecha_vencimiento = clone $fecha_actual;

            } elseif ($frecuencia == 'semanal') {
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

            } elseif ($frecuencia == 'mensual') {
                $fecha_vencimiento = new DateTime($fecha_inicio_str);
                $fecha_vencimiento->modify("+$i months");
                $fecha_vencimiento->setDate(
                    (int)$fecha_vencimiento->format('Y'), 
                    (int)$fecha_vencimiento->format('m'), 
                    $dia_vencimiento_mensual
                );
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

        // --- 5. COMMIT ---
        $pdo->commit();

        $_SESSION['mensaje'] = "Crédito actualizado y cronograma regenerado con éxito. La caja ha sido ajustada.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        // Revertir en caso de error
        $pdo->rollBack();
        $_SESSION['mensaje'] = "Error al actualizar el crédito: " . $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // Redirigir de vuelta a la página de detalle
    header("Location: ../../public/index.php?vista=detalle_cliente&prestamo_id=$prestamo_id");
    exit;

} else {
    // Si no es el formulario correcto, redirigir
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>