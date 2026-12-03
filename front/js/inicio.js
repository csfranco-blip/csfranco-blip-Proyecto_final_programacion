(async () => {
    if (!(await UI.initPage("inicio"))) return;

    const statsRoot = document.getElementById("stats");
    const recentRoot = document.getElementById("recent-activity");
    const controlRoot = document.getElementById("control-tiempos");

    try {
        const [resumen, recientes, control, incapacidades, empleados] = await Promise.all([
            ReportesApi.resumen(),
            SeguimientoApi.recent(8),
            SeguimientoApi.controlTiempos().catch(() => []),
            IncapacidadesApi.list().catch(() => []),
            EmpleadosApi.list().catch(() => [])
        ]);

        const empleadosPorId = new Map(empleados.map((item) => [Number(item.id), item]));
        const incapacidadesPorId = new Map(incapacidades.map((item) => [Number(item.id), item]));

        renderStats(resumen || {}, control || []);
        renderRecent(recientes || [], incapacidadesPorId, empleadosPorId);
        renderControl(control || [], incapacidadesPorId, empleadosPorId);
    } catch (error) {
        statsRoot.innerHTML = `<p class="error-message">${UI.escapeHtml(error.message)}</p>`;
        recentRoot.innerHTML = `<p class="error-message">No se pudo cargar la actividad.</p>`;
        controlRoot.innerHTML = `<p class="error-message">No se pudo cargar el control de tiempos.</p>`;
        UI.showToast(error.message, "error");
    }

    function renderStats(data, control) {
        const alertas = control.filter((item) => item.vencida_sin_cierre || item.supera_limite_legal).length;

        statsRoot.innerHTML = `
            <article class="stat-card">
                <span class="stat-card__label">Empleados</span>
                <strong class="stat-card__value">${UI.escapeHtml(data.total_empleados ?? 0)}</strong>
                <span class="stat-card__foot">Plantilla registrada</span>
            </article>
            <article class="stat-card">
                <span class="stat-card__label">Incapacidades</span>
                <strong class="stat-card__value">${UI.escapeHtml(data.total_incapacidades ?? 0)}</strong>
                <span class="stat-card__foot">Casos médicos registrados</span>
            </article>
            <article class="stat-card">
                <span class="stat-card__label">Días acumulados</span>
                <strong class="stat-card__value">${UI.escapeHtml(data.dias_totales_incapacidad ?? 0)}</strong>
                <span class="stat-card__foot">Total de días certificados</span>
            </article>
            <article class="stat-card">
                <span class="stat-card__label">Alertas de tiempo</span>
                <strong class="stat-card__value">${UI.escapeHtml(alertas)}</strong>
                <span class="stat-card__foot">Revisión administrativa</span>
            </article>
        `;
    }

    function renderRecent(items, incapacidadesPorId, empleadosPorId) {
        if (!items.length) {
            recentRoot.innerHTML = `
                <div class="empty-state">
                    <strong>Sin movimientos todavía</strong>
                    <p>Cuando registres seguimientos aparecerán aquí.</p>
                </div>
            `;
            return;
        }

        recentRoot.innerHTML = `<div class="activity-list">${items.map((item) => {
            const incapacidad = incapacidadesPorId.get(Number(item.incapacidad_id));
            const empleado = incapacidad ? empleadosPorId.get(Number(incapacidad.empleado_id)) : null;
            const nombre = empleado
                ? `${empleado.nombres} ${empleado.apellidos}`
                : `Caso #${item.incapacidad_id}`;

            return `
                <article class="activity-item">
                    <div class="activity-item__body">
                        <div class="activity-item__head">
                            <strong>${UI.escapeHtml(nombre)}</strong>
                            ${UI.estadoBadge(item.estado)}
                        </div>
                        <p>${UI.escapeHtml(item.comentario)}</p>
                        <div class="activity-item__meta">
                            <span>${UI.escapeHtml(UI.formatDate(item.fecha))}</span>
                            <span>Responsable: ${UI.escapeHtml(item.usuario_responsable)}</span>
                            <span>Caso #${UI.escapeHtml(item.incapacidad_id)}</span>
                        </div>
                    </div>
                </article>
            `;
        }).join("")}</div>`;
    }

    function renderControl(items, incapacidadesPorId, empleadosPorId) {
        if (!items.length) {
            controlRoot.innerHTML = `
                <div class="empty-state">
                    <strong>Sin alertas activas</strong>
                    <p>No hay incapacidades aprobadas pendientes de reintegro.</p>
                </div>
            `;
            return;
        }

        controlRoot.innerHTML = `<div class="control-list">${items.slice(0, 5).map((item) => {
            const incapacidad = incapacidadesPorId.get(Number(item.incapacidad_id));
            const empleado = incapacidad ? empleadosPorId.get(Number(incapacidad.empleado_id)) : null;
            const nombre = empleado
                ? `${empleado.nombres} ${empleado.apellidos}`
                : `Caso #${item.incapacidad_id}`;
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
})();
