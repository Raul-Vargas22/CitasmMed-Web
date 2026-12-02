<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = "srv736.hstgr.io";
$db = "u845581198_citas_medicas";
$user = "u845581198_citas_medicas";
$pass = "Z!0=g8sUwq7h";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {

    echo json_encode([
        "exito" => false,
        "mensaje" => "Error de conexión a la base de datos",
        "detalle" => mysqli_connect_error()
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

mysqli_set_charset($conn, "utf8mb4");

?>