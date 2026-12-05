<?php

require_once __DIR__ . "/verificar-paciente.php";

$sql = "SELECT m.id_medico, u.nombre, u.apellidos, e.nombre AS especialidad FROM medicos m INNER JOIN usuarios u ON m.id_usuario = u.id_usuario INNER JOIN especialidades e ON m.id_especialidad = e.id_especialidad WHERE u.estado = 1 AND u.rol = 'medico' AND e.estado = 1";
$resultado = mysqli_query($conn, $sql);
$disponibilidad = [];

$sqlDisponibilidad = "SELECT
    h.id_medico,
    h.fecha,
    COUNT(h.id_horario) AS total_horarios,
    SUM(CASE WHEN c.id_cita IS NULL THEN 1 ELSE 0 END) AS horarios_disponibles,
    GROUP_CONCAT( CASE WHEN c.id_cita IS NULL THEN CONCAT(h.id_horario, '|', TIME_FORMAT(h.hora, '%H:%i')) END ORDER BY h.hora SEPARATOR ',') AS horas_disponibles FROM horarios h LEFT JOIN citas c ON c.id_medico = h.id_medico AND c.fecha = h.fecha AND c.hora = h.hora AND c.estado <> 'cancelada' WHERE h.estado = 1 AND h.fecha >= CURDATE() GROUP BY h.id_medico, h.fecha ORDER BY h.fecha";

$resultadoDisponibilidad = mysqli_query($conn, $sqlDisponibilidad);

if ($resultadoDisponibilidad) {

    while ($fila = mysqli_fetch_assoc($resultadoDisponibilidad)) {
        $idMedico = (int) $fila["id_medico"];
        $fecha = $fila["fecha"];
        $horas = [];

        if (!empty($fila["horas_disponibles"])) {
            $horas = explode(",", $fila["horas_disponibles"]);
        }

        $disponibilidad[$idMedico][$fecha] = [
            "total" => (int) $fila["total_horarios"],
            "disponibles" => (int) $fila["horarios_disponibles"],
            "horas" => $horas
        ];

    }

}


?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Médicos y horarios | CITASMED</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="paciente.css">

</head>

<body>

