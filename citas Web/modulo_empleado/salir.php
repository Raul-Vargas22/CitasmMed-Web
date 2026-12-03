<?php
session_name('CITASMED_EMPLEADO');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $datosCookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $datosCookie['path'], $datosCookie['domain'], $datosCookie['secure'], $datosCookie['httponly']);
}
session_destroy();
header('Cache-Control: no-store, private');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Salir | CITASMED</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="card shadow-sm col-12 col-sm-9 col-md-7 col-lg-5">
            <div class="card-body p-4 text-center">
                <img src="assets/logo-oficial.webp" width="54" height="54" class="object-fit-contain mb-3" alt="Logo CITASMED">
                <h1 class="h4">Saliste de CITASMED</h1>
                <p class="text-secondary">Cerraste la sesión local de este módulo.</p>
                <a href="empleado.html" class="btn btn-outline-primary">Volver a Empleado</a>
            </div>
        </div>
    </main>
</body>
</html>
