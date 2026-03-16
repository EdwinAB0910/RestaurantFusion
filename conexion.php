<?php
// DATOS PARA XAMPP (Localhost)
$servername = "localhost";
$username = "root";
$password = ""; // En XAMPP suele estar vacío
$database = "restaurante_fusion";
$port = 3306;

// Crear conexión
$conn = new mysqli($servername, $username, $password, $database);

// Verificar si hubo error
if ($conn->connect_error) {
    // Si falla, detenemos todo y mostramos el error
    die(json_encode([
        "status" => "error", 
        "message" => "Error de conexión a la Base de Datos: " . $conn->connect_error
    ]));
}

// Configurar caracteres especiales (tildes, ñ, emojis)
$conn->set_charset("utf8mb4");
?>