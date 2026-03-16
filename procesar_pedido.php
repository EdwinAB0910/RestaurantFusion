<?php
// LIMPIEZA DE BÚFER: Elimina cualquier error/texto previo
ob_start();

header("Content-Type: application/json");
// Desactivar errores visuales
ini_set('display_errors', 0);
error_reporting(0);

require_once "conexion.php";

$response = [];

try {
    // 1. RECIBIR DATOS
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data) {
        throw new Exception("No llegaron datos JSON válidos.");
    }

    $envio = $data['envio'] ?? null;
    $carrito = $data['carrito'] ?? null;
    $total = $data['total'] ?? 0;

    if (empty($envio) || empty($carrito)) {
        throw new Exception("El carrito está vacío o faltan datos.");
    }

    // 2. INICIAR TRANSACCIÓN
    $conn->begin_transaction();

    // --- A. INSERTAR PEDIDO ---
    $numero_pedido = "PED-" . strtoupper(uniqid());
    $direccion = $envio['direccion'] . ", " . $envio['ciudad'];
    
    // Consulta Pedido
    $stmt = $conn->prepare("INSERT INTO pedidos (numero_pedido, total, direccion_entrega, estado, fecha_entrega) VALUES (?, ?, ?, 'pendiente', NOW())");
    if (!$stmt) throw new Exception("Error SQL Pedido: " . $conn->error);
    
    // s=string, d=decimal, s=string
    $stmt->bind_param("sds", $numero_pedido, $total, $direccion);
    
    if (!$stmt->execute()) throw new Exception("Error al ejecutar Pedido: " . $stmt->error);
    
    $id_pedido = $conn->insert_id;
    $stmt->close();

    // --- B. INSERTAR DETALLES (PLATOS) ---
    // Consulta Detalles
    // IMPORTANTE: Asegúrate de tener la columna 'producto' en tu tabla detalle_pedidos
    $stmtDet = $conn->prepare("INSERT INTO detalle_pedidos (id_pedido, producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
    if (!$stmtDet) throw new Exception("Error SQL Detalles (¿Falta columna 'producto'?): " . $conn->error);

    foreach ($carrito as $item) {
        $nom = $item['nombre'];
        $cant = $item['cantidad'];
        $prec = $item['precio'];
        $sub = $cant * $prec;
        
        // CORRECCIÓN AQUÍ: "isddd" (Todo minúscula)
        // i=id(entero), s=nombre(string), d=cantidad(decimal/int), d=precio(decimal), d=subtotal(decimal)
        $stmtDet->bind_param("isddd", $id_pedido, $nom, $cant, $prec, $sub);
        
        if (!$stmtDet->execute()) throw new Exception("Error al guardar plato: " . $stmtDet->error);
    }
    $stmtDet->close();

    // --- C. INSERTAR PAGO ---
    $stmtPago = $conn->prepare("INSERT INTO pagos (id_pedido, monto, metodo_pago, estado) VALUES (?, ?, 'tarjeta', 'completado')");
    if (!$stmtPago) throw new Exception("Error SQL Pagos: " . $conn->error);
    
    // i=id(entero), d=monto(decimal)
    $stmtPago->bind_param("id", $id_pedido, $total);
    
    if (!$stmtPago->execute()) throw new Exception("Error al guardar pago: " . $stmtPago->error);
    $stmtPago->close();

    // CONFIRMAR TODO
    $conn->commit();

    $response = [
        "status" => "success",
        "message" => "¡Pedido exitoso! Código: " . $numero_pedido
    ];

} catch (Exception $e) {
    if (isset($conn)) $conn->rollback();
    $response = [
        "status" => "error",
        "message" => "Ocurrió un error: " . $e->getMessage()
    ];
}

// LIMPIAR Y ENVIAR
ob_clean();
echo json_encode($response);

if (isset($conn)) $conn->close();
?>