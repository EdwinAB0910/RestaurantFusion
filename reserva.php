<?php
header("Content-Type: application/json");
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once "conexion.php";

// ====== RECIBIR DATOS ======
$nombre      = $_POST['nombre'] ?? '';
$email       = $_POST['email'] ?? '';
$telefono    = $_POST['telefono'] ?? '';
$fecha       = $_POST['fecha'] ?? '';
$hora        = $_POST['hora'] ?? '';
$personas    = $_POST['personas'] ?? '';
$comentarios = $_POST['comentarios'] ?? '';

// ====== VALIDACIÓN ======
if (
    empty($nombre) ||
    empty($email) ||
    empty($telefono) ||
    empty($fecha) ||
    empty($hora) ||
    empty($personas)
) {
    echo json_encode([
        "status" => "error",
        "message" => "Faltan datos obligatorios"
    ]);
    exit;
}

// ====== INSERT SIN ID_CLIENTE ======
$stmt = $conn->prepare("
    INSERT INTO reservas
    (nombre_reserva, email_reserva, telefono_reserva, fecha_reserva, hora_reserva, cantidad_personas, comentarios)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "sssssis",
    $nombre,
    $email,
    $telefono,
    $fecha,
    $hora,
    $personas,
    $comentarios
);

// ====== EJECUTAR ======
if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Reserva registrada exitosamente"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Error MySQL: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
