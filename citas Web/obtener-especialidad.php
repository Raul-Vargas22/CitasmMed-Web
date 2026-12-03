<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . "/config/conexion.php";

try {
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("Error de configuración de conexión a la base de datos");
    }

    $sql = "SELECT
                id_especialidad,
                nombre,
                descripcion,
                estado
            FROM especialidades
            WHERE estado = 1
            ORDER BY nombre ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta de especialidades");
    }

    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception("Error al obtener las especialidades");
    }

    $resultado = $stmt->get_result();
    $especialidades = [];

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $especialidades[] = [
                "id_especialidad" => (int)$fila["id_especialidad"],
                "nombre" => $fila["nombre"],
                "descripcion" => $fila["descripcion"] ?? "",
                "estado" => (int)$fila["estado"]
            ];
        }
    }

    $stmt->close();

    echo json_encode([
        "exito" => true,
        "mensaje" => count($especialidades) > 0
            ? "Especialidades obtenidas correctamente"
            : "No hay especialidades registradas",
        "total" => count($especialidades),
        "especialidades" => $especialidades
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "exito" => false,
        "mensaje" => $e->getMessage(),
        "total" => 0,
        "especialidades" => []
    ], JSON_UNESCAPED_UNICODE);
}