<?php
require_once __DIR__ . "/verificar-paciente.php";

$nombrePaciente = trim($paciente["nombre"] . " " . $paciente["apellidos"]);

$iniciales = "";

$partesNombre = explode(" ", $nombrePaciente);

foreach ($partesNombre as $parte) {
    if ($parte !== "") {
        $iniciales .= strtoupper(substr($parte, 0, 1));
    }

    if (strlen($iniciales) >= 2) {
        break;
    }
}

$meses = [1 => "enero", 2 => "febrero", 3 => "marzo", 4 => "abril", 5 => "mayo", 6 => "junio", 7 => "julio", 8 => "agosto", 9 => "septiembre", 10 => "octubre", 11 => "noviembre", 12 => "diciembre"];

$sql = "SELECT c.id_cita, c.fecha, c.hora, c.motivo, c.estado, u.nombre AS nombre_medico, u.apellidos AS apellidos_medico, e.nombre AS especialidad FROM citas c INNER JOIN medicos m ON c.id_medico = m.id_medico INNER JOIN usuarios u ON m.id_usuario = u.id_usuario INNER JOIN especialidades e ON m.id_especialidad = e.id_especialidad WHERE c.id_paciente = ? AND c.estado IN ('pendiente', 'confirmada') AND TIMESTAMP(c.fecha, c.hora) >= NOW()  ORDER BY c.fecha ASC, c.hora ASC LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);

$cita = null;

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $idPaciente);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $cita = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($stmt);
}

