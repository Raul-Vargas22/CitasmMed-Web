function limpiarTexto(texto) {
    return texto.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
}

function filtrarTarjetas(entrada, selector) {
    const campo = document.querySelector(entrada);
    if (!campo) return;
    const tarjetas = Array.from(document.querySelectorAll(selector));
    function actualizar() {
        const busqueda = limpiarTexto(campo.value);
        tarjetas.forEach(function (tarjeta) {
            tarjeta.classList.toggle('d-none', !limpiarTexto(tarjeta.textContent).includes(busqueda));
        });
    }
    campo.addEventListener('input', actualizar);
    actualizar();
}

filtrarTarjetas('#buscarPaciente', '.fila-paciente');
filtrarTarjetas('#buscarMedico', '.tarjeta-medico');

const buscarCita = document.querySelector('#buscarCita');
if (buscarCita) {
    const estadoCita = document.querySelector('#estadoCita');
    const fechaCita = document.querySelector('#fechaCita');
    const citas = document.querySelectorAll('.fila-cita');
    function revisarCitas() {
        const texto = limpiarTexto(buscarCita.value);
        const estado = limpiarTexto(estadoCita.value);
        const fecha = fechaCita.value;
        citas.forEach(function (cita) {
            const coincideTexto = limpiarTexto(cita.textContent).includes(texto);
            const coincideEstado = estado === 'todos' || cita.dataset.estado === estado;
            const coincideFecha = !fecha || cita.dataset.fecha === fecha;
            cita.classList.toggle('d-none', !(coincideTexto && coincideEstado && coincideFecha));
        });
    }
    buscarCita.addEventListener('input', revisarCitas);
    estadoCita.addEventListener('change', revisarCitas);
    fechaCita.addEventListener('change', revisarCitas);
    revisarCitas();
}

if (window.location.hash === '#registrarCita') {
    const modal = document.querySelector('#registrarCita');
    if (modal && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
}
