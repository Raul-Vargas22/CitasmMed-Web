<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "config/conexion.php";

try {
    $id_medico = $_GET["id_medico"] ?? null;
    $id_especialidad = $_GET["id_especialidad"] ?? null;

    $sql = "
        SELECT
            m.id_medico,
            m.id_usuario,
            u.nombre,
            u.apellidos,
            u.correo,
            m.id_especialidad,
            e.nombre AS especialidad,
            m.cedula_profesional,
            m.telefono,
            m.consultorio
        FROM medicos m
        INNER JOIN usuarios u
            ON u.id_usuario = m.id_usuario
        INNER JOIN especialidades e
            ON e.id_especialidad = m.id_especialidad
        WHERE u.rol = 'medico'
        AND u.estado = 1
        AND e.estado = 1
    ";

    $parametros = [];

    if ($id_medico) {
        $sql .= " AND m.id_medico = ?";
        $parametros[] = $id_medico;
    }

    if ($id_especialidad) {
        $sql .= " AND m.id_especialidad = ?";
        $parametros[] = $id_especialidad;
    }

    $sql .= " ORDER BY u.nombre ASC, u.apellidos ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);

    $medicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($medicos, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Error al obtener médicos",
        "detalle" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>