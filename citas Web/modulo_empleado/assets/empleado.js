let tokenSesion = '';
let pacientes = [];
let citas = [];
let medicos = [];
let horarios = [];
let solicitudHorarios = 0;

const elemento = id => document.getElementById(id);

function escapar(texto) {
    return String(texto ?? '').replace(/[&<>"']/g, caracter => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[caracter]);
}

function normalizar(texto) {
    return String(texto ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

function fechaLocal() {
    const hoy = new Date();
    return new Date(hoy.getTime() - hoy.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function horaCorta(hora) {
    return String(hora ?? '').slice(0, 5);
}

function formatoFecha(fecha) {
    if (!fecha) return '';
    const [anio, mes, dia] = String(fecha).split('-');
    return `${dia}/${mes}/${anio}`;
}

function mostrarAviso(mensaje, tipo = 'success') {
    if (!elemento('aviso')) return;
    elemento('aviso').innerHTML = `<div class="alert alert-${tipo} alert-dismissible fade show" role="alert">${escapar(mensaje)}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>`;
}

async function solicitar(ruta, opciones = {}) {
    const configuracion = {
        method: opciones.metodo ?? 'GET',
        credentials: 'same-origin',
        headers: {}
    };

    if (opciones.datos !== undefined) {
        configuracion.headers['Content-Type'] = 'application/json';
        configuracion.headers['X-CSRF-Token'] = tokenSesion;
        configuracion.body = JSON.stringify(opciones.datos);
    }
    if (opciones.archivo) {
        configuracion.headers['X-CSRF-Token'] = tokenSesion;
        configuracion.body = opciones.archivo;
    }

    let respuesta;
    try {
        respuesta = await fetch(`api/${ruta}`, configuracion);
    } catch (_) {
        throw new Error('No fue posible comunicarse con el servidor. Revisa Apache y la conexión.');
    }

    let resultado;
    try {
        resultado = await respuesta.json();
    } catch (_) {
        throw new Error('El servidor no devolvió una respuesta válida. Revisa PHP y MySQL.');
    }

    if (!respuesta.ok || !resultado.exito) {
        throw new Error(resultado.mensaje || 'No se pudo completar la operación.');
    }
    return resultado;
}

function abrirModal(id) {
    bootstrap.Modal.getOrCreateInstance(elemento(id)).show();
}

function cerrarModal(id) {
    bootstrap.Modal.getOrCreateInstance(elemento(id)).hide();
}

function datosFormulario(id) {
    return Object.fromEntries(new FormData(elemento(id)).entries());
}

async function cargarSesion() {
    const sesion = await solicitar('sesion.php');
    tokenSesion = sesion.token;
    elemento('nombreUsuario').textContent = sesion.nombre;
}

async function iniciarEmpleado() {
    const respuesta = await solicitar('resumen.php');
    elemento('totalCitas').textContent = respuesta.datos.citas_activas;
    elemento('totalMedicos').textContent = respuesta.datos.medicos;
    elemento('totalEspecialidades').textContent = respuesta.datos.especialidades;

    if (respuesta.datos.tiene_foto) {
        const foto = elemento('fotoPerfil');
        foto.src = `api/foto.php?v=${Date.now()}`;
        foto.classList.remove('d-none');
    }

    elemento('formFoto').addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!evento.currentTarget.reportValidity()) return;
        const boton = evento.currentTarget.querySelector('button[type=submit]');
        boton.disabled = true;
        try {
            const respuesta = await solicitar('foto.php', {metodo: 'POST', archivo: new FormData(evento.currentTarget)});
            mostrarAviso(respuesta.mensaje);
            const foto = elemento('fotoPerfil');
            foto.src = `api/foto.php?v=${Date.now()}`;
            foto.classList.remove('d-none');
            evento.currentTarget.reset();
        } catch (error) {
            mostrarAviso(error.message, 'danger');
        } finally {
            boton.disabled = false;
        }
    });
}

async function cargarPacientes() {
    const respuesta = await solicitar('pacientes.php');
    pacientes = respuesta.datos;
    dibujarPacientes();
}

function dibujarPacientes() {
    const buscar = normalizar(elemento('buscarPaciente').value.trim());
    const visibles = pacientes.filter(paciente => normalizar(`${paciente.nombre} ${paciente.apellidos} ${paciente.telefono} ${paciente.correo}`).includes(buscar));
    if (!visibles.length) {
        elemento('listaPacientes').innerHTML = '<div class="list-group-item p-4 text-secondary">No se encontraron pacientes.</div>';
        return;
    }
    elemento('listaPacientes').innerHTML = visibles.map(p => `
        <div class="list-group-item p-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <strong>${escapar(p.nombre)} ${escapar(p.apellidos)}</strong>
                    <div class="small text-secondary">Teléfono: ${escapar(p.telefono)}</div>
                    <div class="small text-secondary">${escapar(p.correo)}</div>
                </div>
                <div class="col-lg-4 text-lg-end"><button type="button" class="btn btn-outline-secondary btn-sm" data-editar-paciente="${Number(p.id_paciente)}">Actualizar</button></div>
            </div>
        </div>`).join('');
}

function abrirPaciente(paciente = null) {
    elemento('formPaciente').reset();
    elemento('idPaciente').value = paciente ? paciente.id_paciente : 0;
    elemento('tituloPaciente').textContent = paciente ? 'Actualizar paciente' : 'Registrar paciente';
    elemento('grupoClavePaciente').classList.toggle('d-none', Boolean(paciente));
    elemento('clavePaciente').required = !paciente;
    elemento('fechaPaciente').max = fechaLocal();

    if (paciente) {
        const [paterno, ...materno] = String(paciente.apellidos).trim().split(/\s+/);
        elemento('nombrePaciente').value = paciente.nombre;
        elemento('paternoPaciente').value = paterno || '';
        elemento('maternoPaciente').value = materno.join(' ');
        elemento('correoPaciente').value = paciente.correo;
        elemento('telefonoPaciente').value = paciente.telefono;
        elemento('fechaPaciente').value = paciente.fecha_nacimiento;
    }
    abrirModal('modalPaciente');
}

function iniciarPacientes() {
    elemento('buscarPaciente').addEventListener('input', dibujarPacientes);
    elemento('nuevoPaciente').addEventListener('click', () => abrirPaciente());
    elemento('listaPacientes').addEventListener('click', evento => {
        const boton = evento.target.closest('[data-editar-paciente]');
        if (!boton) return;
        const paciente = pacientes.find(p => Number(p.id_paciente) === Number(boton.dataset.editarPaciente));
        if (paciente) abrirPaciente(paciente);
    });

    elemento('formPaciente').addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!evento.currentTarget.reportValidity()) return;
        const boton = evento.currentTarget.querySelector('button[type=submit]');
        boton.disabled = true;
        try {
            const respuesta = await solicitar('pacientes.php', {metodo: 'POST', datos: datosFormulario('formPaciente')});
            cerrarModal('modalPaciente');
            await cargarPacientes();
            mostrarAviso(respuesta.mensaje);
        } catch (error) {
            mostrarAviso(error.message, 'danger');
        } finally {
            boton.disabled = false;
        }
    });
    return cargarPacientes();
}

