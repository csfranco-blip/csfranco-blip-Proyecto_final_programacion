(async () => {
    if (!(await UI.initPage("empleados"))) return;

    const id = UI.getParam("id");
    const editando = Boolean(id);
    const form = document.getElementById("empleado-form");
    const errorBox = document.getElementById("form-error");
    const submit = document.getElementById("btn-guardar");
    const title = document.getElementById("form-title");
    const subtitle = document.getElementById("form-subtitle");

    form.elements.fecha_ingreso.value = UI.todayISO();

    if (editando) {
        title.textContent = "Editar empleado";
        subtitle.textContent = "Actualiza la información personal, el cargo, el área o el estado.";
        submit.textContent = "Guardar cambios";

        try {
            const empleado = await EmpleadosApi.get(id);
            llenarFormulario(empleado);
        } catch (error) {
            UI.setMessage(errorBox, error.message);
            submit.disabled = true;
        }
    }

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

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.correo)) {
            UI.setMessage(errorBox, "El correo electrónico no tiene un formato válido.");
            return;
        }

        if (!/^\d{4}-\d{2}-\d{2}$/.test(payload.fecha_ingreso)) {
            UI.setMessage(errorBox, "La fecha de ingreso no es válida.");
            return;
        }

        UI.setLoading(submit, true, "Guardando...");

        try {
            if (editando) {
                await EmpleadosApi.update(id, payload);
                window.location.href = "empleados.html?ok=actualizado";
            } else {
                await EmpleadosApi.create(payload);
                window.location.href = "empleados.html?ok=creado";
            }
        } catch (error) {
            UI.setMessage(errorBox, error.message);
            UI.setLoading(submit, false);
        }
    });

    function llenarFormulario(empleado) {
        ["nombres", "apellidos", "documento", "correo", "telefono", "cargo", "area"].forEach((campo) => {
            form.elements[campo].value = empleado[campo] ?? "";
        });
        form.elements.fecha_ingreso.value = String(empleado.fecha_ingreso || "").slice(0, 10);
        form.elements.estado.value = empleado.estado || "activo";
    }
})();
