<?php
function conectar()
{
    static $conexion = null;

    if ($conexion instanceof mysqli) {
        return $conexion;
    }

    $host = getenv('CITASMED_DB_HOST') ?: '127.0.0.1';
    $usuario = getenv('CITASMED_DB_USER') ?: 'root';
    $clave = getenv('CITASMED_DB_PASS') ?: '';
    $base = getenv('CITASMED_DB_NAME') ?: 'citasmed';
    $puerto = (int) (getenv('CITASMED_DB_PORT') ?: 3306);

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conexion = new mysqli($host, $usuario, $clave, $base, $puerto);
    $conexion->set_charset('utf8mb4');
    $conexion->query("SET time_zone = '-06:00'");

    return $conexion;
}
