<?php

require_once __DIR__ . "/verificar-paciente.php";

$mensaje = "";
$tipoMensaje = "";

if (isset($_GET["registro"]) && $_GET["registro"] === "exitoso") {
    $mensaje = "Tu cita médica se registró correctamente.";
    $tipoMensaje = "success";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $idEspecialidad = isset($_POST["id_especialidad"]) ? (int)$_POST["id_especialidad"] : 0;
    $idMedico = isset($_POST["id_medico"]) ? (int)$_POST["id_medico"] : 0;
    $idHorario = isset($_POST["id_horario"]) ? (int)$_POST["id_horario"] : 0;
    $telefono = trim($_POST["telefono"] ?? "");
    $motivo = trim($_POST["motivo"] ?? "");
    $privacidad = isset($_POST["privacidad"]);

    if (
        $idEspecialidad <= 0 ||
        $idMedico <= 0 ||
        $idHorario <= 0 ||
        !preg_match("/^[0-9]{10}$/", $telefono) ||
        $motivo === "" ||
        !$privacidad
    ) {
        $mensaje = "Verifica los datos del formulario. Todos los campos son obligatorios.";
        $tipoMensaje = "danger";

    } else {

        mysqli_begin_transaction($conn);

        $sqlHorario = "SELECT h.id_horario, h.id_medico, h.fecha, h.hora FROM horarios h INNER JOIN medicos m ON h.id_medico = m.id_medico WHERE h.id_horario = ? AND h.id_medico = ? AND m.id_especialidad = ? AND h.estado = 1 AND h.fecha >= CURDATE() FOR UPDATE";

        $stmtHorario = mysqli_prepare($conn, $sqlHorario);

        if (!$stmtHorario) {

            mysqli_rollback($conn);
            $mensaje = "No se pudo validar el horario seleccionado.";
            $tipoMensaje = "danger";

        } else {

            mysqli_stmt_bind_param(
                $stmtHorario,
                "iii",
                $idHorario,
                $idMedico,
                $idEspecialidad
            );

            mysqli_stmt_execute($stmtHorario);

            $resultadoHorario = mysqli_stmt_get_result($stmtHorario);
            $datosHorario = mysqli_fetch_assoc($resultadoHorario);

            mysqli_stmt_close($stmtHorario);

            if (!$datosHorario) {

                mysqli_rollback($conn);
                $mensaje = "El horario seleccionado no está disponible. Selecciona otro.";
                $tipoMensaje = "danger";

            } else {

                $fechaCita = $datosHorario["fecha"];
                $horaCita = $datosHorario["hora"];

                $sqlOcupado = "SELECT id_cita FROM citas WHERE id_medico = ? AND fecha = ? AND hora = ?  AND estado <> 'cancelada' LIMIT 1";

                $stmtOcupado = mysqli_prepare($conn, $sqlOcupado);

                if (!$stmtOcupado) {

                    mysqli_rollback($conn);
                    $mensaje = "No se pudo comprobar la disponibilidad.";
                    $tipoMensaje = "danger";

                } else {

                    mysqli_stmt_bind_param(
                        $stmtOcupado,
                        "iss",
                        $idMedico,
                        $fechaCita,
                        $horaCita
                    );

                    mysqli_stmt_execute($stmtOcupado);

                    $resultadoOcupado = mysqli_stmt_get_result($stmtOcupado);
                    $citaOcupada = mysqli_fetch_assoc($resultadoOcupado);

                    mysqli_stmt_close($stmtOcupado);

                    if ($citaOcupada) {

                        mysqli_rollback($conn);
                        $mensaje = "Este horario acaba de ser ocupado. Selecciona otro.";
                        $tipoMensaje = "danger";

                    } else {

                        $sqlInsertar = "INSERT INTO citas (id_paciente, id_medico, fecha, hora, motivo, estado) VALUES (?, ?, ?, ?, ?, 'pendiente')";

                        $stmtInsertar = mysqli_prepare($conn, $sqlInsertar);

                        if (!$stmtInsertar) {

                            mysqli_rollback($conn);
                            $mensaje = "No se pudo preparar el registro de la cita.";
                            $tipoMensaje = "danger";

                        } else {

                            mysqli_stmt_bind_param(
                                $stmtInsertar,
                                "iisss",
                                $idPaciente,
                                $idMedico,
                                $fechaCita,
                                $horaCita,
                                $motivo
                            );

                            if (mysqli_stmt_execute($stmtInsertar)) {

                                $sqlTelefono = "UPDATE pacientes
                                                SET telefono = ?
                                                WHERE id_paciente = ?";

                                $stmtTelefono = mysqli_prepare($conn, $sqlTelefono);

                                if ($stmtTelefono) {

                                    mysqli_stmt_bind_param(
                                        $stmtTelefono,
                                        "si",
                                        $telefono,
                                        $idPaciente
                                    );

                                    if (mysqli_stmt_execute($stmtTelefono)) {

                                        mysqli_stmt_close($stmtTelefono);
                                        mysqli_stmt_close($stmtInsertar);

                                        mysqli_commit($conn);

                                        header("Location: solicitar-cita.php?registro=exitoso");
                                        exit;

                                    } else {

                                        mysqli_stmt_close($stmtTelefono);
                                        mysqli_stmt_close($stmtInsertar);
                                        mysqli_rollback($conn);

                                        $mensaje = "No se pudo guardar el teléfono del paciente.";
                                        $tipoMensaje = "danger";
                                    }

                                } else {

                                    mysqli_stmt_close($stmtInsertar);
                                    mysqli_rollback($conn);

                                    $mensaje = "No se pudo actualizar la información del paciente.";
                                    $tipoMensaje = "danger";
                                }

                            } else {

                                mysqli_stmt_close($stmtInsertar);
                                mysqli_rollback($conn);

                                $mensaje = "No se pudo registrar la cita. Es posible que el horario ya esté ocupado.";
                                $tipoMensaje = "danger";
                            }
                        }
                    }
                }
            }
        }
    }
}

