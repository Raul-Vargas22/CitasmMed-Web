<?php
require_once __DIR__ . '/../config/funciones.php';
exigirMetodo('GET');
exigirEmpleado();

try {
    $resultado = [
        'citas_activas' => cantidad("SELECT COUNT(*) AS total FROM citas WHERE estado IN ('pendiente','confirmada') AND TIMESTAMP(fecha,hora)>NOW()"),
        'medicos' => cantidad("SELECT COUNT(*) AS total FROM medicos m JOIN usuarios u ON u.id_usuario=m.id_usuario WHERE u.estado=1 AND u.rol='medico'"),
        'especialidades' => cantidad('SELECT COUNT(*) AS total FROM especialidades WHERE estado=1'),
    ];
    $resultado['tiene_foto'] = false;
    foreach (['jpg', 'png', 'webp'] as $tipo) {
        if (is_file(__DIR__ . '/../uploads/perfiles/perfil_' . $id . '.' . $tipo)) {
            $resultado['tiene_foto'] = true;
            break;
        }
    }
    responder(['exito' => true, 'datos' => $resultado]);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    fallar('No se pudo consultar el resumen de la clínica.', 500);
}
