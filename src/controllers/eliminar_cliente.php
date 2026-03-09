<?php
session_start();
require_once '../../config/database.php';

// Seguridad
if (!isset($_SESSION['usuario_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo "Acceso denegado.";
    exit;
}

if (!isset($_GET['cliente_id'])) {
    $_SESSION['mensaje'] = "No se especificó ningún cliente para eliminar.";
    $_SESSION['mensaje_tipo'] = 'error';
    header("Location: ../../public/index.php?vista=clientes");
    exit;
}

$cliente_id = (int)$_GET['cliente_id'];

/*
 * Lógica de eliminación en cascada:
 * 1. La BD está configurada con ON DELETE RESTRICT en 'pagos' -> 'prestamos'.
 * 2. La BD está configurada con ON DELETE CASCADE en 'prestamos' -> 'clientes'.
 * 3. Por lo tanto, debemos eliminar los 'pagos' primero, luego los 'prestamos', y
 * finalmente el 'cliente' (o dejar que la cascada maneje los préstamos).
 *
 * Forma más segura:
 * 1. Encontrar todos los préstamos del cliente.
 * 2. Eliminar todos los pagos asociados a esos préstamos.
 * 3. Eliminar el cliente (la cascada borrará préstamos y cuotas).
*/

try {
    $pdo->beginTransaction();

    // 1. Encontrar todos los préstamos del cliente
    $stmt_prestamos = $pdo->prepare("SELECT id FROM prestamos WHERE cliente_id = ?");
    $stmt_prestamos->execute([$cliente_id]);
    $prestamo_ids = $stmt_prestamos->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($prestamo_ids)) {
        // 2. Eliminar todos los pagos asociados a esos préstamos
        $in_query = implode(',', array_fill(0, count($prestamo_ids), '?'));
        $stmt_del_pagos = $pdo->prepare("DELETE FROM pagos WHERE prestamo_id IN ($in_query)");
        $stmt_del_pagos->execute($prestamo_ids);
    }

    // 3. Eliminar el cliente
    // Gracias a ON DELETE CASCADE, esto borrará también sus préstamos y cuotas.
    $stmt_del_cliente = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
    $stmt_del_cliente->execute([$cliente_id]);

    $pdo->commit();
    $_SESSION['mensaje'] = "Cliente y todo su historial (préstamos, cuotas, pagos) eliminados con éxito.";
    $_SESSION['mensaje_tipo'] = 'success';

} catch (Exception $e) {
    $pdo->rollBack();
    error_log($e->getMessage()); $_SESSION['mensaje'] = "Error al eliminar el cliente:  Intente nuevamente.";
    $_SESSION['mensaje_tipo'] = 'error';
}

// Redirigir a la lista de clientes
header("Location: ../../public/index.php?vista=clientes");
exit;
?>
