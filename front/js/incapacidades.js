(async () => {
    if (!(await UI.initPage("incapacidades"))) return;

    const form = document.getElementById("filtros-incapacidades");
    const tbody = document.getElementById("incapacidades-tbody");
    const count = document.getElementById("incapacidades-count");
    const empleadoSelect = document.getElementById("filtro-empleado");
    const pageMessage = document.getElementById("page-message");
    const filtros = { empleado_id: "", estado: "", tipo: "", fecha: "" };
    let empleadosPorId = new Map();

    const ok = UI.getParam("ok");
    if (ok === "creado") UI.showToast("Incapacidad registrada correctamente.");
    if (ok === "actualizado") UI.showToast("Incapacidad actualizada correctamente.");
    if (ok === "finalizada") UI.showToast("Incapacidad finalizada correctamente.");

    await cargarEmpleados();
    await cargarTabla();

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        leerFiltros();
        cargarTabla();
    });

    ["filtro-empleado", "filtro-estado", "filtro-tipo"].forEach((id) => {
        document.getElementById(id).addEventListener("change", () => {
            leerFiltros();
            cargarTabla();
        });
    });

    document.getElementById("limpiar-filtros").addEventListener("click", () => {
        form.reset();
        filtros.empleado_id = "";
        filtros.estado = "";
        filtros.tipo = "";
        filtros.fecha = "";
        cargarTabla();
    });

    tbody.addEventListener("click", async (event) => {
        const button = event.target.closest("[data-action='finalizar']");
        if (!button) return;

        const id = Number(button.dataset.id);
        if (!window.confirm(`¿Deseas marcar como finalizada la incapacidad #${id}?`)) return;

        try {
            await IncapacidadesApi.finalize(id);
            window.location.href = "incapacidades.html?ok=finalizada";
        } catch (error) {
            UI.showToast(error.message, "error");
        }
    });

    function leerFiltros() {
        const data = new FormData(form);
        filtros.empleado_id = String(data.get("empleado_id") || "");
        filtros.estado = String(data.get("estado") || "");
        filtros.tipo = String(data.get("tipo") || "");
        filtros.fecha = String(data.get("fecha") || "");
    }

    async function cargarEmpleados() {
        try {
            const empleados = await EmpleadosApi.list();
            empleadosPorId = new Map(empleados.map((item) => [Number(item.id), item]));

            empleadoSelect.innerHTML = `<option value="">Todos los empleados</option>` +
                empleados.map((empleado) => {
                    const label = `${empleado.nombres} ${empleado.apellidos} · ${empleado.documento}`;
                    return `<option value="${empleado.id}">${UI.escapeHtml(label)}</option>`;
                }).join("");
        } catch (error) {
            UI.setMessage(pageMessage, error.message);
        }
    }

    async function cargarTabla() {
        UI.clearMessage(pageMessage);
        tbody.innerHTML = `<tr><td colspan="7"><div class="skeleton skeleton--tall"></div></td></tr>`;

        try {
            const incapacidades = await IncapacidadesApi.list(filtros);
            count.textContent = `${incapacidades.length} caso(s)`;

            tbody.innerHTML = incapacidades.length
                ? incapacidades.map(filaIncapacidad).join("")
                : `<tr><td colspan="7"><div class="empty-state"><strong>No hay incapacidades para mostrar</strong><p>Ajusta los filtros o registra un nuevo caso médico.</p></div></td></tr>`;
        } catch (error) {
            count.textContent = "Error";
            tbody.innerHTML = "";
            UI.setMessage(pageMessage, error.message);
        }
    }

    function filaIncapacidad(incapacidad) {
        const empleado = incapacidad.empleado || empleadosPorId.get(Number(incapacidad.empleado_id));
        const nombre = empleado
            ? `${empleado.nombres} ${empleado.apellidos}`
            : `Empleado #${incapacidad.empleado_id}`;

        return `
            <tr>
                <td>
                    <strong>${UI.escapeHtml(nombre)}</strong>
                    <span class="cell-sub">${UI.escapeHtml(empleado ? empleado.documento : "")}</span>
                </td>
                <td>
                    ${UI.escapeHtml(UI.formatDate(incapacidad.fecha_inicio))}
                    <span class="cell-sub">al ${UI.escapeHtml(UI.formatDate(incapacidad.fecha_fin))}</span>
                </td>
                <td>${UI.escapeHtml(incapacidad.dias_incapacidad)}</td>
                <td>${UI.escapeHtml(UI.tipoLabel(incapacidad.tipo))}</td>
                <td>
                    ${UI.escapeHtml(incapacidad.diagnostico_general)}
                    <span class="cell-sub">${UI.escapeHtml(incapacidad.entidad_medica)}</span>
                </td>
                <td>${UI.estadoBadge(incapacidad.estado)}</td>
                <td>
                    <div class="row-actions">
                        <a class="button button--sm" href="incapacidad_form.html?id=${encodeURIComponent(incapacidad.id)}">Editar</a>
                        <a class="button button--sm" href="seguimiento_form.html?incapacidad=${encodeURIComponent(incapacidad.id)}">Seguimiento</a>
                        ${UI.puedeFinalizar(incapacidad.estado) ? `
                            <button class="button button--sm button--success" type="button"
                                    data-action="finalizar" data-id="${incapacidad.id}">Finalizar</button>
                        ` : ""}
                    </div>
                </td>
            </tr>
        `;
    }
})();
