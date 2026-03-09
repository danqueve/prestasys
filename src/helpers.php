<?php
// Funciones Globales del Sistema

/**
 * Genera un token CSRF seguro y lo guarda en la sesión.
 * Si ya existe uno, no lo sobrescribe a menos que se fuerce.
 */
function get_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida un token CSRF recibido por POST contra el de la sesión.
 * Lanza una excepción en caso de falla o retorna error.
 */
function validate_csrf_token($token_recibido)
{
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token_recibido)) {
        die("Error de Seguridad: Token CSRF Invalido o Expirado.");
    }
    return true;
}

/**
 * Helper para imprimir el campo oculto CSRF en fomularios
 */
function csrf_field()
{
    $token = get_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}
?>