<div class="app-container">

    <header class="top-header">
        <strong>Médicos y horarios</strong>
        <span>Paciente · Web</span>
    </header>

    <div class="main-layout">

        <aside class="sidebar">

            <div class="logo">
                <img src="logo.png" alt="Logo CITASMED" style="width: 46px !important; height: 46px !important; max-width: 46px; object-fit: contain; display: block;">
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

                <a href="mis-citas.php" class="menu-link">
                    <i class="bi bi-calendar3"></i>
                    <span>Mis citas</span>
                </a>

                <a href="medicos-horarios.php" class="menu-link active">
                    <i class="bi bi-heart-pulse"></i>
                    <span>Médicos y horarios</span>
                </a>

            </nav>

            <div class="sidebar-bottom">

                <a href="cerrar-sesion.php" class="logout-link">
                    <i class="bi bi-box-arrow-left"></i>
                    Cerrar sesión
                </a>

                <div class="user-card">

                    <div class="user-avatar">PA</div>

                    <div>
                        <strong>
                            <?php
                            echo htmlspecialchars($paciente["nombre"]. " ".$paciente["apellidos"], ENT_QUOTES, "UTF-8");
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

            <section class="doctors-content">

                <a href="inicio.php" class="back-link">
                    <i class="bi bi-arrow-left"></i>
                    Regresar al panel
                </a>

                <div class="doctors-heading">
                    <h1>Médicos y horarios</h1>
                </div>

                <div class="doctor-search">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        id="buscarMedico"
                        placeholder="Buscar médico o especialidad"
                    >

                </div>

                <div class="row g-3 doctors-grid">

                    <?php

                    if ($resultado && mysqli_num_rows($resultado) > 0) {

                        while ($medico = mysqli_fetch_assoc($resultado)) {
                            $sqlHorarios = "SELECT h.fecha, h.hora FROM horarios h WHERE h.id_medico = ? AND h.estado = 1 AND h.fecha >= CURDATE() AND NOT EXISTS ( SELECT 1 FROM citas c  WHERE c.id_medico = h.id_medico AND c.fecha = h.fecha AND c.hora = h.hora AND c.estado <> 'cancelada') ORDER BY h.fecha, h.hora";

                            $stmt = mysqli_prepare($conn, $sqlHorarios);

                            mysqli_stmt_bind_param($stmt, "i", $medico["id_medico"]);

                            mysqli_stmt_execute($stmt);

                            $resultadoHorarios = mysqli_stmt_get_result($stmt);

                    ?>

                        <div class="col-md-6">

                            <div class="doctor-card">

                                    <div class="doctor-photo"></div>

                                    <div class="doctor-details">

                                        <strong>
                                            <?php
                                            echo htmlspecialchars( $medico["nombre"] . " " . $medico["apellidos"], ENT_QUOTES,"UTF-8");
                                            ?>
                                        </strong>

                                        <p>
                                            <?php
                                            echo htmlspecialchars( $medico["especialidad"], ENT_QUOTES, "UTF-8" );
                                            ?>
                                        </p>

                                        <small class="doctor-working-days">
                                            Lunes a viernes
                                        </small>

                                    </div>

                                    <div class="doctor-availability">

                                        <strong>Dias no disponibles</strong>

                                        <p>Consulta las fechas de agenda llena.</p>

                                        <button type="button" class="btn-availability" data-id-medico="<?php echo $medico['id_medico']; ?>" data-nombre-medico="<?php echo htmlspecialchars($medico['nombre'] . ' ' . $medico['apellidos'], ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            Ver disponibilidad
                                        </button>

                                    </div>




                            </div>

                        </div>

                    <?php

                        }

                    } else {

                    ?>

                        <div class="col-12">
                            <div class="no-doctors">
                                No hay medicos registrados disponibles.
                            </div>
                        </div>

                    <?php

                    }

                    ?>

                </div>

                <div id="sinResultados" class="no-doctors" hidden>
                    No se encontraron medicos o especialidades.
                </div>

            </section>


        </main>
        <div class="modal fade" id="modalDisponibilidad" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Disponibilidad médica</h5>
                            <small id="nombreMedicoCalendario"></small>
                        </div>

                        <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <button type="button" class="btn btn-light" id="mesAnterior">
                                &lt;
                            </button>

                            <strong id="mesAnio"></strong>

                            <button type="button" class="btn btn-light" id="mesSiguiente">
                                &gt;
                            </button>
                        </div>

                        <div id="calendario" class="calendar-grid"></div>

                        <hr>

                        <div class="d-flex flex-wrap gap-3 small">
                            <span>🟢 Disponible</span>
                            <span>🔴 Agenda llena</span>
                            <span>⚪ Sin agenda</span>
                        </div>

                        <div id="detalleFecha" class="mt-3">
                            Selecciona una fecha del calendario.
                        </div>

                        <div id="horariosDisponibles" class="mt-3"></div>

                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const buscador = document.getElementById("buscarMedico");
const tarjetas = document.querySelectorAll(".doctors-grid > div");
const mensaje = document.getElementById("sinResultados");

