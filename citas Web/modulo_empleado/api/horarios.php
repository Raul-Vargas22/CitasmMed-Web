<?php
require_once __DIR__ . '/../config/funciones.php';
exigirMetodo('GET');
exigirEmpleado();

$idMedico = (int) ($_GET['id_medico'] ?? 0);
$fecha = trim((string) ($_GET['fecha'] ?? ''));

if ($idMedico <= 0) {
    fallar('Selecciona un médico.');
}
if ($fecha !== '' && !fechaValida($fecha)) {
    fallar('La fecha indicada no es válida.');
}

try {
    $sql = "SELECT h.id_horario,h.id_medico,h.fecha,h.hora
            FROM horarios h JOIN medicos m ON m.id_medico=h.id_medico
            JOIN usuarios u ON u.id_usuario=m.id_usuario
            JOIN especialidades e ON e.id_especialidad=m.id_especialidad
            LEFT JOIN citas c ON c.id_medico=h.id_medico AND c.fecha=h.fecha AND c.hora=h.hora AND c.ocupada=1
            WHERE h.id_medico=? AND h.estado=1 AND u.estado=1 AND u.rol='medico'
            AND e.estado=1 AND TIMESTAMP(h.fecha,h.hora)>NOW() AND c.id_cita IS NULL";
    if ($fecha !== '') {
        $sql .= ' AND h.fecha=?';
    }
    $sql .= ' ORDER BY h.fecha,h.hora LIMIT 300';
    $datos = $fecha !== '' ? filas($sql, 'is', $idMedico, $fecha) : filas($sql, 'i', $idMedico);
    responder(['exito' => true, 'datos' => $datos]);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    fallar('No se pudieron consultar los horarios.', 500);
}
