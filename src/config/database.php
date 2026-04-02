<?php
// Configuración de la base de datos
$host = 'db'; // Debe llamarse igual al servicio de base de datos de Docker ('db')
$db   = 'paramo_digital'; // Cambia esto al nombre de base de datos
$user = 'paramo_user';
$pass = 'secretpassword';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=3306;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
     // Esta es la línea que debemos ver si funciona o no, después la borramos
     echo "";
} catch (\PDOException $e) {
     die("Error de conexión: " . $e->getMessage());
}
?>