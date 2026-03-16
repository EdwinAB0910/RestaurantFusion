<?php
header("Content-Type: application/json");
require_once "conexion.php";

// 1. Recibir datos
$nombre = $_POST['nombre'] ?? '';
$email = $_POST['email'] ?? '';
$asunto = $_POST['asunto'] ?? '';
$mensaje = $_POST['mensaje'] ?? '';

// 2. Validar
if (empty($nombre) || empty($email) || empty($asunto) || empty($mensaje)) {
    echo json_encode([
        "status" => "error",
        "message" => "Por favor completa todos los campos."
    ]);
    exit;
}

// 3. Insertar correctamente según tu tabla
$sql = "INSERT INTO consultas (nombre, email, asunto, mensaje) VALUES (?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Error SQL: " . $conn->error]);
    exit;
}

$stmt->bind_param("ssss", $nombre, $email, $asunto, $mensaje);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Mensaje enviado correctamente"]);
} else {
    echo json_encode(["status" => "error", "message" => "Error al guardar: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
