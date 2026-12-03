<?php
require_once __DIR__ . '/../config/funciones.php';
exigirEmpleado();
$carpeta = __DIR__ . '/../uploads/perfiles/';
$tipos = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    foreach ($tipos as $extension => $mime) {
        $ruta = $carpeta . 'perfil_empleado.' . $extension;
        if (is_file($ruta)) {
            header('Content-Type: ' . $mime);
            header('X-Content-Type-Options: nosniff');
            readfile($ruta);
            exit;
        }
    }
    http_response_code(404);
    exit;
}

exigirMetodo('POST');
validarToken();
$archivo = $_FILES['foto'] ?? null;
if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 2 * 1024 * 1024) {
    fallar('Selecciona una imagen válida de máximo 2 MB.');
}
if (!is_uploaded_file($archivo['tmp_name'])) {
    fallar('No se pudo validar el archivo.');
}
$finfo = new finfo(FILEINFO_MIME_TYPE);
$tipo = $finfo->file($archivo['tmp_name']);
$extension = array_search($tipo, $tipos, true);
if ($extension === false || @getimagesize($archivo['tmp_name']) === false) {
    fallar('Solo se permiten imágenes JPG, PNG o WEBP.');
}
if (!is_dir($carpeta) || !is_writable($carpeta)) {
    fallar('La carpeta de fotografías no permite guardar archivos.', 500);
}
$destino = $carpeta . 'perfil_empleado.' . $extension;
if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
    fallar('No se pudo guardar la fotografía.', 500);
}
foreach ($tipos as $otraExtension => $_) {
    if ($otraExtension !== $extension) {
        $otra = $carpeta . 'perfil_empleado.' . $otraExtension;
        if (is_file($otra)) {
            unlink($otra);
        }
    }
}
responder(['exito' => true, 'mensaje' => 'Fotografía guardada correctamente.']);
