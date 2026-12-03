<?php
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

mysqli_report(MYSQLI_REPORT_OFF);

require_once __DIR__ . "/config/conexion.php";

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Método no permitido", 405);
    }

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("Error de configuración de conexión a la base de datos", 500);
    }

    // Soporta tanto FormData ($_POST) como cuerpo JSON
    $input = $_POST;
    if (empty($input)) {
        $raw = file_get_contents("php://input");
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }

    $nombre = trim($input["nombre"] ?? "");
    $descripcion = trim($input["descripcion"] ?? "");

    if ($nombre === "") {
        throw new Exception("El nombre de la especialidad es obligatorio", 400);
    }

    if (mb_strlen($nombre, "UTF-8") > 100) {
        throw new Exception("El nombre de la especialidad no puede exceder 100 caracteres", 400);
    }

    if (mb_strlen($descripcion, "UTF-8") > 255) {
        throw new Exception("La descripción no puede exceder 255 caracteres", 400);
    }

    $descripcionParam = ($descripcion !== "") ? $descripcion : null;
    $estadoActivo = 1;

    // Verificar si ya existe una especialidad activa con el mismo nombre
    $stmtCheck = $conn->prepare("
        SELECT id_especialidad, estado
        FROM especialidades
        WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(?))
        LIMIT 1
    ");
    if (!$stmtCheck) {
        throw new Exception("Error al validar especialidad duplicada", 500);
    }

    $stmtCheck->bind_param("s", $nombre);
    if (!$stmtCheck->execute()) {
        $stmtCheck->close();
        throw new Exception("Error al consultar especialidades existentes", 500);
    }

    $resCheck = $stmtCheck->get_result();
    $existente = $resCheck ? $resCheck->fetch_assoc() : null;
    $stmtCheck->close();

    if ($existente) {
        // Si estaba inactiva (estado = 0), la reactiva y actualiza descripción
        if ((int)$existente["estado"] === 0) {
            $idExistente = (int)$existente["id_especialidad"];
            $stmtReact = $conn->prepare("
                UPDATE especialidades
                SET nombre = ?, descripcion = ?, estado = 1
                WHERE id_especialidad = ?
            ");
            if (!$stmtReact) {
                throw new Exception("Error al reactivar la especialidad", 500);
            }
            $stmtReact->bind_param("ssi", $nombre, $descripcionParam, $idExistente);
            if (!$stmtReact->execute()) {
                $stmtReact->close();
                throw new Exception("No se pudo reactivar la especialidad", 500);
            }
            $stmtReact->close();

            http_response_code(200);
            echo json_encode([
                "exito" => true,
                "mensaje" => "Especialidad registrada correctamente",
                "id_especialidad" => $idExistente
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        throw new Exception("Ya existe una especialidad registrada con ese nombre", 409);
    }

    $stmtInsert = $conn->prepare("
        INSERT INTO especialidades (nombre, descripcion, estado)
        VALUES (?, ?, ?)
    ");
    if (!$stmtInsert) {
        throw new Exception("Error al preparar el registro de la especialidad", 500);
    }

    $stmtInsert->bind_param("ssi", $nombre, $descripcionParam, $estadoActivo);
    if (!$stmtInsert->execute()) {
        $stmtInsert->close();
        throw new Exception("Error al guardar la especialidad en la base de datos", 500);
    }

    $nuevoId = (int)$conn->insert_id;
    $stmtInsert->close();

    http_response_code(201);
    echo json_encode([
        "exito" => true,
        "mensaje" => "Especialidad registrada correctamente",
        "id_especialidad" => $nuevoId
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    $codigo = in_array($e->getCode(), [400, 401, 403, 404, 405, 409], true) ? $e->getCode() : 500;
    $mensaje = ($codigo === 500) ? "Error interno del servidor" : $e->getMessage();
    http_response_code($codigo);
    echo json_encode([
        "exito" => false,
        "mensaje" => $mensaje,
        "error" => $mensaje
    ], JSON_UNESCAPED_UNICODE);
}