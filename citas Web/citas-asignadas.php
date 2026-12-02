
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

mysqli_report(MYSQLI_REPORT_OFF);

require_once "config/conexion.php";

$id_medico = intval($_GET["id_medico"] ?? $_POST["id_medico"] ?? 0);

if ($id_medico <= 0) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "ID del médico no válido",
        "total" => 0,
        "citas" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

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
            p.telefono AS telefono_paciente
        FROM citas c
        INNER JOIN pacientes p ON c.id_paciente = p.id_paciente
        INNER JOIN usuarios u ON p.id_usuario = u.id_usuario
        WHERE c.id_medico = ?
        ORDER BY c.fecha ASC, c.hora ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Error al preparar la consulta",
        "total" => 0,
        "citas" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id_medico);

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Error al obtener las citas",
        "total" => 0,
        "citas" => []
    ], JSON_UNESCAPED_UNICODE);

    mysqli_stmt_close($stmt);
    exit;
}

mysqli_stmt_bind_result(
    $stmt,
    $id_cita,
    $id_paciente,
    $id_medico_resultado,
    $fecha,
    $hora,
    $motivo,
    $estado,
    $fecha_registro,
    $nombre_paciente,
    $apellidos_paciente,
    $correo_paciente,
    $telefono_paciente
);

$citas = [];

while (mysqli_stmt_fetch($stmt)) {
    $citas[] = [
        "id_cita" => (int)$id_cita,
        "id_paciente" => (int)$id_paciente,
        "id_medico" => (int)$id_medico_resultado,
        "fecha" => $fecha,
        "hora" => $hora,
        "motivo" => $motivo,
        "estado" => $estado,
        "fecha_registro" => $fecha_registro,
        "nombre_paciente" => $nombre_paciente,
        "apellidos_paciente" => $apellidos_paciente,
        "correo_paciente" => $correo_paciente,
        "telefono_paciente" => $telefono_paciente
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode([
    "exito" => true,
    "mensaje" => count($citas) > 0
        ? "Citas obtenidas correctamente"
        : "No hay citas asignadas",
    "total" => count($citas),
    "citas" => $citas
], JSON_UNESCAPED_UNICODE);

?>
