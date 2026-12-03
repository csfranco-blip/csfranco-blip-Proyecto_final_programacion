(async () => {
    if (!(await UI.initPage("incapacidades"))) return;

    const id = UI.getParam("id");
    const editando = Boolean(id);
    const form = document.getElementById("incapacidad-form");
    const errorBox = document.getElementById("form-error");
    const submit = document.getElementById("btn-guardar");
    const title = document.getElementById("form-title");
    const subtitle = document.getElementById("form-subtitle");
    const empleadoSelect = document.getElementById("empleado_id");
    const inicio = document.getElementById("fecha_inicio");
    const fin = document.getElementById("fecha_fin");
    const preview = document.getElementById("dias-preview");
    const estadoSelect = document.getElementById("estado");

    inicio.value = UI.todayISO();
    fin.value = UI.todayISO();

    try {
        const empleados = await EmpleadosApi.list();

        empleadoSelect.innerHTML = `<option value="">Selecciona un empleado</option>` +
            empleados.map((empleado) => {
                const label = `${empleado.nombres} ${empleado.apellidos} · ${empleado.documento} · ${empleado.estado}`;
                return `<option value="${empleado.id}">${UI.escapeHtml(label)}</option>`;
            }).join("");

        if (!empleados.length) {
            UI.setMessage(errorBox, "Primero registra al menos un empleado.");
        }
    } catch (error) {
        UI.setMessage(errorBox, error.message);
    }

    if (editando) {
        title.textContent = "Editar incapacidad";
        subtitle.textContent = "Actualiza las fechas, las observaciones o el estado del caso médico.";
        submit.textContent = "Guardar cambios";

        try {
            const incapacidad = await IncapacidadesApi.get(id);
            llenarFormulario(incapacidad);
        } catch (error) {
            UI.setMessage(errorBox, error.message);
            submit.disabled = true;
        }
    }

    [inicio, fin].forEach((input) => input.addEventListener("change", actualizarDias));
    actualizarDias();

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        UI.clearMessage(errorBox);

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const data = new FormData(form);
        const payload = {};

        data.forEach((value, key) => {
            payload[key] = String(value || "").trim();
        });

        if (!payload.empleado_id) {
            UI.setMessage(errorBox, "Selecciona un empleado.");
            return;
        }

        if (payload.fecha_fin < payload.fecha_inicio) {
            UI.setMessage(errorBox, "La fecha fin no puede ser menor que la fecha inicio.");
            return;
        }

        payload.empleado_id = Number(payload.empleado_id);
        UI.setLoading(submit, true, "Guardando...");

        try {
            if (editando) {
                await IncapacidadesApi.update(id, payload);
                window.location.href = "incapacidades.html?ok=actualizado";
            } else {
                await IncapacidadesApi.create(payload);
                window.location.href = "incapacidades.html?ok=creado";
            }
        } catch (error) {
            UI.setMessage(errorBox, error.message);
            UI.setLoading(submit, false);
        }
    });

    function actualizarDias() {
        const dias = UI.calculateDays(inicio.value, fin.value);
        preview.textContent = `${dias} día(s)`;
        preview.classList.toggle("days-preview__error", dias === 0);
    }

    function llenarFormulario(incapacidad) {
        empleadoSelect.value = String(incapacidad.empleado_id ?? "");
        inicio.value = String(incapacidad.fecha_inicio || "").slice(0, 10);
        fin.value = String(incapacidad.fecha_fin || "").slice(0, 10);
        form.elements.tipo.value = incapacidad.tipo || "enfermedad_general";
        form.elements.diagnostico_general.value = incapacidad.diagnostico_general || "";
        form.elements.entidad_medica.value = incapacidad.entidad_medica || "";
        form.elements.observaciones.value = incapacidad.observaciones || "";

        const permitidos = UI.estadosPermitidos(incapacidad.estado || "registrada");
        estadoSelect.innerHTML = permitidos.map((estado) => {
            return `<option value="${UI.escapeHtml(estado)}">${UI.escapeHtml(UI.estadoLabel(estado))}</option>`;
        }).join("");
        estadoSelect.value = incapacidad.estado || "registrada";

        actualizarDias();
    }
})();
