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
    $prestamo_id = (int)$_POST['prestamo_id'];
    $monto_pagado = (float)$_POST['monto_pago'];
    $usuario_id = (int)$_SESSION['usuario_id'];
    
    // Fecha de abono: usar la enviada o la actual como fallback
    $fecha_pago_input = $_POST['fecha_pago'] ?? date('Y-m-d');
    // Validar formato de fecha
    $fecha_valida = DateTime::createFromFormat('Y-m-d', $fecha_pago_input);
    if (!$fecha_valida) {
        $fecha_pago_input = date('Y-m-d');
    }
    // Agregar hora actual a la fecha del abono
    $fecha_pago = $fecha_pago_input . ' ' . date('H:i:s');

    // Validaciones
    if (empty($prestamo_id) || $monto_pagado <= 0) {
        $_SESSION['mensaje'] = "Error: Faltan datos o el monto es incorrecto.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=clientes");
        exit;
    }

    try {
        // --- INICIAR TRANSACCIÓN ---
        // Esto asegura que ambas tablas (pagos y caja) se actualicen juntas, o ninguna.
        $pdo->beginTransaction();

        // 2. Insertar en la tabla 'pagos' (para el historial del cliente)
        $stmt_pago = $pdo->prepare(
            "INSERT INTO pagos (prestamo_id, usuario_id, monto, fecha_pago) 
             VALUES (?, ?, ?, ?)"
        );
        $stmt_pago->execute([$prestamo_id, $usuario_id, $monto_pagado, $fecha_pago]);
        
        // Obtenemos el ID del pago que acabamos de insertar
        $pago_id = $pdo->lastInsertId();

        // --- 3. NUEVA LÓGICA DE CAJA ---
        // Registrar este pago como un "INGRESO" en la caja
        
        // Primero, obtenemos el nombre del cliente para el concepto
        $stmt_cliente = $pdo->prepare("
            SELECT c.nombre, c.apellido 
            FROM clientes c
            JOIN prestamos p ON c.id = p.cliente_id
            WHERE p.id = ?
        ");
        $stmt_cliente->execute([$prestamo_id]);
        $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
        
        $concepto_caja = "Pago de cuota de: " . $cliente['apellido'] . ', ' . $cliente['nombre'];

        // Insertar en 'movimientos_caja'
        $stmt_caja = $pdo->prepare(
            "INSERT INTO movimientos_caja (fecha, tipo_movimiento, concepto, monto, usuario_id, prestamo_id, pago_id) 
             VALUES (?, 'ingreso', ?, ?, ?, ?, ?)"
        );
        $stmt_caja->execute([
            $fecha_pago,
            $concepto_caja,
            $monto_pagado,
            $usuario_id,
            $prestamo_id,
            $pago_id // Vinculamos este movimiento al pago específico
        ]);
        // --- FIN LÓGICA DE CAJA ---


        // 4. Lógica de aplicación de pago a cuotas (sin cambios)
        $monto_restante = $monto_pagado;
        
        // Buscar cuotas pendientes o parciales, ordenadas
        $stmt_cuotas = $pdo->prepare(
            "SELECT * FROM cuotas 
             WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada') 
             ORDER BY fecha_vencimiento ASC, numero_cuota ASC"
        );
        $stmt_cuotas->execute([$prestamo_id]);

        while ($cuota = $stmt_cuotas->fetch(PDO::FETCH_ASSOC)) {
            if ($monto_restante <= 0) {
                break; // Ya no hay más dinero que aplicar
            }

            $saldo_cuota = $cuota['saldo_pendiente'];

            if ($monto_restante >= $saldo_cuota) {
                // El pago cubre la cuota
                $monto_a_aplicar = $saldo_cuota;
                $nuevo_saldo = 0;
                $nuevo_estado = 'pagada';
            } else {
                // El pago es parcial
                $monto_a_aplicar = $monto_restante;
                $nuevo_saldo = $saldo_cuota - $monto_restante;
                $nuevo_estado = 'parcial';
            }

            // Actualizar la cuota
            $stmt_update = $pdo->prepare(
                "UPDATE cuotas 
                 SET monto_pagado = monto_pagado + ?, saldo_pendiente = ?, estado = ? 
                 WHERE id = ?"
            );
            $stmt_update->execute([$monto_a_aplicar, $nuevo_saldo, $nuevo_estado, $cuota['id']]);

            $monto_restante -= $monto_a_aplicar;
        }
        
        // 5. Verificar si el préstamo está completamente pagado
        $stmt_check = $pdo->prepare(
            "SELECT COUNT(*) FROM cuotas 
             WHERE prestamo_id = ? AND estado IN ('pendiente', 'parcial', 'atrasada')"
        );
        $stmt_check->execute([$prestamo_id]);
        if ((int)$stmt_check->fetchColumn() == 0) {
            // No quedan cuotas pendientes, marcar préstamo como 'pagado'
            $stmt_pay_prestamo = $pdo->prepare("UPDATE prestamos SET estado = 'pagado' WHERE id = ?");
            $stmt_pay_prestamo->execute([$prestamo_id]);
        }
        
        // --- COMMIT DE LA TRANSACCIÓN ---
        $pdo->commit();

        $_SESSION['mensaje'] = "Pago registrado con éxito. Se actualizó la caja.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        // Si algo falla, revertir todo
        $pdo->rollBack();
        $_SESSION['mensaje'] = "Error al registrar el pago: " . $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // 6. Redirigir
    header("Location: ../../public/index.php?vista=clientes");
    exit;

} else {
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>