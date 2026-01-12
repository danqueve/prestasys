<?php
// Configuración de la base de datos
$host = 'localhost';       // o 'localhost'
$db   = 'a0040079_presta';    // El nombre de tu base de datos
$user = 'a0040079_presta';            // Tu usuario de MySQL (usualmente 'root')
$pass = 'lo09vusuWO';                // Tu contraseña de MySQL (déjala vacía si no tienes)
$charset = 'utf8mb4';

// Data Source Name (DSN)
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Opciones de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Manejo de errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Resultados como array asociativo
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // Crear la instancia de PDO
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Si la conexión falla, muestra un error
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// ¡No necesitas cerrar la conexión manualmente, PDO lo maneja!
?>