$sqlEspecialidades = "SELECT id_especialidad, nombre
                      FROM especialidades
                      WHERE estado = 1
                      ORDER BY nombre";

$resultadoEspecialidades = mysqli_query($conn, $sqlEspecialidades);

$sqlMedicos = "SELECT
                    m.id_medico,
                    m.id_especialidad,
                    u.nombre,
                    u.apellidos
               FROM medicos m
               INNER JOIN usuarios u
                    ON m.id_usuario = u.id_usuario
               INNER JOIN especialidades e
                    ON m.id_especialidad = e.id_especialidad
               WHERE u.estado = 1
               AND u.rol = 'medico'
               AND e.estado = 1
               ORDER BY u.nombre";

$resultadoMedicos = mysqli_query($conn, $sqlMedicos);

$sqlHorarios = "SELECT
                    h.id_horario,
                    h.id_medico,
                    h.fecha,
                    h.hora
                FROM horarios h
                WHERE h.estado = 1
                AND h.fecha >= CURDATE()
                AND NOT EXISTS (
                    SELECT 1
                    FROM citas c
                    WHERE c.id_medico = h.id_medico
                    AND c.fecha = h.fecha
                    AND c.hora = h.hora
                    AND c.estado <> 'cancelada'
                )
                ORDER BY h.fecha, h.hora";

$resultadoHorarios = mysqli_query($conn, $sqlHorarios);

$fechaActual = date("Y-m-d");

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar cita | CITASMED</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/paciente.css">
</head>

<body>

