(async () => {
    if (!(await UI.initPage("seguimiento"))) return;

    const form = document.getElementById("seguimiento-form");
    const errorBox = document.getElementById("form-error");
    const submit = document.getElementById("btn-guardar");
    const incapacidadSelect = document.getElementById("incapacidad_id");
    const estadoSelect = document.getElementById("estado");
    const usuario = Session.getUser();
    let incapacidades = [];

    document.getElementById("fecha").value = UI.todayISO();
    document.getElementById("usuario_responsable").value = usuario?.usuario || usuario?.nombre || "";

    try {
        const [listaIncapacidades, empleados] = await Promise.all([
            IncapacidadesApi.list(),
            EmpleadosApi.list()
        ]);

        const empleadosPorId = new Map(empleados.map((item) => [Number(item.id), item]));
        incapacidades = listaIncapacidades;

        incapacidadSelect.innerHTML = `<option value="">Selecciona una incapacidad</option>` +
            incapacidades.map((incapacidad) => {
                const empleado = incapacidad.empleado || empleadosPorId.get(Number(incapacidad.empleado_id));
                const nombre = empleado
                    ? `${empleado.nombres} ${empleado.apellidos}`
                    : `Empleado #${incapacidad.empleado_id}`;
                const label = `#${incapacidad.id} · ${nombre} · ${UI.estadoLabel(incapacidad.estado)}`;
                return `<option value="${incapacidad.id}">${UI.escapeHtml(label)}</option>`;
            }).join("");

        if (!incapacidades.length) {
            UI.setMessage(errorBox, "Primero registra una incapacidad.");
            submit.disabled = true;
            return;
        }

        const preseleccion = UI.getParam("incapacidad");
        if (preseleccion) {
            incapacidadSelect.value = preseleccion;
        }

        actualizarEstados();
    } catch (error) {
        UI.setMessage(errorBox, error.message);
        submit.disabled = true;
    }

    incapacidadSelect.addEventListener("change", actualizarEstados);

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

        if (!payload.incapacidad_id) {
            UI.setMessage(errorBox, "Selecciona una incapacidad.");
            return;
        }

        if (!payload.comentario) {
            UI.setMessage(errorBox, "El comentario es obligatorio.");
            return;
        }

        payload.incapacidad_id = Number(payload.incapacidad_id);
        UI.setLoading(submit, true, "Guardando...");

        try {
            await SeguimientoApi.create(payload);
            window.location.href = "seguimiento.html?ok=1";
        } catch (error) {
            UI.setMessage(errorBox, error.message);
            UI.setLoading(submit, false);
        }
    });

    function actualizarEstados() {
        const id = Number(incapacidadSelect.value);
        const incapacidad = incapacidades.find((item) => Number(item.id) === id);
        const actual = incapacidad?.estado || "registrada";
        const permitidos = UI.estadosPermitidos(actual);

        estadoSelect.innerHTML = permitidos.map((estado) => {
            return `<option value="${UI.escapeHtml(estado)}">${UI.escapeHtml(UI.estadoLabel(estado))}</option>`;
        }).join("");
        estadoSelect.value = actual;
    }
})();
