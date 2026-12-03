<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/conexion.php";

$tipo = trim($_POST["tipo"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

if ($tipo === "" || $correo === "" || $contrasena === "") {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Todos los campos son obligatorios"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($tipo === "Médico" || $tipo === "Medico" || $tipo === "Doctor") {
    $rol = "medico";
} elseif ($tipo === "Paciente") {
    $rol = "paciente";
} elseif ($tipo === "Administrador") {
    $rol = "administrador";
} elseif (
    $tipo === "Personal de asistencia médica" ||
    $tipo === "Personal de asistencia medica" ||
    $tipo === "Empleado"
) {
    $rol = "personal_asistencia_medica";
} else {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Tipo de usuario no válido"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "SELECT
            id_usuario,
            nombre,
            apellidos,
            correo,
            contrasena,
            rol
        FROM usuarios
        WHERE correo = ?
        AND rol = ?
        AND estado = 1
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "No se pudo consultar el usuario"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "ss", $correo, $rol);
mysqli_stmt_execute($stmt);

$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);

mysqli_stmt_close($stmt);

if (!$usuario) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Correo, contraseña o tipo de usuario incorrectos"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!password_verify($contrasena, $usuario["contrasena"])) {
    echo json_encode([
        "exito" => false,
        "mensaje" => "Correo, contraseña o tipo de usuario incorrectos"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$respuesta = [
    "exito" => true,
    "mensaje" => "Inicio de sesión correcto",
    "id_usuario" => (int)$usuario["id_usuario"],
    "nombre" => $usuario["nombre"],
    "apellidos" => $usuario["apellidos"],
    "correo" => $usuario["correo"],
    "rol" => $usuario["rol"]
];

if ($rol === "medico") {

    $sql = "SELECT id_medico
            FROM medicos
            WHERE id_usuario = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        $idUsuario = (int)$usuario["id_usuario"];

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);
        $medico = mysqli_fetch_assoc($resultado);

        mysqli_stmt_close($stmt);

        if ($medico) {
            $respuesta["id_medico"] = (int)$medico["id_medico"];
        }
    }

    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/menu-medico.html";
}

if ($rol === "paciente") {

    $idUsuario = (int)$usuario["id_usuario"];

    $sql = "SELECT id_paciente
            FROM pacientes
            WHERE id_usuario = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        echo json_encode([
            "exito" => false,
            "mensaje" => "No se pudo consultar el paciente"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $paciente = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($stmt);

    if (!$paciente) {
        echo json_encode([
            "exito" => false,
            "mensaje" => "No se encontró el registro del paciente"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    session_regenerate_id(true);

    $_SESSION["id_usuario"] = $idUsuario;
    $_SESSION["id_paciente"] = (int)$paciente["id_paciente"];
    $_SESSION["nombre"] = $usuario["nombre"];
    $_SESSION["apellidos"] = $usuario["apellidos"];
    $_SESSION["rol"] = "paciente";

    $respuesta["id_paciente"] = (int)$paciente["id_paciente"];

    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/paciente/inicio.php";
}

if ($rol === "administrador") {
    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/menu-administrador.html";
}

if ($rol === "personal_asistencia_medica") {
    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/empleado.html";
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

mysqli_close($conn);

?>
