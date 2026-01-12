<?php
// Iniciar sesión y cargar la BD
session_start();
require_once '../../config/database.php';

// Seguridad: verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['error' => 'No autorizado']);
    http_response_code(401);
    exit;
}

// Obtener el ID del préstamo de la URL
$prestamo_id = $_GET['prestamo_id'] ?? null;
if (!$prestamo_id) {
    echo json_encode(['error' => 'ID de préstamo no proporcionado']);
    http_response_code(400);
    exit;
}

$response = [];

try {
    // 1. Obtener datos del cliente y préstamo
    $stmt_cliente = $pdo->prepare("
        SELECT c.*, p.id as prestamo_id, p.monto_total, p.cantidad_cuotas, p.monto_cuota
        FROM clientes c
        JOIN prestamos p ON c.id = p.cliente_id
        WHERE p.id = ?
    ");
    $stmt_cliente->execute([$prestamo_id]);
    $response['cliente'] = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    if (!$response['cliente']) {
        echo json_encode(['error' => 'Cliente no encontrado']);
        http_response_code(404);
        exit;
    }

    // 2. Obtener cronograma de cuotas
    $stmt_cuotas = $pdo->prepare("
        SELECT * FROM cuotas 
        WHERE prestamo_id = ? 
        ORDER BY numero_cuota ASC
    ");
    $stmt_cuotas->execute([$prestamo_id]);
    $response['cuotas'] = $stmt_cuotas->fetchAll(PDO::FETCH_ASSOC);

    // 3. Obtener historial de pagos
    $stmt_pagos = $pdo->prepare("
        SELECT * FROM pagos 
        WHERE prestamo_id = ? 
        ORDER BY fecha_pago DESC
    ");
    $stmt_pagos->execute([$prestamo_id]);
    $response['pagos'] = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);

    // Enviar respuesta como JSON
    header('Content-Type: application/json');
    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['error' => 'Error de servidor: ' . $e->getMessage()]);
    http_response_code(500);
}
?>
