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

    // --- 1. CAPTURAR DATOS PERSONALES ---
    $cliente_id = $_POST['cliente_id'] ?? null; // ID del cliente (si es renovación)
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $dni = $_POST['dni'];
    $telefono = $_POST['telefono'];
    $direccion = $_POST['direccion'];
    $localidad = $_POST['localidad'];

    // --- 2. CAPTURAR DATOS DEL CRÉDITO ---
    // $monto_total = (float)$_POST['monto_total']; // <-- ELIMINADO
    $cantidad_cuotas = (int)$_POST['cantidad_cuotas'];
    $monto_cuota = (float)$_POST['monto_cuota'];
    $frecuencia = $_POST['frecuencia'];
    $dia_pago_semanal = ($frecuencia == 'semanal') ? (int)$_POST['dia_pago_semanal'] : null;
    $fecha_inicio_str = $_POST['fecha_inicio'];
    
    // --- NUEVO: CALCULAR MONTO TOTAL ---
    $monto_total = $cantidad_cuotas * $monto_cuota;

    // Validaciones
    // (Actualizada: $monto_total ya está calculado)
    if (empty($nombre) || empty($apellido) || empty($dni) || $monto_total <= 0 || $cantidad_cuotas <= 0 || $monto_cuota <= 0 || empty($fecha_inicio_str)) {
        $_SESSION['mensaje'] = "Error: Faltan datos obligatorios del cliente o del crédito (o los montos son cero).";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=clientes");
        exit;
    }
    if ($frecuencia == 'semanal' && empty($dia_pago_semanal)) {
        $_SESSION['mensaje'] = "Error: Debe seleccionar un día de pago para la frecuencia semanal.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=clientes");
        exit;
    }

    try {
        // Iniciar Transacción
        $pdo->beginTransaction();

        // --- 3. LÓGICA DE CLIENTE (NUEVO O EXISTENTE) ---
        if (!empty($cliente_id)) {
            // --- ES UNA RENOVACIÓN (Cliente existente) ---
            $cliente_id = (int)$cliente_id;
            
            // Actualizamos los datos personales (por si se editaron)
            $stmt_update_cliente = $pdo->prepare(
                "UPDATE clientes SET nombre = ?, apellido = ?, dni = ?, telefono = ?, direccion = ?, localidad = ?
                 WHERE id = ?"
            );
            $stmt_update_cliente->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad, $cliente_id]);
            
            $mensaje_exito = "Crédito renovado con éxito.";

        } else {
            // --- ES UN CLIENTE NUEVO ---
            
            // (Opcional) Verificar si el DNI ya existe
            $stmt_check = $pdo->prepare("SELECT id FROM clientes WHERE dni = ?");
            $stmt_check->execute([$dni]);
            if ($stmt_check->fetch()) {
                throw new Exception("Ya existe un cliente con ese DNI. Use la opción de renovar.");
            }

            // Insertar nuevo cliente
            $stmt_cliente = $pdo->prepare(
                "INSERT INTO clientes (nombre, apellido, dni, telefono, direccion, localidad) 
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt_cliente->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad]);
            
            // Obtener el ID del cliente recién creado
            $cliente_id = $pdo->lastInsertId();
            
            $mensaje_exito = "Cliente y préstamo creados con éxito.";
        }
        
        // --- 4. CREAR EL NUEVO PRÉSTAMO ---
        // (Este ID de cliente ahora viene de la lógica de arriba)
        $stmt_prestamo = $pdo->prepare(
            "INSERT INTO prestamos (cliente_id, monto_total, monto_cuota, cantidad_cuotas, frecuencia, dia_pago_semanal, fecha_inicio, estado) 
             VALUES (?, ?, ?, ?, ?, ?, ?, 'activo')"
        );
        $stmt_prestamo->execute([
            $cliente_id,
            $monto_total, // <-- Se usa el $monto_total calculado
            $monto_cuota,
            $cantidad_cuotas,
            $frecuencia,
            $dia_pago_semanal,
            $fecha_inicio_str
        ]);
        
        $prestamo_id = $pdo->lastInsertId(); // ID del nuevo préstamo

        // --- 5. GENERAR EL CRONOGRAMA DE CUOTAS ---
        $fecha_actual = new DateTime($fecha_inicio_str);
        
        for ($i = 1; $i <= $cantidad_cuotas; $i++) {
            $fecha_vencimiento = clone $fecha_actual;

            if ($frecuencia == 'semanal') {
                if ($i == 1) {
                    $dia_semana_inicio = (int)$fecha_actual->format('N'); // 1 (Lunes) a 7 (Domingo)
                    if ($dia_semana_inicio <= $dia_pago_semanal) {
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

            // Insertar la cuota
            $stmt_cuota = $pdo->prepare(
                "INSERT INTO cuotas (prestamo_id, numero_cuota, fecha_vencimiento, monto_esperado, saldo_pendiente, estado) 
                 VALUES (?, ?, ?, ?, ?, 'pendiente')"
            );
            $stmt_cuota->execute([
                $prestamo_id,
                $i,
                $fecha_vencimiento->format('Y-m-d'),
                $monto_cuota,
                $monto_cuota // Saldo pendiente inicial
            ]);
        }
        
        // Confirmar la transacción
        $pdo->commit();
        $_SESSION['mensaje'] = $mensaje_exito;
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        // Revertir en caso de error
        $pdo->rollBack();
        error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al guardar:  Intente nuevamente.";
        $_SESSION['mensaje_tipo'] = 'error';
    }

    // Redirigir de vuelta a la lista de clientes
    header("Location: ../../public/index.php?vista=clientes");
    exit;

} else {
    // Si no es POST, redirigir
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>

