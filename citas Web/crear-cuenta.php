<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");

require_once "config/conexion.php";

function respuesta($exito, $mensaje, $datos = [])
{
    echo json_encode(
        array_merge([
            "exito" => $exito,
            "mensaje" => $mensaje
        ], $datos),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$nombre = trim($_POST["nombre"] ?? "");
$apellidos = trim($_POST["apellidos"] ?? "");
$fecha_nacimiento = trim($_POST["fecha_nacimiento"] ?? "");
$sexo = trim($_POST["sexo"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$direccion = trim($_POST["direccion"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

if (
    $nombre === "" ||
    $apellidos === "" ||
    $fecha_nacimiento === "" ||
    $sexo === "" ||
    $correo === "" ||
    $telefono === "" ||
    $direccion === "" ||
    $contrasena === ""
) {
    respuesta(false, "Todos los campos son obligatorios.");
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    respuesta(false, "El correo electrónico no es válido.");
}

if (strlen($contrasena) < 8) {
    respuesta(false, "La contraseña debe tener al menos 8 caracteres.");
}

$fecha = DateTime::createFromFormat("Y-m-d", $fecha_nacimiento);

if (!$fecha || $fecha->format("Y-m-d") !== $fecha_nacimiento) {
    respuesta(false, "La fecha de nacimiento no es válida.");
}

if ($fecha >= new DateTime("today")) {
    respuesta(false, "La fecha de nacimiento no es válida.");
}

$sql = "SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    respuesta(false, "No se pudo consultar la cuenta.");
}

mysqli_stmt_bind_param($stmt, "s", $correo);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    respuesta(false, "No se pudo consultar la cuenta.");
}

mysqli_stmt_bind_result($stmt, $id_existente);

if (mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    respuesta(false, "Ya existe una cuenta con ese correo.");
}

mysqli_stmt_close($stmt);

$contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);

mysqli_begin_transaction($conn);

try {

    $sqlUsuario = "
        INSERT INTO usuarios
        (nombre, apellidos, correo, contrasena, rol, estado)
        VALUES (?, ?, ?, ?, 'paciente', 1)
    ";

    $stmtUsuario = mysqli_prepare($conn, $sqlUsuario);

    if (!$stmtUsuario) {
        throw new Exception("No se pudo preparar el registro de la cuenta.");
    }

    mysqli_stmt_bind_param(
        $stmtUsuario,
        "ssss",
        $nombre,
        $apellidos,
        $correo,
        $contrasena_hash
    );

    if (!mysqli_stmt_execute($stmtUsuario)) {
        throw new Exception("No se pudo crear la cuenta: " . mysqli_stmt_error($stmtUsuario));
    }

    $id_usuario = mysqli_insert_id($conn);

    mysqli_stmt_close($stmtUsuario);

    $sqlPaciente = "
        INSERT INTO pacientes
        (id_usuario, telefono, fecha_nacimiento)
        VALUES (?, ?, ?)
    ";

    $stmtPaciente = mysqli_prepare($conn, $sqlPaciente);

    if (!$stmtPaciente) {
        throw new Exception("No se pudo preparar el registro del paciente.");
    }

    mysqli_stmt_bind_param(
        $stmtPaciente,
        "iss",
        $id_usuario,
        $telefono,
        $fecha_nacimiento
    );

    if (!mysqli_stmt_execute($stmtPaciente)) {
        throw new Exception(
            "No se pudieron guardar los datos del paciente: " .
            mysqli_stmt_error($stmtPaciente)
        );
    }

    mysqli_stmt_close($stmtPaciente);

    mysqli_commit($conn);

    respuesta(
        true,
        "Cuenta creada correctamente.",
        [
            "id_usuario" => $id_usuario,
            "rol" => "paciente"
        ]
    );

} catch (Exception $e) {

    mysqli_rollback($conn);

    respuesta(false, $e->getMessage());
}

mysqli_close($conn);
?>
