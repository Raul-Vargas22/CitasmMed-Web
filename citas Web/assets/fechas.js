document.querySelectorAll('.fecha-agenda').forEach(function (fecha) {
    const ventana = fecha.closest('.modal');
    const horario = ventana.querySelector('.horario-agenda');

    function revisarFecha() {
        const ahora = new Date();
        const hoy = ahora.getFullYear() + '-' +
            String(ahora.getMonth() + 1).padStart(2, '0') + '-' +
            String(ahora.getDate()).padStart(2, '0');

        fecha.min = hoy;
        if (fecha.value && fecha.value < hoy) {
            fecha.value = '';
        }

        horario.disabled = !fecha.value;
        horario.querySelectorAll('option').forEach(function (opcion) {
            if (!opcion.value) return;

            const fechaHora = new Date(fecha.value + 'T' + opcion.value + ':00');
            opcion.disabled = !fecha.value || fechaHora <= ahora;
        });

        if (horario.selectedOptions[0]?.disabled) {
            horario.value = '';
        }
    }

    fecha.addEventListener('change', function () {
        horario.value = '';
        revisarFecha();
    });
    fecha.addEventListener('focus', revisarFecha);
    horario.addEventListener('focus', revisarFecha);
    ventana.addEventListener('show.bs.modal', revisarFecha);
    revisarFecha();
});