<div class="app-container">

    <header class="top-header">
        <strong>Solicitar cita</strong>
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

                <a href="inicio.php" class="menu-link">
                    <i class="bi bi-house-door"></i>
                    <span>Inicio</span>
                </a>

                <a href="solicitar-cita.php" class="menu-link active">
                    <i class="bi bi-clipboard2-check"></i>
                    <span>Solicitar cita</span>
                </a>

                <a href="mis-citas.php" class="menu-link">
                    <i class="bi bi-calendar3"></i>
                    <span>Mis citas</span>
                </a>

                <a href="medicos-horarios.php" class="menu-link">
                    <i class="bi bi-heart-pulse"></i>
                    <span>Médicos y horarios</span>
                </a>

            </nav>

            <div class="sidebar-bottom">

                <a href="../cerrar-sesion.php" class="logout-link">
                    <i class="bi bi-box-arrow-left"></i>
                    Cerrar sesión
                </a>

                <div class="user-card">
                    <div class="user-avatar">PA</div>

                    <div>
                        <strong>
                            <?php
                            echo htmlspecialchars(
                                $paciente["nombre"] . " " . $paciente["apellidos"],
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>
                        </strong>
                        <small>Paciente</small>
                    </div>
                </div>

            </div>

        </aside>

        <main class="main-content">

            <div class="clinic-header">

                <span>
                    Clínica Sagrado Corazón · Gestión de citas médicas
                </span>

                <div class="header-user">
                    <span class="patient-badge">Paciente</span>
                    <div class="header-avatar"></div>
                </div>

            </div>

            <section class="appointment-content">

                <a href="inicio.php" class="back-link">
                    <i class="bi bi-arrow-left"></i>
                    Regresar al panel
                </a>

                <div class="appointment-heading">

                    <h1>Solicitar cita</h1>

                    <p>
                        Registra una nueva cita médica de forma rápida y ordenada.
                    </p>

                </div>

                <?php if ($mensaje !== "") { ?>

                    <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>

                <?php } ?>

                <div class="appointment-banner">

                    <div class="banner-text">
                        <small>NUEVA CITA</small>

                        <h2>Encuentra el horario ideal</h2>

                        <p>
                            Selecciona especialidad, médico y disponibilidad.
                        </p>
                    </div>

                    <div class="banner-image"></div>

                </div>

                <form class="appointment-form" id="formularioCita" method="POST" action="solicitar-cita.php">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label for="especialidad" class="form-label">
                                Especialidad *
                            </label>

                            <select id="especialidad" name="id_especialidad" class="form-select" required>

                                <option value="" selected disabled>
                                    Seleccionar especialidad
                                </option>

                                <?php
                                if ($resultadoEspecialidades) {
                                    while ($especialidad = mysqli_fetch_assoc($resultadoEspecialidades)) {
                                ?>

                                    <option value="<?php echo $especialidad["id_especialidad"]; ?>">
                                        <?php echo htmlspecialchars($especialidad["nombre"], ENT_QUOTES, "UTF-8"); ?>
                                    </option>

                                <?php
                                    }
                                }
                                ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label for="medico" class="form-label">
                                Médico *
                            </label>

                            <select id="medico" name="id_medico" class="form-select" required disabled>

                                <option value="" selected disabled>
                                    Primero selecciona una especialidad
                                </option>

                                <?php
                                if ($resultadoMedicos) {
                                    while ($medico = mysqli_fetch_assoc($resultadoMedicos)) {
                                ?>

                                    <option
                                        value="<?php echo $medico["id_medico"]; ?>"
                                        data-especialidad="<?php echo $medico["id_especialidad"]; ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $medico["nombre"] . " " . $medico["apellidos"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );
                                        ?>

                                    </option>

                                <?php
                                    }
                                }
                                ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label for="fecha" class="form-label">
                                Fecha *
                            </label>

                            <input
                                type="date"
                                id="fecha"
                                name="fecha"
                                class="form-control"
                                min="<?php echo $fechaActual; ?>"
                                required
                                disabled>

                        </div>

                        <div class="col-md-6">

                            <label for="horario" class="form-label">
                                Horario disponible *
                            </label>

                            <select id="horario" name="id_horario" class="form-select" required disabled>

                                <option value="" selected disabled>
                                    Primero selecciona médico y fecha
                                </option>

                                <?php
                                if ($resultadoHorarios) {
                                    while ($horario = mysqli_fetch_assoc($resultadoHorarios)) {
                                ?>

                                    <option
                                        value="<?php echo $horario["id_horario"]; ?>"
                                        data-medico="<?php echo $horario["id_medico"]; ?>"
                                        data-fecha="<?php echo $horario["fecha"]; ?>">

                                        <?php echo date("H:i", strtotime($horario["hora"])) . " h"; ?>

                                    </option>

                                <?php
                                    }
                                }
                                ?>

                            </select>

                        </div>

                        <div class="col-12">

                            <label for="telefono" class="form-label">
                                Número de teléfono *
                            </label>

                            <input
                                type="tel"
                                id="telefono"
                                name="telefono"
                                class="form-control"
                                placeholder="Ej. 771 350 1991"
                                pattern="[0-9]{10}"
                                maxlength="10"
                                inputmode="numeric"
                                title="Ingresa un número de teléfono de 10 dígitos, sin espacios"
                                required>

                        </div>

                        <div class="col-12">

                            <label for="motivo" class="form-label">
                                Motivo de la consulta *
                            </label>

                            <textarea id="motivo" name="motivo" class="form-control" rows="3" placeholder="Describe brevemente el motivo" required></textarea>

                        </div>

                    </div>

                    <div class="privacy-notice">

                        <input type="checkbox" id="privacidad" name="privacidad" value="1" required>

                        <i class="bi bi-shield-check"></i>

                        <div class="privacy-text">

                            <strong>Aviso de privacidad</strong>

                            <p>
                                He leido y acepto el tratamiento de mis datos
                                personales para gestionar esta cita medica.
                            </p>

                        </div>

                        <a href="" class="privacy-link">
                            Aviso completo
                        </a>

                    </div>

                    <div class="form-actions">

                        <a href="inicio.php" class="btn-cancel">
                            Cancelar
                        </a>

                        <button type="submit" class="btn-confirm">
                            Confirmar cita
                        </button>

                    </div>

                </form>

            </section>

        </main>

    </div>

</div>

<script>

const especialidad = document.getElementById("especialidad");
const medico = document.getElementById("medico");
const fecha = document.getElementById("fecha");
const horario = document.getElementById("horario");
const telefono = document.getElementById("telefono");
const formulario = document.getElementById("formularioCita");

const opcionesMedicos = Array.from(medico.options).slice(1);
const opcionesHorarios = Array.from(horario.options).slice(1);



especialidad.addEventListener("change", function () {

    medico.innerHTML = '<option value="" selected disabled>Seleccionar médico</option>';

    fecha.value = "";
    fecha.disabled = true;

    horario.innerHTML = '<option value="" selected disabled>Primero selecciona médico y fecha</option>';
    horario.disabled = true;

    opcionesMedicos.forEach(function (opcion) {

        if (opcion.dataset.especialidad === especialidad.value) {
            medico.appendChild(opcion.cloneNode(true));
        }

    });

    medico.disabled = medico.options.length <= 1;

    if (medico.disabled) {
        medico.innerHTML = '<option value="" selected disabled>No hay medicos disponibles </option>';
    }

});


medico.addEventListener("change", function () {

    fecha.value = "";
    fecha.disabled = false;

    horario.innerHTML = '<option value="" selected disabled>Selecciona una fecha</option>';
    horario.disabled = true;

});

fecha.addEventListener("change", function () {

    horario.innerHTML = '<option value="" selected disabled>Seleccionar horario</option>';

    let horariosEncontrados = 0;

    opcionesHorarios.forEach(function (opcion) {

        if (
            opcion.dataset.medico === medico.value &&
            opcion.dataset.fecha === fecha.value
        ) {

            horario.appendChild(opcion.cloneNode(true));
            horariosEncontrados++;

        }

    });

    if (horariosEncontrados > 0) {

        horario.disabled = false;

    } else {

        horario.innerHTML = '<option value="" selected disabled>No hay horarios disponibles para esta fecha</option>';
        horario.disabled = true;

    }

});

const parametros = new URLSearchParams(window.location.search);
const idMedicoInicial = parametros.get("id_medico");
const fechaInicial = parametros.get("fecha");
const idHorarioInicial = parametros.get("id_horario");

if (idMedicoInicial && fechaInicial && idHorarioInicial) {

    const medicoInicial = opcionesMedicos.find(function(opcion) {
        return opcion.value === idMedicoInicial;
    });

    if (medicoInicial) {

        especialidad.value = medicoInicial.dataset.especialidad;
        especialidad.dispatchEvent(new Event("change"));

        medico.value = idMedicoInicial;
        medico.dispatchEvent(new Event("change"));

        fecha.value = fechaInicial;
        fecha.dispatchEvent(new Event("change"));

        horario.value = idHorarioInicial;

    }

}

telefono.addEventListener("input", function () {
    telefono.value = telefono.value.replace(/[^0-9]/g, "").slice(0, 10);
});

formulario.addEventListener("submit", function (evento) {

    if (!formulario.checkValidity()) {
        evento.preventDefault();
        formulario.reportValidity();
    }

});

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
