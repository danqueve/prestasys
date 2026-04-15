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

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- 1. DATOS DEL CLIENTE ---
    $cliente_id = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $dni = $_POST['dni'];
    $telefono = $_POST['telefono'];
    $direccion = $_POST['direccion'];
    $localidad = $_POST['localidad'];

    // --- 2. DATOS DEL CRÉDITO ---
    $monto_capital = (float)$_POST['monto_capital']; // Dinero real que sale de la caja
    $cantidad_cuotas = (int)$_POST['cantidad_cuotas'];
    $monto_cuota = (float)$_POST['monto_cuota'];
    $frecuencia = $_POST['frecuencia'];
    $fecha_inicio_str = $_POST['fecha_inicio'];
    
    // Cálculo en servidor del total a devolver (Capital + Interés implícito)
    $monto_total_a_devolver = $monto_cuota * $cantidad_cuotas;

    // Campos condicionales
    $dia_pago_semanal = ($frecuencia == 'semanal') ? (int)$_POST['dia_pago_semanal'] : null;
    $dia_vencimiento_mensual = ($frecuencia == 'mensual') ? (int)$_POST['dia_vencimiento_mensual'] : null;

    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($dni) || $monto_capital <= 0 || $cantidad_cuotas <= 0 || $monto_cuota <= 0) {
        $_SESSION['mensaje'] = "Error: Faltan datos obligatorios.";
        $_SESSION['mensaje_tipo'] = 'error';
        header("Location: ../../public/index.php?vista=clientes");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // --- 3. MANEJO DEL CLIENTE ---
        if ($cliente_id) {
            // ACTUALIZAR CLIENTE EXISTENTE (Renovación o Nuevo Crédito)
            $stmt_cliente = $pdo->prepare(
                "UPDATE clientes SET nombre = ?, apellido = ?, dni = ?, telefono = ?, direccion = ?, localidad = ? WHERE id = ?"
            );
            $stmt_cliente->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad, $cliente_id]);
            
            // CAMBIO CLAVE: NO cerramos préstamos anteriores.
            // Permitimos que el cliente tenga múltiples créditos activos simultáneamente.
            // (La línea que actualizaba prestamos a 'pagado' ha sido eliminada)
        
        } else {
            // NUEVO CLIENTE (Verificar DNI duplicado)
            $stmt_check = $pdo->prepare("SELECT id FROM clientes WHERE dni = ?");
            $stmt_check->execute([$dni]);
            if ($stmt_check->fetch()) {
                throw new Exception("El DNI ya existe. Por favor, busque al cliente y use la opción de 'Nuevo Crédito'.");
            }

            $stmt_cliente = $pdo->prepare(
                "INSERT INTO clientes (nombre, apellido, dni, telefono, direccion, localidad) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt_cliente->execute([$nombre, $apellido, $dni, $telefono, $direccion, $localidad]);
            $cliente_id = $pdo->lastInsertId();
        }

        // --- 4. INSERTAR NUEVO PRÉSTAMO ---
        $stmt_prestamo = $pdo->prepare(
            "INSERT INTO prestamos (cliente_id, monto_capital, monto_total, monto_cuota, cantidad_cuotas, frecuencia, dia_pago_semanal, dia_vencimiento_mensual, fecha_inicio, estado) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo')"
        );
        $stmt_prestamo->execute([
            $cliente_id,
            $monto_capital,          // Lo que prestaste
            $monto_total_a_devolver, // Lo que deben devolver
            $monto_cuota,
            $cantidad_cuotas,
            $frecuencia,
            $dia_pago_semanal,
            $dia_vencimiento_mensual,
            $fecha_inicio_str
        ]);
        $prestamo_id = $pdo->lastInsertId();

        // --- 5. REGISTRAR EGRESO EN CAJA ---
        // Registramos solo el capital prestado como salida de dinero
        $concepto_caja = "Préstamo a: " . $apellido . ', ' . $nombre;
        $stmt_caja = $pdo->prepare(
            "INSERT INTO movimientos_caja (fecha, tipo_movimiento, concepto, monto, usuario_id, prestamo_id) 
             VALUES (NOW(), 'egreso', ?, ?, ?, ?)"
        );
        $stmt_caja->execute([
            $concepto_caja,
            $monto_capital,
            $usuario_id,
            $prestamo_id
        ]);

        // --- 6. GENERAR CUOTAS ---
        $fecha_actual = new DateTime($fecha_inicio_str);
        
        for ($i = 1; $i <= $cantidad_cuotas; $i++) {
            
            if ($frecuencia == 'diario') {
                if ($i > 1) {
                    $fecha_actual->modify('+1 day');
                    // Omitir domingos (7)
                    if ($fecha_actual->format('N') == 7) {
                        $fecha_actual->modify('+1 day');
                    }
                } else {
                    // Si la fecha de inicio cae domingo, mover al lunes
                    if ($fecha_actual->format('N') == 7) {
                        $fecha_actual->modify('+1 day');
                    }
                }
                $fecha_vencimiento = clone $fecha_actual;

            } elseif ($frecuencia == 'semanal') {
                if ($i == 1) {
                    $dia_semana_inicio = (int)$fecha_actual->format('N');
                    // Calcular días hasta el próximo día de pago elegido
                    if ($dia_semana_inicio < $dia_pago_semanal) {
                         $diff = $dia_pago_semanal - $dia_semana_inicio;
                    } elseif ($dia_semana_inicio > $dia_pago_semanal) {
                         $diff = (7 - $dia_semana_inicio) + $dia_pago_semanal;
                    } else {
                         $diff = 0;
                    }
                    if ($diff > 0) $fecha_actual->modify("+$diff days");
                } else {
                    $fecha_actual->modify('+7 days');
                }
                $fecha_vencimiento = clone $fecha_actual;

            } elseif ($frecuencia == 'mensual') {
                $fecha_vencimiento = new DateTime($fecha_inicio_str);
                $fecha_vencimiento->modify("+$i months");
                
                // Ajuste día fijo (mismo día del mes o último día si no existe)
                $year = (int)$fecha_vencimiento->format('Y');
                $month = (int)$fecha_vencimiento->format('m');
                $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                $dayToSet = min($dia_vencimiento_mensual, $daysInMonth);
                
                $fecha_vencimiento->setDate($year, $month, $dayToSet);
            }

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

        $pdo->commit();
        $_SESSION['mensaje'] = "Operación exitosa.";
        $_SESSION['mensaje_tipo'] = 'success';

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['mensaje'] = "Error: " . $e->getMessage();
        $_SESSION['mensaje_tipo'] = 'error';
    }

    header("Location: ../../public/index.php?vista=clientes");
    exit;

} else {
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}
?>