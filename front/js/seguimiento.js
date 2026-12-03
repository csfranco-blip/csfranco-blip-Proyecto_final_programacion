(async () => {
    if (!(await UI.initPage("seguimiento"))) return;

    const controlRoot = document.getElementById("control-tiempos");
    const controlCount = document.getElementById("control-count");
    const historialRoot = document.getElementById("historial-root");
    const activosRoot = document.getElementById("casos-activos");
    const filtro = document.getElementById("filtro-incapacidad");

    if (UI.getParam("ok")) {
        UI.showToast("Seguimiento registrado y estado actualizado.");
    }

    let empleadosPorId = new Map();
    let incapacidadesPorId = new Map();
    let incapacidades = [];
    let filtroIncapacidad = "";

    try {
        const [empleados, listaIncapacidades, control] = await Promise.all([
            EmpleadosApi.list(),
            IncapacidadesApi.list(),
            SeguimientoApi.controlTiempos().catch(() => [])
        ]);

        empleadosPorId = new Map(empleados.map((item) => [Number(item.id), item]));
        incapacidades = listaIncapacidades;
        incapacidadesPorId = new Map(incapacidades.map((item) => [Number(item.id), item]));

        filtro.innerHTML = `<option value="">Todos los seguimientos recientes</option>` +
            incapacidades.map((incapacidad) => {
                const nombre = nombreEmpleado(incapacidad);
                const label = `#${incapacidad.id} · ${nombre} · ${UI.estadoLabel(incapacidad.estado)}`;
                return `<option value="${incapacidad.id}">${UI.escapeHtml(label)}</option>`;
            }).join("");

        renderControl(control);
        renderActivos(incapacidades);
        await cargarHistorial();
    } catch (error) {
        UI.showToast(error.message, "error");
        controlRoot.innerHTML = `<p class="error-message">${UI.escapeHtml(error.message)}</p>`;
        historialRoot.innerHTML = "";
        activosRoot.innerHTML = "";
    }

    filtro.addEventListener("change", () => {
        filtroIncapacidad = filtro.value;
        cargarHistorial();
    });

    document.getElementById("recargar-historial").addEventListener("click", cargarHistorial);

    async function cargarHistorial() {
        historialRoot.innerHTML = `<div class="skeleton skeleton--tall"></div>`;

        try {
            const data = filtroIncapacidad
                ? await SeguimientoApi.byIncapacidad(filtroIncapacidad)
                : await SeguimientoApi.recent(50);

            historialRoot.innerHTML = data.length
                ? `<div class="timeline">${data.map(itemTimeline).join("")}</div>`
                : `<div class="empty-state"><strong>Sin seguimientos registrados</strong><p>Registra el primer seguimiento para iniciar la trazabilidad.</p></div>`;
        } catch (error) {
            historialRoot.innerHTML = `<p class="error-message">${UI.escapeHtml(error.message)}</p>`;
        }
    }

    function renderControl(items) {
        controlCount.textContent = `${items.length} caso(s)`;

        if (!items.length) {
            controlRoot.innerHTML = `<div class="empty-state"><strong>Sin alertas de tiempo</strong><p>No hay incapacidades aprobadas pendientes de cierre o reintegro.</p></div>`;
            return;
        }

        controlRoot.innerHTML = `<div class="control-list">${items.map((item) => {
            const incapacidad = incapacidadesPorId.get(Number(item.incapacidad_id));
            const nombre = incapacidad ? nombreEmpleado(incapacidad) : `Caso #${item.incapacidad_id}`;
            const dias = Number(item.dias_para_reintegro);
            const tone = item.vencida_sin_cierre ? "danger" : item.supera_limite_legal ? "warning" : "";

            return `
                <article class="control-item ${tone ? `control-item--${tone}` : ""}">
                    <div class="control-item__head">
                        <strong>${UI.escapeHtml(nombre)}</strong>
                        ${UI.nivelBadge(item.nivel_alerta)}
                    </div>
                    <p>${UI.escapeHtml(item.detalle_legal)}</p>
                    <div class="control-item__meta">
                        <span>Fin: ${UI.escapeHtml(UI.formatDate(item.fecha_fin))}</span>
                        <span>Reintegro: ${UI.escapeHtml(UI.formatDate(item.fecha_reintegro))}</span>
                        <span>${dias < 0 ? `Vencido hace ${Math.abs(dias)} día(s)` : `Faltan ${dias} día(s)`}</span>
                    </div>
                    <a class="button button--sm" href="seguimiento_form.html?incapacidad=${encodeURIComponent(item.incapacidad_id)}">Gestionar</a>
                </article>
            `;
        }).join("")}</div>`;
    }

    function renderActivos(items) {
        const activos = items.filter((item) => ["registrada", "en_revision", "aprobada"].includes(item.estado));

        if (!activos.length) {
            activosRoot.innerHTML = `<div class="empty-state"><strong>No hay casos activos</strong><p>Todas las incapacidades están finalizadas o rechazadas.</p></div>`;
            return;
        }

        activosRoot.innerHTML = `<div class="control-list">${activos.slice(0, 10).map((incapacidad) => {
            return `
                <article class="control-item">
                    <div class="control-item__head">
                        <strong>${UI.escapeHtml(nombreEmpleado(incapacidad))}</strong>
                        ${UI.estadoBadge(incapacidad.estado)}
                    </div>
                    <p>${UI.escapeHtml(incapacidad.diagnostico_general)}</p>
                    <div class="control-item__meta">
                        <span>Caso #${incapacidad.id}</span>
                        <span>${UI.escapeHtml(UI.formatDate(incapacidad.fecha_inicio))} al ${UI.escapeHtml(UI.formatDate(incapacidad.fecha_fin))}</span>
                    </div>
                    <a class="button button--sm" href="seguimiento_form.html?incapacidad=${encodeURIComponent(incapacidad.id)}">Gestionar</a>
                </article>
            `;
        }).join("")}</div>`;
    }

    function itemTimeline(item) {
        const incapacidad = incapacidadesPorId.get(Number(item.incapacidad_id));
        const nombre = incapacidad ? nombreEmpleado(incapacidad) : `Caso #${item.incapacidad_id}`;

        return `
            <article class="timeline-item">
                <div class="timeline-item__marker"></div>
                <div class="timeline-item__body">
                    <div class="timeline-item__head">
                        <strong>${UI.escapeHtml(nombre)}</strong>
                        ${UI.estadoBadge(item.estado)}
                    </div>
                    <p>${UI.escapeHtml(item.comentario)}</p>
                    <div class="timeline-item__meta">
                        <span>${UI.escapeHtml(UI.formatDate(item.fecha))}</span>
                        <span>Responsable: ${UI.escapeHtml(item.usuario_responsable)}</span>
                        <span>Caso #${UI.escapeHtml(item.incapacidad_id)}</span>
                    </div>
                </div>
            </article>
        `;
    }

    function nombreEmpleado(incapacidad) {
        const empleado = incapacidad.empleado || empleadosPorId.get(Number(incapacidad.empleado_id));
        return empleado
            ? `${empleado.nombres} ${empleado.apellidos}`
            : `Empleado #${incapacidad.empleado_id}`;
    }
})();
