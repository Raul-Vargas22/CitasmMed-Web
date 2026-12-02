<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

require_once "config/conexion.php";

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

if ($tipo === "Médico" || $tipo === "Medico") {
    $rol = "medico";
} elseif ($tipo === "Paciente") {
    $rol = "paciente";
} elseif ($tipo === "Administrador") {
    $rol = "administrador";
} elseif (
    $tipo === "Personal de asistencia médica" ||
    $tipo === "Personal de asistencia medica"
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
            rol,
            estado
        FROM usuarios
        WHERE correo = ?
        AND rol = ?
        AND estado = 1
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    echo json_encode([
        "exito" => false,
        "mensaje" => "No se pudo consultar el usuario",
        "detalle" => mysqli_error($conn)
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
    "rol" => $usuario["rol"],
    "estado" => (int)$usuario["estado"]
];

if ($rol === "medico") {

    $sql = "SELECT
                m.id_medico,
                m.id_usuario,
                m.id_especialidad,
                m.cedula_profesional,
                m.telefono,
                m.consultorio,
                e.nombre AS especialidad
            FROM medicos m
            LEFT JOIN especialidades e
                ON m.id_especialidad = e.id_especialidad
            WHERE m.id_usuario = ?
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
            $respuesta["id_especialidad"] = (int)$medico["id_especialidad"];
            $respuesta["especialidad"] = $medico["especialidad"];
            $respuesta["cedula_profesional"] = $medico["cedula_profesional"];
            $respuesta["telefono"] = $medico["telefono"];
            $respuesta["consultorio"] = $medico["consultorio"];
        }
    }

    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/menu-medico.html";
}

if ($rol === "paciente") {

    $sql = "SELECT
                p.id_paciente,
                p.id_usuario,
                p.fecha_nacimiento,
                p.sexo,
                p.telefono,
                p.direccion
            FROM pacientes p
            WHERE p.id_usuario = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        $idUsuario = (int)$usuario["id_usuario"];

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);
        $paciente = mysqli_fetch_assoc($resultado);

        mysqli_stmt_close($stmt);

        if ($paciente) {

            $respuesta["id_paciente"] = (int)$paciente["id_paciente"];
            $respuesta["fecha_nacimiento"] = $paciente["fecha_nacimiento"];
            $respuesta["sexo"] = $paciente["sexo"];
            $respuesta["telefono"] = $paciente["telefono"];
            $respuesta["direccion"] = $paciente["direccion"];
        }
    }

    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/menu-paciente.html";
}

if ($rol === "administrador") {

    $sql = "SELECT
                a.id_administrador,
                a.id_usuario
            FROM administradores a
            WHERE a.id_usuario = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        $idUsuario = (int)$usuario["id_usuario"];

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);
        $administrador = mysqli_fetch_assoc($resultado);

        mysqli_stmt_close($stmt);

        if ($administrador) {

            $respuesta["id_administrador"] =
                (int)$administrador["id_administrador"];
        }
    }

    $respuesta["pagina_inicio"] =
        "https://raulavm.somos4a.org/citasWeb/menu-administrador.html";
}

if ($rol === "personal_asistencia_medica") {

    $sql = "SELECT
                id_personal,
                id_usuario
            FROM personal_asistencia_medica
            WHERE id_usuario = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        $idUsuario = (int)$usuario["id_usuario"];

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $resultado = mysqli_stmt_get_result($stmt);
        $personal = mysqli_fetch_assoc($resultado);

        mysqli_stmt_close($stmt);

        if ($personal) {

            $respuesta["id_personal"] =(int)$personal["id_personal"];
        }
    }

    $respuesta["pagina_inicio"] ="https://raulavm.somos4a.org/citasWeb/empleado.html";
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

mysqli_close($conn);

?>