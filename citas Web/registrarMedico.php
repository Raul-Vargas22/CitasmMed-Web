<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

require_once __DIR__ . "/config/conexion.php";

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido', 405);
    }

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception('Error de configuración de conexión', 500);
    }

    // Leer datos enviados por POST (FormData o JSON)
    $input = $_POST;
    if (empty($input)) {
        $raw = file_get_contents("php://input");
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }

    $idUsuario       = isset($input['id_usuario']) && $input['id_usuario'] !== '' ? (int)$input['id_usuario'] : null;
    $nombre          = trim($input['nombre'] ?? '');
    $apellidos       = trim($input['apellidos'] ?? '');
    $correo          = trim($input['correo'] ?? '');
    $contrasena      = $input['contrasena'] ?? $input['password'] ?? '';
    $idEspecialidad  = isset($input['id_especialidad']) && $input['id_especialidad'] !== '' ? (int)$input['id_especialidad'] : 0;
    $cedulaProfesional = trim($input['cedula_profesional'] ?? $input['cedula'] ?? '');
    $telefono        = trim($input['telefono'] ?? '');

    if ($idEspecialidad <= 0) {
        throw new Exception('Debes seleccionar una especialidad válida', 400);
    }

    // Verificar que la especialidad exista
    $stmtEsp = $conn->prepare("SELECT id_especialidad FROM especialidades WHERE id_especialidad = ? LIMIT 1");
    if (!$stmtEsp) {
        throw new Exception('Error al validar especialidad', 500);
    }
    $stmtEsp->bind_param("i", $idEspecialidad);
    $stmtEsp->execute();
    $resEsp = $stmtEsp->get_result();
    if (!$resEsp || $resEsp->num_rows === 0) {
        $stmtEsp->close();
        throw new Exception('La especialidad seleccionada no existe', 404);
    }
    $stmtEsp->close();

    $conn->begin_transaction();

    // Caso 1: Se pasa un id_usuario ya existente
    if ($idUsuario !== null && $idUsuario > 0) {
        $stmtUsr = $conn->prepare("SELECT id_usuario, rol FROM usuarios WHERE id_usuario = ? LIMIT 1");
        if (!$stmtUsr) {
            throw new Exception('Error al consultar usuario', 500);
        }
        $stmtUsr->bind_param("i", $idUsuario);
        $stmtUsr->execute();
        $resUsr = $stmtUsr->get_result();
        $usr = $resUsr ? $resUsr->fetch_assoc() : null;
        $stmtUsr->close();

        if (!$usr) {
            throw new Exception('El usuario indicado no existe', 404);
        }

        // Actualizar rol a 'medico' si no lo tiene
        if ($usr['rol'] !== 'medico') {
            $stmtRol = $conn->prepare("UPDATE usuarios SET rol = 'medico' WHERE id_usuario = ?");
            if (!$stmtRol) {
                throw new Exception('Error al actualizar rol de usuario', 500);
            }
            $stmtRol->bind_param("i", $idUsuario);
            $stmtRol->execute();
            $stmtRol->close();
        }
    } else {
        // Caso 2: Crear nuevo usuario con rol 'medico'
        if ($nombre === '' || $apellidos === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($contrasena) < 6) {
            throw new Exception('Completa nombre, apellidos, correo válido y contraseña (mínimo 6 caracteres)', 400);
        }

        // Verificar correo duplicado
        $stmtCheck = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1");
        if (!$stmtCheck) {
            throw new Exception('Error al verificar correo', 500);
        }
        $stmtCheck->bind_param("s", $correo);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();
        if ($resCheck && $resCheck->num_rows > 0) {
            $stmtCheck->close();
            throw new Exception('Ya existe un usuario registrado con ese correo', 409);
        }
        $stmtCheck->close();

        $hashPass = password_hash($contrasena, PASSWORD_DEFAULT);
        $rolMedico = 'medico';
        $estadoActivo = 1;

        $stmtInsUsr = $conn->prepare("
            INSERT INTO usuarios (nombre, apellidos, correo, contrasena, rol, estado)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if (!$stmtInsUsr) {
            throw new Exception('Error al crear usuario', 500);
        }
        $stmtInsUsr->bind_param("sssssi", $nombre, $apellidos, $correo, $hashPass, $rolMedico, $estadoActivo);
        $stmtInsUsr->execute();
        $idUsuario = (int)$conn->insert_id;
        $stmtInsUsr->close();
    }

    // Evitar duplicar registro en medicos para el mismo id_usuario
    $stmtMedExist = $conn->prepare("SELECT id_medico FROM medicos WHERE id_usuario = ? LIMIT 1");
    if (!$stmtMedExist) {
        throw new Exception('Error al verificar registro de médico', 500);
    }
    $stmtMedExist->bind_param("i", $idUsuario);
    $stmtMedExist->execute();
    $resMedExist = $stmtMedExist->get_result();
    if ($resMedExist && $resMedExist->num_rows > 0) {
        $stmtMedExist->close();
        throw new Exception('Este usuario ya está registrado como médico', 409);
    }
    $stmtMedExist->close();

    // Insertar en tabla medicos
    // Ajusta los nombres de columnas si tu tabla medicos usa otros nombres (ej. cedula vs cedula_profesional)
    $stmtMed = $conn->prepare("
        INSERT INTO medicos (id_usuario, id_especialidad, cedula_profesional, telefono)
        VALUES (?, ?, ?, ?)
    ");
    if (!$stmtMed) {
        throw new Exception('Error al preparar inserción de médico', 500);
    }
    $stmtMed->bind_param("iiss", $idUsuario, $idEspecialidad, $cedulaProfesional, $telefono);
    $stmtMed->execute();
    $idMedico = (int)$conn->insert_id;
    $stmtMed->close();

    $conn->commit();

    http_response_code(201);
    echo json_encode([
        "exito" => true,
        "mensaje" => "Médico registrado correctamente",
        "id_medico" => $idMedico,
        "id_usuario" => $idUsuario
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    if (isset($conn) && ($conn instanceof mysqli) && $conn->errno === 0) {
        // Solo hacer rollback si hay transacción activa
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
    }

    $codigo = in_array($e->getCode(), [400, 401, 403, 404, 405, 409], true) ? $e->getCode() : 500;
    $mensaje = $codigo === 500 ? "Error interno del servidor" : $e->getMessage();
    http_response_code($codigo);
    echo json_encode([
        "exito" => false,
        "mensaje" => $mensaje,
        "error" => $mensaje
    ], JSON_UNESCAPED_UNICODE);
}