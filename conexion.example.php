<?php
/*
 * Plantilla de conexión. Copia este archivo como conexion.php
 * y escribe tus datos reales. conexion.php NO se sube al repositorio.
 */

$host = "localhost";          // en hosting: el host MySQL del panel
$usuario = "tu_usuario";
$password = "tu_contraseña";
$base_datos = "agenda";
$puerto = 3306;

// Si falla la conexión: la API (api.php define responder()) contesta 500 en JSON;
// las páginas normales muestran un mensaje.
try {
    $conn = new mysqli($host, $usuario, $password, $base_datos, $puerto);
} catch (mysqli_sql_exception $e) {
    if (function_exists('responder')) {
        responder(500, ['error' => 'No se pudo conectar con la base de datos.']);
    }
    die("Error de conexión: " . $e->getMessage());
}

$conn->set_charset("utf8mb4");

// Compatibilidad con la API
$mysqli = $conn;
