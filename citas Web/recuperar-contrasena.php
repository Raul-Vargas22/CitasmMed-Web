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

$correo = trim($_POST["correo"] ?? "");

if ($correo === "") {
    respuesta(false, "Ingresa tu correo electrónico.");
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    respuesta(false, "El correo electrónico no es válido.");
}

$sql = "SELECT id_usuario FROM usuarios WHERE correo = ? AND estado = 1 LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    respuesta(false, "No se pudo consultar la cuenta.");
}

mysqli_stmt_bind_param($stmt, "s", $correo);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    respuesta(false, "No se pudo consultar la cuenta.");
}

mysqli_stmt_bind_result($stmt, $id_usuario);

if (!mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    respuesta(false, "No existe una cuenta activa con ese correo.");
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

respuesta(
    true,
    "Correo encontrado. Continúa para establecer una nueva contraseña.",
    [
        "id_usuario" => $id_usuario
    ]
);
?>