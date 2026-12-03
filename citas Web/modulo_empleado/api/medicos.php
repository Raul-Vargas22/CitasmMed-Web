<?php
require_once __DIR__ . '/../config/funciones.php';
exigirMetodo('GET');
exigirEmpleado();

try {
    $medicos = filas(
        "SELECT m.id_medico,u.nombre,u.apellidos,e.nombre AS especialidad,m.consultorio
         FROM medicos m JOIN usuarios u ON u.id_usuario=m.id_usuario
         JOIN especialidades e ON e.id_especialidad=m.id_especialidad
         WHERE u.estado=1 AND u.rol='medico' AND e.estado=1
         ORDER BY u.nombre,u.apellidos"
    );
    foreach ($medicos as &$medico) {
        $medico['nombre_completo'] = nombreMedico($medico['nombre'] . ' ' . $medico['apellidos']);
    }
    unset($medico);
    responder(['exito' => true, 'datos' => $medicos]);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    fallar('No se pudieron consultar los médicos.', 500);
}
