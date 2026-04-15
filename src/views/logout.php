<?php
// session_start() ya está iniciado en index.php

// 1. Desarmar todas las variables de sesión
$_SESSION = array();

// 2. Destruir la sesión
session_destroy();

// 3. Redirigir al login
header("Location: index.php?vista=login");
exit;
?>