buscador.addEventListener("input", function () {

    const texto = this.value.toLowerCase().trim();

    let encontrados = 0;

    tarjetas.forEach(function (tarjeta) {

        const contenido = tarjeta.textContent.toLowerCase();

        if (contenido.includes(texto)) {

            tarjeta.style.display = "";
            encontrados++;

        } else {

            tarjeta.style.display = "none";

        }

    });

    mensaje.hidden = encontrados !== 0;

});
const datosDisponibilidad = <?php
echo json_encode( $disponibilidad,JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>;

const fechaHoy = "<?php echo date('Y-m-d'); ?>";

const modalCalendario = new bootstrap.Modal(
    document.getElementById("modalDisponibilidad")
);

let medicoSeleccionado = null;
let mesActual = new Date(
    fechaHoy + "T12:00:00"
);

let fechaSeleccionada = null;

const nombresMeses = [
    "Enero", "Febrero", "Marzo", "Abril",
    "Mayo", "Junio", "Julio", "Agosto",
    "Septiembre", "Octubre", "Noviembre", "Diciembre"
];

function mostrarCalendario() {

    const calendario = document.getElementById("calendario");

    calendario.innerHTML = "";

    document.getElementById("mesAnio").textContent =
        nombresMeses[mesActual.getMonth()] + " " +
        mesActual.getFullYear();

    const dias = ["L", "M", "X", "J", "V", "S", "D"];

    dias.forEach(function(dia) {

        calendario.innerHTML +=
            `<div class="calendar-weekday">${dia}</div>`;

    });

    const primerDia = new Date(
        mesActual.getFullYear(),
        mesActual.getMonth(),
        1
    );

    let desplazamiento = (primerDia.getDay() + 6) % 7;

    for (let i = 0; i < desplazamiento; i++) {
        calendario.innerHTML += "<div></div>";
    }

    const totalDias = new Date(
        mesActual.getFullYear(),
        mesActual.getMonth() + 1,
        0
    ).getDate();

    for (let dia = 1; dia <= totalDias; dia++) {

        const fecha = [
            mesActual.getFullYear(),
            String(mesActual.getMonth() + 1).padStart(2, "0"),
            String(dia).padStart(2, "0")
        ].join("-");

        const datos = datosDisponibilidad[medicoSeleccionado.id]?.[fecha];

        let clase = "sin-agenda";
        let estado = "Sin agenda";

        if (datos) {

            if (datos.disponibles > 0) {
                clase = "disponible";
                estado = datos.disponibles + " horarios disponibles";
            } else {
                clase = "lleno";
                estado = "Agenda llena";
            }

        }

        const boton = document.createElement("button");

        boton.type = "button";
        boton.className = "calendar-day " + clase;
        boton.textContent = dia;

        if (fecha < fechaHoy) {
            boton.disabled = true;
        }

        if (fecha === fechaSeleccionada) {
            boton.classList.add("seleccionado");
        }

        boton.title = estado;

        boton.addEventListener("click", function() {

            fechaSeleccionada = fecha;

            document.getElementById("detalleFecha").textContent =
                fecha + " — " + estado;

            const contenedorHoras = document.getElementById("horariosDisponibles");
            contenedorHoras.innerHTML = "";

            if (datos && datos.disponibles > 0) {

                const titulo = document.createElement("strong");
                titulo.textContent = "Horarios disponibles:";
                contenedorHoras.appendChild(titulo);

                datos.horas.forEach(function(horario) {

                    const partes = horario.split("|");
                    const idHorario = partes[0];
                    const hora = partes[1];
                    const botonHora = document.createElement("button");

                    botonHora.type = "button";
                    botonHora.className = "btn btn-outline-primary btn-sm m-1";
                    botonHora.textContent = hora;

                    botonHora.addEventListener("click", function() {

                        contenedorHoras.querySelectorAll("button").forEach(function(boton) {
                            boton.classList.remove("active");
                        });

                        botonHora.classList.add("active");

                        let botonRegistro = document.getElementById("registrarCita");

                        if (!botonRegistro) {
                            botonRegistro = document.createElement("button");
                            botonRegistro.id = "registrarCita";
                            botonRegistro.type = "button";
                            botonRegistro.className = "btn btn-primary w-100 mt-3";
                            botonRegistro.textContent = "Registrar cita";
                            contenedorHoras.appendChild(botonRegistro);
                        }

                        botonRegistro.onclick = function() {
                            const parametros = new URLSearchParams({
                                id_medico: medicoSeleccionado.id,
                                fecha: fechaSeleccionada,
                                id_horario: idHorario
                            });

                            window.location.href = "solicitar-cita.php?" + parametros.toString();
                        };

                    });

                    contenedorHoras.appendChild(botonHora);

                });

            } else {
                contenedorHoras.textContent = "No hay horarios disponibles para esta fecha.";
            }

            mostrarCalendario();

        });

        calendario.appendChild(boton);

    }

}

document.querySelectorAll(".btn-availability").forEach(function(boton) {

    boton.addEventListener("click", function() {

        medicoSeleccionado = {
            id: this.dataset.idMedico,
            nombre: this.dataset.nombreMedico
        };

        fechaSeleccionada = null;

        document.getElementById("nombreMedicoCalendario").textContent =
            medicoSeleccionado.nombre;

        document.getElementById("detalleFecha").textContent =
            "Selecciona una fecha del calendario.";

        document.getElementById("horariosDisponibles").innerHTML = "";

        mostrarCalendario();

        modalCalendario.show();

    });

});

document.getElementById("mesAnterior").addEventListener("click", function() {

    mesActual.setMonth(mesActual.getMonth() - 1);

    mostrarCalendario();

});

document.getElementById("mesSiguiente").addEventListener("click", function() {

    mesActual.setMonth(mesActual.getMonth() + 1);

    mostrarCalendario();

});

</script>

</body>
</html>
