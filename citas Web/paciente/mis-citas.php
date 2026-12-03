
<?php

require_once __DIR__ . "/verificar-paciente.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancelar_cita"])) {

    $idCita = (int)($_POST["id_cita"] ?? 0);

    $sqlCancelar = "UPDATE citas SET estado = 'cancelada' WHERE id_cita = ? AND id_paciente = ? AND estado IN ('pendiente', 'confirmada')";

    $stmtCancelar = mysqli_prepare($conn, $sqlCancelar);

    if ($stmtCancelar) {

        mysqli_stmt_bind_param($stmtCancelar, "ii", $idCita, $idPaciente);
        mysqli_stmt_execute($stmtCancelar);

        if (mysqli_stmt_affected_rows($stmtCancelar) > 0) {
            mysqli_stmt_close($stmtCancelar);
            header("Location: mis-citas.php?cancelada=1");
            exit;
        }

        $mensaje = "No se pudo cancelar la cita. Comprueba su estado.";

        mysqli_stmt_close($stmtCancelar);

    } else {
        $mensaje = "Error al procesar la cancelación.";
    }
}

if (isset($_GET["cancelada"])) {
    $mensaje = "La cita se canceló correctamente.";
}

$sql = "SELECT c.id_cita, c.fecha, c.hora, c.motivo,c.estado, u.nombre AS nombre_medico, u.apellidos AS apellidos_medico, e.nombre AS especialidad FROM citas c INNER JOIN medicos m ON c.id_medico = m.id_medico INNER JOIN usuarios u ON m.id_usuario = u.id_usuario INNER JOIN especialidades e ON m.id_especialidad = e.id_especialidad WHERE c.id_paciente = ? ORDER BY c.fecha ASC, c.hora ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit("Error al consultar las citas.");
}

mysqli_stmt_bind_param($stmt, "i", $idPaciente);
mysqli_stmt_execute($stmt);

$resultadoCitas = mysqli_stmt_get_result($stmt);

$nombrePaciente = $paciente["nombre"] . " " . $paciente["apellidos"];

$meses = [
    1 => "enero",
    2 => "febrero",
    3 => "marzo",
    4 => "abril",
    5 => "mayo",
    6 => "junio",
    7 => "julio",
    8 => "agosto",
    9 => "septiembre",
    10 => "octubre",
    11 => "noviembre",
    12 => "diciembre"
];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis citas | CITASMED</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../css/paciente.css">
</head>

<body>

<div class="app-container">

    <header class="top-header">
        <strong>Mis citas</strong>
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

                <a href="solicitar-cita.php" class="menu-link">
                    <i class="bi bi-clipboard2-check"></i>
                    <span>Solicitar cita</span>
                </a>

                <a href="mis-citas.php" class="menu-link active">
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
                            echo htmlspecialchars($nombrePaciente, ENT_QUOTES, "UTF-8");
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

            <section class="appointments-content">

                <a href="inicio.php" class="back-link">
                    <i class="bi bi-arrow-left"></i>
                    Regresar al panel
                </a>

                <div class="appointments-heading">

                    <small>GESTION DE CITAS</small>

                    <h1>Mis citas</h1>

                    <p>
                        Consulta el estado y los detalles de tus próximas citas.
                    </p>

                </div>

                <?php if ($mensaje !== "") { ?>

                    <div class="alert alert-info">
                        <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
                    </div>

                <?php } ?>

                <div class="appointments-list">

                    <?php if ($resultadoCitas && mysqli_num_rows($resultadoCitas) > 0) { ?>

                        <?php while ($cita = mysqli_fetch_assoc($resultadoCitas)) { ?>

                            <?php

                            $estado = strtolower($cita["estado"]);

                            $claseEstado = "";

                            if ($estado === "confirmada") {
                                $claseEstado = "confirmed";
                                $textoEstado = "Confirmada";

                            } elseif ($estado === "pendiente") {
                                $claseEstado = "rescheduled";
                                $textoEstado = "Pendiente";

                            } elseif ($estado === "cancelada") {
                                $textoEstado = "Cancelada";

                            } elseif ($estado === "atendida") {
                                $claseEstado = "confirmed";
                                $textoEstado = "Atendida";

                            } else {
                                $textoEstado = ucfirst($estado);
                            }

                            $numeroMes = (int)date("n", strtotime($cita["fecha"]));

                            $fechaFormateada = date("d", strtotime($cita["fecha"]))
                                . " de " . $meses[$numeroMes];

                            ?>

                            <div class="appointment-item">

                                <div class="appointment-icon">
                                    <i class="bi bi-calendar3"></i>
                                </div>

                                <div class="appointment-info">

                                    <strong>
                                        Dr.
                                        <?php
                                        echo htmlspecialchars( $cita["nombre_medico"] . " " . $cita["apellidos_medico"], ENT_QUOTES, "UTF-8");
                                        ?>
                                    </strong>

                                    <p>
                                        <?php
                                        echo htmlspecialchars($cita["especialidad"], ENT_QUOTES, "UTF-8");
                                        ?>
                                        ·
                                        <?php
                                        echo htmlspecialchars($nombrePaciente, ENT_QUOTES, "UTF-8");
                                        ?>
                                    </p>

                                    <small>
                                        <?php echo $fechaFormateada; ?>
                                        ·
                                        <?php echo date("H:i", strtotime($cita["hora"])); ?> h
                                    </small>

                                </div>

                                <span class="appointment-status <?php echo $claseEstado; ?>">
                                    <?php echo htmlspecialchars($textoEstado, ENT_QUOTES, "UTF-8"); ?>
                                </span>

                                <div class="appointment-actions">

                                    <button
                                        type="button"
                                        class="btn-detail"
                                        onclick="verDetalle(<?php echo (int)$cita['id_cita']; ?>)">
                                        Ver detalle
                                    </button>

                                    <?php if ($estado === "pendiente" || $estado === "confirmada") { ?>

                                        <form method="POST" action="mis-citas.php"
                                            onsubmit="return confirm('¿Estas seguro de que deseas cancelar esta cita?');">

                                            <input
                                                type="hidden"
                                                name="id_cita"
                                                value="<?php echo (int)$cita["id_cita"]; ?>">

                                            <button
                                                type="submit"
                                                name="cancelar_cita"
                                                value="1"
                                                class="btn-cancel-appointment">
                                                Cancelar cita
                                            </button>

                                        </form>

                                    <?php } ?>

                                </div>

                                <div id="detalle-<?php echo (int)$cita["id_cita"]; ?>" hidden>
                                    <?php echo htmlspecialchars($cita["motivo"], ENT_QUOTES, "UTF-8"); ?>
                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <div class="text-center py-5">

                            <i class="bi bi-calendar2-x" style="font-size: 3rem; color: #8aa6bd;"></i>

                            <h4 class="mt-3">Aun no hay citas para mostrar</h4>

                            <p class="text-muted">
                                Cuando solicites una cita medica, podras consultar aqui
                                su fecha, horario, medico y estado.
                            </p>

                            <a href="solicitar-cita.php" class="btn btn-primary mt-2">
                                <i class="bi bi-plus-circle"></i>
                                Solicitar cita
                            </a>

                        </div>

                    <?php } ?>

                </div>

            </section>

        </main>

    </div>

</div>

<script>

function verDetalle(idCita) {

    const motivo = document.getElementById("detalle-" + idCita).textContent;

    alert("Motivo de la consulta:\n\n" + motivo);

}

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
