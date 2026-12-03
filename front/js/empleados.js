(async () => {
    if (!(await UI.initPage("empleados"))) return;

    const form = document.getElementById("filtros-empleados");
    const tbody = document.getElementById("empleados-tbody");
    const count = document.getElementById("empleados-count");
    const areaSelect = document.getElementById("filtro-area");
    const pageMessage = document.getElementById("page-message");
    const filtros = { documento: "", area: "", estado: "" };

    const ok = UI.getParam("ok");
    if (ok === "creado") UI.showToast("Empleado registrado correctamente.");
    if (ok === "actualizado") UI.showToast("Empleado actualizado correctamente.");

    await cargarAreas();
    await cargarTabla();

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        leerFiltros();
        cargarTabla();
    });

    ["filtro-area", "filtro-estado"].forEach((id) => {
        document.getElementById(id).addEventListener("change", () => {
            leerFiltros();
            cargarTabla();
        });
    });

    document.getElementById("limpiar-filtros").addEventListener("click", () => {
        form.reset();
        filtros.documento = "";
        filtros.area = "";
        filtros.estado = "";
        cargarTabla();
    });

    tbody.addEventListener("click", async (event) => {
        const button = event.target.closest("[data-action='estado']");
        if (!button) return;

        const id = Number(button.dataset.id);
        const estadoActual = button.dataset.estado;
        const nuevoEstado = estadoActual === "activo" ? "inactivo" : "activo";

        if (!window.confirm(`¿Deseas cambiar el empleado al estado ${nuevoEstado}?`)) return;

        try {
            await EmpleadosApi.changeStatus(id, nuevoEstado);
            UI.showToast(`Estado actualizado a ${nuevoEstado}.`);
            await cargarAreas();
            await cargarTabla();
        } catch (error) {
            UI.showToast(error.message, "error");
        }
    });

    function leerFiltros() {
        const data = new FormData(form);
        filtros.documento = String(data.get("documento") || "").trim();
        filtros.area = String(data.get("area") || "");
        filtros.estado = String(data.get("estado") || "");
    }

    async function cargarAreas() {
        try {
            const empleados = await EmpleadosApi.list();
            const areas = [...new Set(empleados.map((item) => item.area).filter(Boolean))].sort();
            const actual = areaSelect.value;

            areaSelect.innerHTML = `<option value="">Todas las áreas</option>` +
                areas.map((area) => `<option value="${UI.escapeHtml(area)}">${UI.escapeHtml(area)}</option>`).join("");
            areaSelect.value = actual;
        } catch (error) {
            UI.setMessage(pageMessage, error.message);
        }
    }

    async function cargarTabla() {
        UI.clearMessage(pageMessage);
        tbody.innerHTML = `<tr><td colspan="7"><div class="skeleton skeleton--tall"></div></td></tr>`;

        try {
            const empleados = await EmpleadosApi.list(filtros);
            count.textContent = `${empleados.length} registro(s)`;

            tbody.innerHTML = empleados.length
                ? empleados.map(filaEmpleado).join("")
                : `<tr><td colspan="7"><div class="empty-state"><strong>No hay empleados que coincidan</strong><p>Ajusta los filtros o registra un nuevo empleado.</p></div></td></tr>`;
        } catch (error) {
            count.textContent = "Error";
            tbody.innerHTML = "";
            UI.setMessage(pageMessage, error.message);
        }
    }

    function filaEmpleado(empleado) {
        const nombre = `${empleado.nombres} ${empleado.apellidos}`;
        const estado = empleado.estado === "activo" ? "inactivo" : "activo";

        return `
            <tr>
                <td>
                    <strong>${UI.escapeHtml(nombre)}</strong>
                    <span class="cell-sub">${UI.escapeHtml(empleado.correo)}</span>
                </td>
                <td>${UI.escapeHtml(empleado.documento)}</td>
                <td>
                    ${UI.escapeHtml(empleado.telefono)}
                    <span class="cell-sub">${UI.escapeHtml(empleado.correo)}</span>
                </td>
                <td>
                    ${UI.escapeHtml(empleado.cargo)}
                    <span class="cell-sub">${UI.escapeHtml(empleado.area)}</span>
                </td>
                <td>${UI.escapeHtml(UI.formatDate(empleado.fecha_ingreso))}</td>
                <td>${UI.estadoBadge(empleado.estado)}</td>
                <td>
                    <div class="row-actions">
                        <a class="button button--sm" href="empleado_form.html?id=${encodeURIComponent(empleado.id)}">Editar</a>
                        <button class="button button--sm ${empleado.estado === "activo" ? "button--danger" : "button--success"}"
                                type="button" data-action="estado" data-id="${empleado.id}" data-estado="${UI.escapeHtml(empleado.estado)}">
                            ${estado === "inactivo" ? "Inactivar" : "Activar"}
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }
})();