if ($cita) {
    $fecha = new DateTime($cita["fecha"]);
    $diaCita = $fecha->format("j");
    $mesCita = $meses[(int)$fecha->format("n")];
    $anioCita = $fecha->format("Y");
    $horaCita = date("H:i", strtotime($cita["hora"]));
    $nombreMedico = trim($cita["nombre_medico"] . " " . $cita["apellidos_medico"]);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio | CITASMED</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/paciente.css">
</head>

<body>

<div class="app-container">

    <header class="top-header">
        <strong>Inicio</strong>
        <span>Paciente · Web</span>
    </header>

    <div class="main-layout">

        <aside class="sidebar">

            <div class="logo">
                <img src="../img/logo.png" alt="Logo CITASMED" style="width: 46px !important; height: 46px !important; max-width: 46px; object-fit: contain; display: block;">
                <span>CITASMED</span>
            </div>

            <div class="active-profile">
                <small>PERFIL ACTIVO</small>
                <strong>Paciente</strong>
            </div>

            <nav class="sidebar-menu">

                <a href="inicio.php" class="menu-link active">
                    <i class="bi bi-house-door"></i>
                    <span>Inicio</span>
                </a>

                <a href="solicitar-cita.php" class="menu-link">
                    <i class="bi bi-clipboard2-check"></i>
                    <span>Solicitar cita</span>
                </a>

                <a href="mis-citas.php" class="menu-link">
                    <i class="bi bi-calendar3"></i>
                    <span>Mis citas</span>
                </a>

                <a href="medicos-horarios.php" class="menu-link">
                    <i class="bi bi-heart-pulse"></i>
                    <span>Medicos y horarios</span>
                </a>

            </nav>

            <div class="sidebar-bottom">

                <a href="../cerrar-sesion.php" class="logout-link">
                    <i class="bi bi-box-arrow-left"></i>
                    Cerrar sesion
                </a>

                <div class="user-card">
                    <div class="user-avatar">
                        <?php echo htmlspecialchars($iniciales); ?>
                    </div>

                    <div>
                        <strong>
                            <?php echo htmlspecialchars($nombrePaciente); ?>
                        </strong>
                        <small>Paciente</small>
                    </div>
                </div>

            </div>

        </aside>

        <main class="main-content">

            <div class="clinic-header">

                <span>
                    Clinica Sagrado Corazon · Gestion de citas medicas
                </span>

                <div class="header-user">
                    <span class="patient-badge">Paciente</span>
                    <div class="header-avatar"></div>
                </div>

            </div>

            <section class="dashboard">

                <div class="welcome-section">

                    <div>
                        <small class="section-label">PANEL DE PACIENTE</small>

                        <h1>Bienvenido al panel de paciente</h1>

                        <p>
                            Consulta disponibilidad y administra tus citas medicas.
                        </p>
                    </div>

                    <a href="solicitar-cita.php" class="btn-new-appointment">
                        <i class="bi bi-plus-lg"></i>
                        Nueva cita
                    </a>

                </div>

                <div class="row g-3 main-cards">

                    <div class="col-lg-8">

                        <div class="next-appointment">

                            <span class="appointment-label">PROXIMA CITA</span>
                            <?php if ($cita): ?>

                                <div class="appointment-summary">

                                    <div class="appointment-doctor">

                                        <div class="doctor-avatar">
                                            <i class="bi bi-person-badge-fill"></i>
                                        </div>

                                        <div class="doctor-info">
                                            <h4><?php echo htmlspecialchars($nombreMedico); ?></h4>
                                            <span><?php echo htmlspecialchars($cita["especialidad"]); ?></span>
                                        </div>

                                        <span class="appointment-status">
                                            <?php echo htmlspecialchars(ucfirst($cita["estado"])); ?>
                                        </span>

                                    </div>

                                    <div class="appointment-details">

                                        <div>
                                            <small>FECHA</small>
                                            <strong>
                                                <?php echo $diaCita . " de " . $mesCita . " de " . $anioCita; ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <small>HORA</small>
                                            <strong>
                                                <?php echo htmlspecialchars($horaCita); ?> h
                                            </strong>
                                        </div>

                                        <a href="mis-citas.php" class="btn-consult">
                                            Consultar cita
                                        </a>

                                    </div>

                                </div>

                            <?php else: ?>
                                <div class="text-center py-4">

                                    <i class="bi bi-calendar2-x" style="font-size: 2.5rem;"></i>

                                    <h4 class="mt-3">No tienes citas próximas</h4>

                                    <p>
                                        Cuando solicites una cita médica, podrás consultar
                                        aquí los detalles de tu próxima consulta.
                                    </p>

                                    <a href="solicitar-cita.php" class="btn-consult">
                                        Solicitar una cita
                                    </a>

                                </div>

                            <?php endif; ?>


                        </div>

                    </div>

                    <div class="col-lg-4">

                        <div class="medical-consultation">

                            <div class="search-icon">
                                <i class="bi bi-search"></i>
                            </div>

                            <h3>Consulta medica</h3>

                            <p>
                                Revisa medicos, especialidades y horarios disponibles.
                            </p>

                            <a href="medicos-horarios.php">
                                Consultar disponibilidad
                                <i class="bi bi-arrow-right"></i>
                            </a>

                        </div>

                    </div>

                </div>

                <section class="available-functions">

                    <h2>Funciones disponibles</h2>

                    <div class="row g-3">

                        <div class="col-md-4">

                            <a href="solicitar-cita.php" class="function-card">
                                <i class="bi bi-clipboard2-check"></i>
                                <strong>Solicitar cita</strong>
                                <i class="bi bi-chevron-right arrow"></i>
                            </a>

                        </div>

                        <div class="col-md-4">

                            <a href="mis-citas.php" class="function-card">
                                <i class="bi bi-calendar3"></i>
                                <strong>Mis citas</strong>
                                <i class="bi bi-chevron-right arrow"></i>
                            </a>

                        </div>

                        <div class="col-md-4">

                            <a href="medicos-horarios.php" class="function-card">
                                <i class="bi bi-heart-pulse"></i>
                                <strong>Medicos y horarios</strong>
                                <i class="bi bi-chevron-right arrow"></i>
                            </a>

                        </div>

                    </div>

                </section>

            </section>

        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