async function cargarMedicos() {
    const respuesta = await solicitar('medicos.php');
    medicos = respuesta.datos;
    return medicos;
}

function dibujarMedicos() {
    const texto = normalizar(elemento('buscarMedico').value.trim());
    const lista = medicos.filter(m => normalizar(`${m.nombre_completo} ${m.especialidad} ${m.consultorio}`).includes(texto));
    if (!lista.length) {
        elemento('listaMedicos').innerHTML = '<div class="col-12 text-secondary">No se encontraron médicos.</div>';
        return;
    }
    elemento('listaMedicos').innerHTML = lista.map(m => `
        <div class="col-12 col-lg-6"><div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 mb-1">${escapar(m.nombre_completo)}</h2>
            <p class="small text-secondary mb-3">${escapar(m.especialidad)} · Consultorio ${escapar(m.consultorio)}</p>
            <button class="btn btn-outline-primary btn-sm" type="button" data-horarios="${Number(m.id_medico)}">Consultar horarios disponibles</button>
        </div></div></div>`).join('');
}

function iniciarMedicos() {
    elemento('buscarMedico').addEventListener('input', dibujarMedicos);
    elemento('listaMedicos').addEventListener('click', async evento => {
        const boton = evento.target.closest('[data-horarios]');
        if (!boton) return;
        const medico = medicos.find(m => Number(m.id_medico) === Number(boton.dataset.horarios));
        if (!medico) return;
        elemento('tituloHorarios').textContent = `Horarios de ${medico.nombre_completo}`;
        elemento('contenidoHorarios').innerHTML = '<p class="text-secondary mb-0">Consultando horarios...</p>';
        abrirModal('modalHorarios');
        try {
            const respuesta = await solicitar(`horarios.php?id_medico=${encodeURIComponent(medico.id_medico)}`);
            const lista = respuesta.datos;
            elemento('contenidoHorarios').innerHTML = lista.length ?
                `<div class="list-group">${lista.map(h => `<div class="list-group-item">${escapar(formatoFecha(h.fecha))} · ${escapar(horaCorta(h.hora))}</div>`).join('')}</div>` :
                '<p class="text-secondary mb-0">Este médico no tiene horarios futuros libres.</p>';
        } catch (error) {
            elemento('contenidoHorarios').textContent = error.message;
        }
    });
    return cargarMedicos().then(dibujarMedicos);
}

