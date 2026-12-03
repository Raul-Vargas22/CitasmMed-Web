<?php
require_once __DIR__ . '/conexion.php';

date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    session_name('CITASMED_EMPLEADO');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

header('Cache-Control: no-store, private');

function responder($datos, int $estado = 200): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fallar(string $mensaje, int $estado = 400): void
{
    responder(['exito' => false, 'mensaje' => $mensaje], $estado);
}

function exigirMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        header('Allow: ' . $metodo);
        fallar('Método no permitido.', 405);
    }
}

function exigirEmpleado(): void
{
    $direccion = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($direccion, ['127.0.0.1', '::1'], true)) {
        fallar('Este módulo sin inicio de sesión solo está disponible desde XAMPP local.', 403);
    }
}

function tokenFormulario(): string
{
    if (empty($_SESSION['token_formulario'])) {
        $_SESSION['token_formulario'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['token_formulario'];
}

function leerDatos(): array
{
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        fallar('Los datos enviados no son válidos.');
    }
    return $datos;
}

function validarToken(bool $comprobarEscritura = true): void
{
    $recibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($recibido) || !hash_equals(tokenFormulario(), $recibido)) {
        fallar('La sesión del formulario no es válida. Actualiza la página.', 403);
    }
    if ($comprobarEscritura && getenv('CITASMED_SOLO_LECTURA') === '1') {
        fallar('La conexión está en modo de solo lectura.', 403);
    }
}

function consultar(string $sql, string $tipos = '', ...$valores): mysqli_stmt
{
    $stmt = conectar()->prepare($sql);
    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$valores);
    }
    $stmt->execute();
    return $stmt;
}

function filas(string $sql, string $tipos = '', ...$valores): array
{
    $stmt = consultar($sql, $tipos, ...$valores);
    $datos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $datos;
}

function unaFila(string $sql, string $tipos = '', ...$valores): ?array
{
    $filas = filas($sql, $tipos, ...$valores);
    return $filas[0] ?? null;
}

function cantidad(string $sql): int
{
    return (int) (unaFila($sql)['total'] ?? 0);
}

function nombreMedico(string $nombre): string
{
    $nombre = trim(preg_replace('/\s+Prueba$/iu', '', $nombre));
    return preg_match('/^Dr(?:a)?\.\s+/iu', $nombre) ? $nombre : 'Dr. ' . $nombre;
}

function fechaValida(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));
    return checkdate($mes, $dia, $anio);
}

function largoTexto(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto) : strlen($texto);
}
