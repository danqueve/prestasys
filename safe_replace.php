<?php
$files = [
    'src/views/detalle_historial.php',
    'src/views/detalle_cliente.php',
    'src/views/clientes.php',
    'src/views/atrasados.php',
    'src/controllers/obtener_detalle_cliente.php',
    'src/controllers/procesar_registro.php',
    'src/controllers/guardar_pago.php',
    'src/controllers/guardar_cliente_prestamo.php',
    'src/controllers/eliminar_pago.php',
    'src/controllers/eliminar_cliente.php',
    'src/controllers/actualizar_cliente.php',
    'src/controllers/actualizar_credito.php',
    'src/controllers/procesar_login.php'
];

foreach ($files as $f) {
    if (file_exists($f)) {
        $content = file_get_contents($f);
        $content = preg_replace('/(\$_SESSION\[\s*[\'\"]mensaje[\'\"]\s*\]\s*=\s*[\'\"].*?)[\'\"]\s*\.\s*\$e->getMessage\(\);/', 'error_log($e->getMessage()); $1 Intente nuevamente.";', $content);
        $content = str_replace("'Error de servidor: ' . \$e->getMessage()", "'Error de servidor, intente nuevamente.'", $content);
        file_put_contents($f, $content);
    }
}
echo "Secure replacements applied!\n";