async function cargarCitas() {
    const respuesta = await solicitar('citas.php');
    citas = respuesta.datos;
    dibujarCitas();
}

function dibujarCitas() {
    const buscar = normalizar(elemento('buscarCita').value.trim());
    const estado = elemento('estadoCita').value;
    const fecha = elemento('fechaFiltroCita').value;
    const lista = citas.filter(c =>
        normalizar(`${c.paciente} ${c.medico} ${c.especialidad}`).includes(buscar) &&
        (!estado || c.estado === estado) && (!fecha || c.fecha === fecha)
    );

    if (!lista.length) {
        elemento('listaCitas').innerHTML = '<div class="list-group-item p-4 text-secondary">No se encontraron citas.</div>';
        return;
    }
    elemento('listaCitas').innerHTML = lista.map(c => {
        const activa = Number(c.activa) === 1;
        const botones = activa ? `
            <button type="button" class="btn btn-outline-primary btn-sm" data-reprogramar="${Number(c.id_cita)}">Reprogramar</button>
            <button type="button" class="btn btn-outline-danger btn-sm" data-cancelar="${Number(c.id_cita)}">Cancelar</button>` :
            `<span class="small text-secondary align-self-center">${c.estado === 'cancelada' ? 'Cancelada' : c.estado === 'atendida' ? 'Atendida' : 'Cita anterior'}</span>`;
        return `
        <div class="list-group-item p-3">
            <div class="row g-3 align-items-center">
                <div class="col-lg-5">
                    <strong class="d-block">${escapar(c.medico)}</strong>
                    <div class="text-secondary small">${escapar(c.especialidad)} · ${escapar(c.paciente)}</div>
                    <span class="small fw-semibold">${escapar(formatoFecha(c.fecha))} · ${escapar(horaCorta(c.hora))}</span>
                </div>
                <div class="col-lg-2"><span class="badge text-primary bg-primary-subtle border border-primary-subtle rounded-pill">${escapar(c.estado)}</span></div>
                <div class="col-lg-5 d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-detalle="${Number(c.id_cita)}">Ver detalle</button>
                    ${botones}
                </div>
            </div>
        </div>`;
    }).join('');
}

