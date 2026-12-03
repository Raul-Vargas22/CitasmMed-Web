<?php
require_once __DIR__ . '/../config/funciones.php';
exigirMetodo('GET');
exigirEmpleado();
responder([
    'exito' => true,
    'nombre' => 'Personal de asistencia médica',
    'token' => tokenFormulario(),
]);
