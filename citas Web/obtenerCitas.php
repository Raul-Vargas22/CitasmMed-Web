
<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . "/config/conexion.php";

try {
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("Error de configuración de conexión a la base de datos");
    }

    $id_medico = isset($_GET["id_medico"]) && $_GET["id_medico"] !== ""
        ? intval($_GET["id_medico"])
        : (isset($_POST["id_medico"]) && $_POST["id_medico"] !== "" ? intval($_POST["id_medico"]) : 0);

    // Ajusta los estados activos según los valores que uses en tu tabla `citas`
    // (por ejemplo: 'pendiente', 'confirmada', 'activa')
    $sql = "SELECT
                c.id_cita,
                c.id_paciente,
                c.id_medico,
                c.fecha,
                c.hora,
                c.motivo,
                c.estado,
                c.fecha_registro,
                u.nombre AS nombre_paciente,
                u.apellidos AS apellidos_paciente,
                u.correo AS correo_paciente,
                p.telefono AS telefono_paciente,
                um.nombre AS nombre_medico,
                um.apellidos AS apellidos_medico
            FROM citas c
            INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
            INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
            LEFT JOIN medicos m ON c.id_medico = m.id_medico
            LEFT JOIN usuarios um ON m.id_usuario = um.id_usuario
            WHERE LOWER(TRIM(c.estado)) IN ('pendiente', 'confirmada', 'activa')";

    $tipos = "";
    $parametros = [];

    if ($id_medico > 0) {
        $sql .= " AND c.id_medico = ?";
        $tipos .= "i";
        $parametros[] = $id_medico;
    }

    $sql .= " ORDER BY c.fecha ASC, c.hora ASC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta de citas activas");
    }

    if (!empty($parametros)) {
        $stmt->bind_param($tipos, ...$parametros);
    }

    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception("Error al ejecutar la consulta de citas activas");
    }

    $resultado = $stmt->get_result();
    $citas = [];

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $citas[] = [
                "id_cita" => (int)$fila["id_cita"],
                "id_paciente" => (int)$fila["id_paciente"],
                "id_medico" => (int)$fila["id_medico"],
                "fecha" => $fila["fecha"],
                "hora" => $fila["hora"],
                "motivo" => $fila["motivo"],
                "estado" => $fila["estado"],
                "fecha_registro" => $fila["fecha_registro"],
                "nombre_paciente" => $fila["nombre_paciente"],
                "apellidos_paciente" => $fila["apellidos_paciente"],
                "correo_paciente" => $fila["correo_paciente"],
                "telefono_paciente" => $fila["telefono_paciente"],
                "nombre_medico" => $fila["nombre_medico"] ?? "",
                "apellidos_medico" => $fila["apellidos_medico"] ?? ""
            ];
        }
    }

    $stmt->close();

    echo json_encode([
        "exito" => true,
        "mensaje" => count($citas) > 0
            ? "Citas activas obtenidas correctamente"
            : "No hay citas activas",
        "total" => count($citas),
        "citas" => $citas
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "exito" => false,
        "mensaje" => $e->getMessage(),
        "total" => 0,
        "citas" => []
    ], JSON_UNESCAPED_UNICODE);
}