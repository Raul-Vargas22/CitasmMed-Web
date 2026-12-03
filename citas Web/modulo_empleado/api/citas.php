<?php
require_once __DIR__ . '/../config/funciones.php';
exigirEmpleado();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $citas = filas(
            "SELECT c.id_cita,c.id_paciente,c.id_medico,c.fecha,c.hora,c.motivo,c.estado,
             CONCAT(pu.nombre,' ',pu.apellidos) AS paciente,
             CONCAT(mu.nombre,' ',mu.apellidos) AS medico,
             e.nombre AS especialidad,
             CASE WHEN c.estado IN ('pendiente','confirmada') AND TIMESTAMP(c.fecha,c.hora)>NOW()
             THEN 1 ELSE 0 END AS activa
             FROM citas c
             JOIN pacientes p ON p.id_paciente=c.id_paciente
             JOIN usuarios pu ON pu.id_usuario=p.id_usuario
             JOIN medicos m ON m.id_medico=c.id_medico
             JOIN usuarios mu ON mu.id_usuario=m.id_usuario
             JOIN especialidades e ON e.id_especialidad=m.id_especialidad
             ORDER BY c.fecha DESC,c.hora DESC LIMIT 400"
        );
        foreach ($citas as &$cita) {
            $cita['medico'] = nombreMedico($cita['medico']);
        }
        unset($cita);
        responder(['exito' => true, 'datos' => $citas]);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        fallar('No se pudieron consultar las citas.', 500);
    }
}

exigirMetodo('POST');
validarToken();
$datos = leerDatos();
$accion = trim((string) ($datos['accion'] ?? ''));
$id = (int) ($datos['id_cita'] ?? 0);

if ($accion === 'cancelar') {
    if ($id <= 0) {
        fallar('Selecciona una cita.');
    }
    try {
        $stmt = consultar(
            "UPDATE citas SET estado='cancelada'
             WHERE id_cita=? AND estado IN ('pendiente','confirmada')
             AND TIMESTAMP(fecha,hora)>NOW()", 'i', $id
        );
        $actualizadas = $stmt->affected_rows;
        $stmt->close();
        if (!$actualizadas) {
            fallar('Esta cita ya no se puede cancelar.', 409);
        }
        responder(['exito' => true, 'mensaje' => 'Cita cancelada.']);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        fallar('No se pudo cancelar la cita.', 500);
    }
}

if (!in_array($accion, ['registrar', 'reprogramar'], true)) {
    fallar('La operación no está disponible.');
}

$idHorario = (int) ($datos['id_horario'] ?? 0);
$idPaciente = (int) ($datos['id_paciente'] ?? 0);
$motivo = trim((string) ($datos['motivo'] ?? ''));

if ($idHorario <= 0 || ($accion === 'reprogramar' && $id <= 0) ||
    ($accion === 'registrar' && ($idPaciente <= 0 || largoTexto($motivo) < 3 || largoTexto($motivo) > 500))) {
    fallar('Completa los datos y selecciona un horario válido.');
}

$conexion = null;
try {
    $conexion = conectar();
    $conexion->begin_transaction();

    if ($accion === 'reprogramar') {
        $actual = unaFila(
            "SELECT id_medico FROM citas WHERE id_cita=?
             AND estado IN ('pendiente','confirmada') AND TIMESTAMP(fecha,hora)>NOW()
             FOR UPDATE", 'i', $id
        );
        if (!$actual) {
            throw new RuntimeException('Esta cita ya no se puede reprogramar.');
        }
    } else {
        $paciente = unaFila(
            "SELECT p.id_paciente FROM pacientes p JOIN usuarios u ON p.id_usuario=u.id_usuario
             WHERE p.id_paciente=? AND u.rol='paciente' AND u.estado=1", 'i', $idPaciente
        );
        if (!$paciente) {
            throw new RuntimeException('El paciente seleccionado no está disponible.');
        }
    }

    $horario = unaFila(
        "SELECT h.id_medico,h.fecha,h.hora FROM horarios h
         JOIN medicos m ON m.id_medico=h.id_medico
         JOIN usuarios u ON u.id_usuario=m.id_usuario
         JOIN especialidades e ON e.id_especialidad=m.id_especialidad
         WHERE h.id_horario=? AND h.estado=1 AND u.estado=1 AND u.rol='medico'
         AND e.estado=1 AND TIMESTAMP(h.fecha,h.hora)>NOW() FOR UPDATE",
        'i', $idHorario
    );
    if (!$horario) {
        throw new RuntimeException('El horario seleccionado no está disponible.');
    }
    if ($accion === 'reprogramar' && (int) $actual['id_medico'] !== (int) $horario['id_medico']) {
        throw new RuntimeException('La cita debe mantenerse con el mismo médico.');
    }

    $ocupada = unaFila(
        "SELECT id_cita FROM citas WHERE id_medico=? AND fecha=? AND hora=?
         AND ocupada=1 AND id_cita<>? LIMIT 1 FOR UPDATE",
        'issi', (int) $horario['id_medico'], $horario['fecha'], $horario['hora'], $id
    );
    if ($ocupada) {
        throw new RuntimeException('Ese horario ya está ocupado.');
    }

    if ($accion === 'reprogramar') {
        $stmt = consultar(
            "UPDATE citas SET fecha=?,hora=?,estado='pendiente' WHERE id_cita=?",
            'ssi', $horario['fecha'], $horario['hora'], $id
        );
        $mensaje = 'Cita reprogramada correctamente.';
    } else {
        $stmt = consultar(
            'INSERT INTO citas (id_paciente,id_medico,fecha,hora,motivo) VALUES (?,?,?,?,?)',
            'iisss', $idPaciente, (int) $horario['id_medico'], $horario['fecha'], $horario['hora'], $motivo
        );
        $mensaje = 'Cita registrada correctamente.';
    }
    $stmt->close();
    $conexion->commit();
    responder(['exito' => true, 'mensaje' => $mensaje]);
} catch (Throwable $e) {
    if ($conexion) {
        $conexion->rollback();
    }
    if ($e instanceof mysqli_sql_exception) {
        error_log($e->getMessage());
        fallar('No se pudo guardar la cita. Revisa la disponibilidad del horario.', 409);
    }
    fallar($e->getMessage(), 409);
}
