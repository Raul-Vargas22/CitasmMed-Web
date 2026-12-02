
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

mysqli_report(MYSQLI_REPORT_OFF);

require_once "config/conexion.php";

$id_medico = intval($_POST["id_medico"] ?? $_GET["id_medico"] ?? 0);

if ($id_medico <= 0) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "ID del médico no válido"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "SELECT
            m.id_medico,
            u.id_usuario,
            u.nombre,
            u.apellidos,
            u.correo
        FROM medicos m
        INNER JOIN usuarios u
            ON u.id_usuario = m.id_usuario
        WHERE m.id_medico = ?
        AND u.estado = 1
        AND u.rol = 'medico'
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "No se pudo consultar el médico",
        "detalle" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id_medico);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$medico = mysqli_fetch_assoc($resultado);

mysqli_stmt_close($stmt);

if (!$medico) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Médico no encontrado"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "SELECT
            c.id_cita,
            c.fecha,
            c.hora,
            c.motivo,
            p.id_paciente,
            u.nombre,
            u.apellidos,
            p.telefono,
            e.nombre AS especialidad
        FROM citas c
        INNER JOIN pacientes p
            ON p.id_paciente = c.id_paciente
        INNER JOIN usuarios u
            ON u.id_usuario = p.id_usuario
        INNER JOIN medicos m
            ON m.id_medico = c.id_medico
        LEFT JOIN especialidades e
            ON e.id_especialidad = m.id_especialidad
        WHERE c.id_medico = ?
        ORDER BY c.fecha ASC, c.hora ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "No se pudieron consultar los pacientes",
        "detalle" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id_medico);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);

$pacientes = [];

while ($fila = mysqli_fetch_assoc($resultado)) {
    $pacientes[] = [
        "id_cita" => (int)$fila["id_cita"],
        "id_paciente" => (int)$fila["id_paciente"],
        "nombre" => $fila["nombre"],
        "apellidos" => $fila["apellidos"],
        "fecha" => $fila["fecha"],
        "hora" => $fila["hora"],
        "motivo" => $fila["motivo"],
        "telefono" => $fila["telefono"],
        "especialidad" => $fila["especialidad"]
    ];
}

mysqli_stmt_close($stmt);

echo json_encode([
    "exito" => true,
    "mensaje" => "Datos obtenidos correctamente",
    "medico" => [
        "id_medico" => (int)$medico["id_medico"],
        "id_usuario" => (int)$medico["id_usuario"],
        "nombre" => $medico["nombre"],
        "apellidos" => $medico["apellidos"],
        "correo" => $medico["correo"]
    ],
    "pacientes" => $pacientes
], JSON_UNESCAPED_UNICODE);

mysqli_close($conn);

?>
