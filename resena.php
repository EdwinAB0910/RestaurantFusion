<?php
// 1. INICIAR LIMPIEZA DE BÚFER (Para atrapar cualquier HTML basura)
ob_start();

header("Content-Type: application/json");
// 2. DESACTIVAR ERRORES VISUALES
ini_set('display_errors', 0);
error_reporting(0);

require_once "conexion.php";

$response = [];

try {
    // ====== RECIBIR DATOS ======
    $nombre = $_POST['nombre'] ?? '';
    $comentario = $_POST['comentario'] ?? '';
    $calificacion = 5; 

    // ====== VALIDACIÓN ======
    if (empty($nombre) || empty($comentario)) {
        throw new Exception("Debes escribir tu nombre y tu comentario.");
    }

    // ====== PREPARAR INSERT ======
    // Verificamos que la conexión esté bien
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("INSERT INTO resenas (nombre, comentario, calificacion) VALUES (?, ?, ?)");
    
    if (!$stmt) {
        // Esto suele pasar si la tabla no existe o las columnas están mal
        throw new Exception("Error preparando consulta: " . $conn->error);
    }

    $stmt->bind_param("ssi", $nombre, $comentario, $calificacion);

    // ====== EJECUTAR ======
    if ($stmt->execute()) {
        $response = [
            "status" => "success",
            "message" => "¡Reseña guardada exitosamente!"
        ];
    } else {
        throw new Exception("Error al guardar: " . $stmt->error);
    }
    $stmt->close();

} catch (Exception $e) {
    $response = [
        "status" => "error",
        "message" => $e->getMessage()
    ];
}

// 3. LIMPIAR Y ENVIAR
ob_clean(); // Borra cualquier <br> o <b> previo
echo json_encode($response);

if (isset($conn)) $conn->close();
?>