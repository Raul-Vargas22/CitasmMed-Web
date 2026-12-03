<?php
require_once __DIR__ . '/../config/funciones.php';
exigirEmpleado();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $pacientes = filas(
            "SELECT p.id_paciente, u.nombre, u.apellidos, u.correo, p.telefono, p.fecha_nacimiento
             FROM pacientes p JOIN usuarios u ON u.id_usuario=p.id_usuario
             WHERE u.rol='paciente' AND u.estado=1 ORDER BY u.nombre,u.apellidos"
        );
        responder(['exito' => true, 'datos' => $pacientes]);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        fallar('No se pudieron consultar los pacientes.', 500);
    }
}

exigirMetodo('POST');
validarToken();
$datos = leerDatos();
$id = (int) ($datos['id_paciente'] ?? 0);
$nombre = trim((string) ($datos['nombre'] ?? ''));
$paterno = trim((string) ($datos['apellido_paterno'] ?? ''));
$materno = trim((string) ($datos['apellido_materno'] ?? ''));
$apellidos = trim($paterno . ' ' . $materno);
$correo = trim((string) ($datos['correo'] ?? ''));
$telefono = preg_replace('/\s+/', '', (string) ($datos['telefono'] ?? ''));
$fecha = trim((string) ($datos['fecha_nacimiento'] ?? ''));
$clave = (string) ($datos['contrasena'] ?? '');

if ($nombre === '' || $paterno === '' || largoTexto($nombre) > 100 || largoTexto($apellidos) > 150 ||
    !filter_var($correo, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{10}$/', $telefono) ||
    !fechaValida($fecha) || $fecha > date('Y-m-d') ||
    ($id === 0 && (strlen($clave) < 8 || strlen($clave) > 72))) {
    fallar('Revisa los datos. El teléfono debe tener 10 dígitos y la contraseña nueva al menos 8 caracteres.');
}

$conexion = null;
try {
    $conexion = conectar();
    $conexion->begin_transaction();
    if ($id > 0) {
        $actual = unaFila("SELECT p.id_paciente FROM pacientes p JOIN usuarios u ON u.id_usuario=p.id_usuario WHERE p.id_paciente=? AND u.rol='paciente' AND u.estado=1 FOR UPDATE", 'i', $id);
        if (!$actual) {
            throw new RuntimeException('El paciente no está disponible.');
        }
        $stmt = consultar(
            "UPDATE usuarios u JOIN pacientes p ON p.id_usuario=u.id_usuario
             SET u.nombre=?,u.apellidos=?,u.correo=?,p.telefono=?,p.fecha_nacimiento=?
             WHERE p.id_paciente=? AND u.rol='paciente'",
            'sssssi', $nombre, $apellidos, $correo, $telefono, $fecha, $id
        );
        $stmt->close();
        $mensaje = 'Paciente actualizado correctamente.';
    } else {
        $hash = password_hash($clave, PASSWORD_DEFAULT);
        $stmt = consultar(
            "INSERT INTO usuarios (nombre,apellidos,correo,contrasena,rol) VALUES (?,?,?,?,'paciente')",
            'ssss', $nombre, $apellidos, $correo, $hash
        );
        $stmt->close();
        $idUsuario = $conexion->insert_id;
        $stmt = consultar(
            'INSERT INTO pacientes (id_usuario,curp,telefono,fecha_nacimiento) VALUES (?,NULL,?,?)',
            'iss', $idUsuario, $telefono, $fecha
        );
        $stmt->close();
        $mensaje = 'Paciente registrado correctamente.';
    }
    $conexion->commit();
    responder(['exito' => true, 'mensaje' => $mensaje]);
} catch (Throwable $e) {
    if ($conexion) {
        $conexion->rollback();
    }
    if ($e instanceof mysqli_sql_exception) {
        error_log($e->getMessage());
        fallar('No se pudo guardar el paciente. Revisa si el correo ya está registrado.', 409);
    }
    fallar($e->getMessage());
}