function mostrarDetalle(cita) {
    elemento('contenidoDetalleCita').innerHTML = `
        <dl class="row mb-0">
            <dt class="col-sm-4">Paciente</dt><dd class="col-sm-8">${escapar(cita.paciente)}</dd>
            <dt class="col-sm-4">Médico</dt><dd class="col-sm-8">${escapar(cita.medico)}</dd>
            <dt class="col-sm-4">Especialidad</dt><dd class="col-sm-8">${escapar(cita.especialidad)}</dd>
            <dt class="col-sm-4">Fecha</dt><dd class="col-sm-8">${escapar(formatoFecha(cita.fecha))}</dd>
            <dt class="col-sm-4">Hora</dt><dd class="col-sm-8">${escapar(horaCorta(cita.hora))}</dd>
            <dt class="col-sm-4">Estado</dt><dd class="col-sm-8">${escapar(cita.estado)}</dd>
            <dt class="col-sm-4">Motivo</dt><dd class="col-sm-8 text-break">${escapar(cita.motivo)}</dd>
        </dl>`;
    abrirModal('modalDetalleCita');
}

function opcionesSelect(id, lista, etiqueta, texto) {
    elemento(id).innerHTML = `<option value="">${escapar(etiqueta)}</option>` + lista.map(item =>
        `<option value="${Number(item[texto.id])}">${escapar(texto.nombre(item))}</option>`
    ).join('');
}

function mostrarHorariosCita() {
    const fecha = elemento('fechaModalCita').value;
    const disponibles = horarios.filter(h => h.fecha === fecha);
    const selector = elemento('horarioCita');
    selector.innerHTML = '<option value="">Seleccionar horario disponible</option>' + disponibles.map(h =>
        `<option value="${Number(h.id_horario)}">${escapar(horaCorta(h.hora))}</option>`
    ).join('');

    const mensaje = elemento('mensajeHorarios');
    const fechas = elemento('fechasDisponibles');
    fechas.replaceChildren();

    if (!elemento('medicoCita').value) {
        mensaje.textContent = 'Selecciona un médico para consultar sus horarios.';
    } else if (!horarios.length) {
        mensaje.textContent = 'Este médico no tiene horarios futuros libres. Un administrador debe registrar nuevos horarios.';
    } else if (!fecha) {
        mensaje.textContent = 'Selecciona una fecha con horarios disponibles.';
    } else if (!disponibles.length) {
        mensaje.textContent = 'No hay horarios para esa fecha. Prueba una de estas fechas disponibles.';
    } else {
        mensaje.textContent = disponibles.length === 1 ? 'Hay 1 horario libre.' : `Hay ${disponibles.length} horarios libres.`;
    }

    if (horarios.length && !disponibles.length) {
        const dias = [...new Set(horarios.map(h => h.fecha))].slice(0, 8);
        for (const dia of dias) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'btn btn-outline-primary btn-sm';
            boton.textContent = formatoFecha(dia);
            boton.addEventListener('click', () => {
                elemento('fechaModalCita').value = dia;
                mostrarHorariosCita();
            });
            fechas.append(boton);
        }
    }
}

async function consultarHorariosCita() {
    const idMedico = Number(elemento('medicoCita').value);
    const actual = ++solicitudHorarios;
    horarios = [];
    mostrarHorariosCita();
    if (!idMedico) return;
    elemento('mensajeHorarios').textContent = 'Consultando horarios disponibles...';
    try {
        const respuesta = await solicitar(`horarios.php?id_medico=${encodeURIComponent(idMedico)}`);
        if (actual !== solicitudHorarios) return;
        horarios = respuesta.datos;
        mostrarHorariosCita();
    } catch (error) {
        if (actual !== solicitudHorarios) return;
        elemento('mensajeHorarios').textContent = error.message;
    }
}

