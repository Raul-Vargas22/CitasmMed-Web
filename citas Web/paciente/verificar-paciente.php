
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config/conexion.php";

if (!isset($_SESSION["id_paciente"]) || empty($_SESSION["id_paciente"])) {
    http_response_code(401);
    exit("No hay una sesión de paciente activa. Inicia sesión para continuar.");
}

$idPaciente = (int) $_SESSION["id_paciente"];

$sql = "SELECT u.id_usuario, u.nombre, u.apellidos, u.correo, u.rol, p.id_paciente FROM pacientes p INNER JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE p.id_paciente = ? AND u.estado = 1 AND u.rol = 'paciente' LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    http_response_code(500);
    exit("Error al verificar la sesión del paciente.");
}

mysqli_stmt_bind_param($stmt, "i", $idPaciente);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$paciente = mysqli_fetch_assoc($resultado);

mysqli_stmt_close($stmt);

if (!$paciente) {

    unset($_SESSION["id_paciente"]);
    unset($_SESSION["id_usuario"]);
    unset($_SESSION["nombre"]);
    unset($_SESSION["rol"]);

    http_response_code(401);
    exit("La sesión del paciente no es válida.");
}

?>
