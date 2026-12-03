const UI = (() => {
    const ESTADOS = {
        registrada: "Registrada",
        en_revision: "En revisión",
        aprobada: "Aprobada",
        rechazada: "Rechazada",
        finalizada: "Finalizada",
        activo: "Activo",
        inactivo: "Inactivo"
    };

    const TIPOS = {
        enfermedad_general: "Enfermedad general",
        accidente_laboral: "Accidente laboral",
        licencia_medica: "Licencia médica",
        incapacidad_temporal: "Incapacidad temporal"
    };

    const TRANSICIONES = {
        registrada: ["registrada", "en_revision", "aprobada", "rechazada"],
        en_revision: ["en_revision", "aprobada", "rechazada"],
        aprobada: ["aprobada", "finalizada"],
        rechazada: ["rechazada", "finalizada"],
        finalizada: ["finalizada"]
    };

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, (character) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[character]));
    }

    function formatDate(value) {
        if (!value) return "—";

        const raw = String(value).slice(0, 10);
        const date = new Date(`${raw}T00:00:00`);

        if (Number.isNaN(date.getTime())) return raw;

        return new Intl.DateTimeFormat("es-CO", {
            day: "2-digit",
            month: "short",
            year: "numeric"
        }).format(date);
    }

    function todayISO() {
        const now = new Date();
        const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
        return local.toISOString().slice(0, 10);
    }

    function estadoLabel(estado) {
        return ESTADOS[estado] || estado || "—";
    }

    function tipoLabel(tipo) {
        return TIPOS[tipo] || tipo || "—";
    }

    function estadoBadge(estado) {
        return `<span class="badge badge--${escapeHtml(estado || "normal")}">${escapeHtml(estadoLabel(estado))}</span>`;
    }

    function nivelBadge(nivel) {
        const value = nivel || "NORMAL";
        const tone = value === "CRITICO" ? "danger" : value === "ALTO" ? "warning" : "success";
        return `<span class="badge badge--${tone}">${escapeHtml(value)}</span>`;
    }

    function calculateDays(inicio, fin) {
        if (!inicio || !fin) return 0;

        const start = new Date(`${inicio}T00:00:00`);
        const end = new Date(`${fin}T00:00:00`);

        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) {
            return 0;
        }

        return Math.round((end - start) / 86400000) + 1;
    }

    function estadosPermitidos(estado) {
        return TRANSICIONES[estado] || TRANSICIONES.registrada;
    }

    function puedeFinalizar(estado) {
        return estado === "aprobada" || estado === "rechazada";
    }

    function showToast(message, type = "success") {
        let root = document.getElementById("toast-root");

        if (!root) {
            root = document.createElement("div");
            root.id = "toast-root";
            root.className = "toast-root";
            document.body.appendChild(root);
        }

        const toast = document.createElement("div");
        toast.className = `toast toast--${type}`;
        toast.textContent = message;
        root.appendChild(toast);

        window.setTimeout(() => {
            toast.classList.add("toast--out");
            window.setTimeout(() => toast.remove(), 220);
        }, 3200);
    }

    function setMessage(element, message, type = "error") {
        if (!element) return;
        element.textContent = message;
        element.className = type === "success" ? "success-message" : "error-message";
        element.hidden = false;
    }

    function clearMessage(element) {
        if (!element) return;
        element.textContent = "";
        element.hidden = true;
    }

    function setLoading(button, loading, text = "Guardando...") {
        if (!button) return;

        if (loading) {
            button.dataset.originalText = button.textContent;
            button.textContent = text;
            button.disabled = true;
        } else {
            button.textContent = button.dataset.originalText || button.textContent;
            button.disabled = false;
        }
    }

    function getParam(name) {
        return new URLSearchParams(window.location.search).get(name);
    }

    function optionsHtml(items, selected, placeholder = "") {
        const options = [];

        if (placeholder !== null) {
            options.push(`<option value="">${escapeHtml(placeholder)}</option>`);
        }

        items.forEach((item) => {
            const value = typeof item === "object" ? item.value : item;
            const label = typeof item === "object" ? item.label : item;
            const isSelected = String(value) === String(selected ?? "");
            options.push(`<option value="${escapeHtml(value)}"${isSelected ? " selected" : ""}>${escapeHtml(label)}</option>`);
        });

        return options.join("");
    }

    function activeNav(page) {
        document.querySelectorAll("[data-nav]").forEach((link) => {
            link.classList.toggle("active", link.dataset.nav === page);
        });
    }

    function renderUser() {
        const user = Session.getUser();
        const label = user ? `${user.nombre} (${user.rol})` : "Usuario";

        document.querySelectorAll("[data-user-name]").forEach((element) => {
            element.textContent = label;
        });
    }

    function bindLogout() {
        document.querySelectorAll("[data-logout]").forEach((button) => {
            button.addEventListener("click", () => Session.logout());
        });
    }

    function initLayout(page) {
        if (!Session.requireAuth()) return false;

        activeNav(page);
        renderUser();
        bindLogout();

        const date = document.querySelector("[data-today]");
        if (date) date.textContent = formatDate(todayISO());

        return true;
    }

    async function initPage(page) {
        if (!initLayout(page)) return false;

        try {
            const session = await Session.validate();
            if (!session) return false;
            renderUser();
            return true;
        } catch (error) {
            showToast(error.message, "error");
            return false;
        }
    }

    return {
        escapeHtml,
        formatDate,
        todayISO,
        estadoLabel,
        tipoLabel,
        estadoBadge,
        nivelBadge,
        calculateDays,
        estadosPermitidos,
        puedeFinalizar,
        showToast,
        setMessage,
        clearMessage,
        setLoading,
        getParam,
        optionsHtml,
        initLayout,
        initPage
    };
})();