async function abrirFormularioCita(cita = null) {
    elemento('formCita').reset();
    elemento('idCita').value = cita ? cita.id_cita : 0;
    elemento('tituloModalCita').textContent = cita ? 'Reprogramar cita' : 'Registrar cita';
    elemento('grupoPacienteCita').classList.toggle('d-none', Boolean(cita));
    elemento('grupoMotivoCita').classList.toggle('d-none', Boolean(cita));
    elemento('pacienteCita').required = !cita;
    elemento('motivoCita').required = !cita;
    elemento('medicoCita').disabled = Boolean(cita);
    elemento('fechaModalCita').min = fechaLocal();
    elemento('fechaModalCita').value = '';
    opcionesSelect('pacienteCita', pacientes, 'Seleccionar paciente', {id: 'id_paciente', nombre: p => `${p.nombre} ${p.apellidos}`});
    opcionesSelect('medicoCita', medicos, 'Seleccionar médico', {id: 'id_medico', nombre: m => `${m.nombre_completo} · ${m.especialidad}`});
    elemento('medicoCita').value = cita ? String(cita.id_medico) : '';
    abrirModal('modalCita');
    await consultarHorariosCita();
}

async function iniciarCitas() {
    const [listaPacientes] = await Promise.all([solicitar('pacientes.php'), cargarMedicos(), cargarCitas()]);
    pacientes = listaPacientes.datos;

    elemento('nuevaCita').addEventListener('click', () => abrirFormularioCita().catch(error => mostrarAviso(error.message, 'danger')));
    for (const id of ['buscarCita', 'estadoCita', 'fechaFiltroCita']) {
        elemento(id).addEventListener(id === 'buscarCita' ? 'input' : 'change', dibujarCitas);
    }
    elemento('medicoCita').addEventListener('change', consultarHorariosCita);
    elemento('fechaModalCita').addEventListener('change', mostrarHorariosCita);

    elemento('listaCitas').addEventListener('click', async evento => {
        const boton = evento.target.closest('button');
        if (!boton) return;
        const id = boton.dataset.detalle ?? boton.dataset.reprogramar ?? boton.dataset.cancelar;
        if (!id) return;
        const cita = citas.find(c => Number(c.id_cita) === Number(id));
        if (!cita) return;

        if (boton.dataset.detalle) {
            mostrarDetalle(cita);
        } else if (boton.dataset.reprogramar) {
            try {
                await abrirFormularioCita(cita);
            } catch (error) {
                mostrarAviso(error.message, 'danger');
            }
        } else if (boton.dataset.cancelar && window.confirm('¿Deseas cancelar esta cita?')) {
            boton.disabled = true;
            try {
                const resultado = await solicitar('citas.php', {metodo: 'POST', datos: {accion: 'cancelar', id_cita: cita.id_cita}});
                await cargarCitas();
                mostrarAviso(resultado.mensaje);
            } catch (error) {
                mostrarAviso(error.message, 'danger');
                boton.disabled = false;
            }
        }
    });

    elemento('formCita').addEventListener('submit', async evento => {
        evento.preventDefault();
        if (!evento.currentTarget.reportValidity()) return;
        const datos = datosFormulario('formCita');
        datos.accion = Number(datos.id_cita) > 0 ? 'reprogramar' : 'registrar';
        if (!horarios.some(h => Number(h.id_horario) === Number(datos.id_horario))) {
            mostrarAviso('Selecciona un horario disponible para la fecha elegida.', 'warning');
            return;
        }
        const boton = evento.currentTarget.querySelector('button[type=submit]');
        boton.disabled = true;
        try {
            const resultado = await solicitar('citas.php', {metodo: 'POST', datos});
            cerrarModal('modalCita');
            await cargarCitas();
            mostrarAviso(resultado.mensaje);
        } catch (error) {
            mostrarAviso(error.message, 'danger');
        } finally {
            boton.disabled = false;
        }
    });

    if (location.hash === '#registrar') {
        await abrirFormularioCita();
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    const pagina = document.body.dataset.pagina;
    if (location.protocol === 'file:') {
        mostrarAviso('Abre el proyecto mediante http://localhost:8080 para conectar con MySQL.', 'warning');
        return;
    }
    try {
        await cargarSesion();
        if (pagina === 'empleado') await iniciarEmpleado();
        if (pagina === 'pacientes') await iniciarPacientes();
        if (pagina === 'citas') await iniciarCitas();
        if (pagina === 'medicos') await iniciarMedicos();
    } catch (error) {
        mostrarAviso(error.message, 'danger');
    }
});
