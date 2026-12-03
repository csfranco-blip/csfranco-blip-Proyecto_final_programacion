const API_CONFIG = (() => {
    const host = window.location.hostname || "127.0.0.1";
    const defaults = {
        auth: `http://${host}:8000`,
        empleados: `http://${host}:8001`,
        incapacidades: `http://${host}:8002`,
        seguimiento: `http://${host}:8003`
    };
    const overrides = (window.API_CONFIG && window.API_CONFIG.API) || {};
    return { ...defaults, ...overrides };
})();

const API_SERVICE_NAMES = {
    auth: "autenticación (8000)",
    empleados: "empleados (8001)",
    incapacidades: "incapacidades (8002)",
    seguimiento: "seguimiento (8003)"
};

function buildApiUrl(service, path, params) {
    const base = API_CONFIG[service];
    if (!base) {
        throw new Error(`Microservicio no configurado: ${service}`);
    }

    const normalized = path.startsWith("/") ? path : `/${path}`;
    const url = new URL(`${base}${normalized}`);

    if (params) {
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && String(value).trim() !== "") {
                url.searchParams.set(key, value);
            }
        });
    }

    return url.toString();
}

async function apiRequest(service, path, options = {}) {
    const {
        method = "GET",
        body = null,
        params = null,
        auth = true
    } = options;

    const headers = { Accept: "application/json" };

    if (auth && typeof Session !== "undefined") {
        const token = Session.getToken();
        if (token) {
            headers.Authorization = `Bearer ${token}`;
        }
    }

    if (body !== null) {
        headers["Content-Type"] = "application/json";
    }

    let response;

    try {
        response = await fetch(buildApiUrl(service, path, params), {
            method,
            headers,
            body: body !== null ? JSON.stringify(body) : undefined
        });
    } catch (error) {
        throw new Error(
            `No se pudo conectar con el microservicio de ${API_SERVICE_NAMES[service] || service}. ` +
            "Verifica que esté en ejecución."
        );
    }

    const text = await response.text();
    let data = null;

    if (text) {
        try {
            data = JSON.parse(text);
        } catch (error) {
            data = text;
        }
    }

    if (!response.ok) {
        if (response.status === 401 && auth && typeof Session !== "undefined") {
            Session.clear();
            if (!window.location.pathname.endsWith("index.html")) {
                window.location.href = "index.html?expired=1";
            }
        }

        const message = data && typeof data === "object" && data.error
            ? data.error
            : `Error ${response.status} en la petición`;

        const failure = new Error(message);
        failure.status = response.status;
        failure.data = data;
        throw failure;
    }

    return data;
}

const AuthApi = {
    login: (identificador, contrasena) => apiRequest("auth", "/api/auth/login", {
        method: "POST",
        body: { usuario: identificador, contrasena },
        auth: false
    }),
    validate: () => apiRequest("auth", "/api/auth/validate")
};

const EmpleadosApi = {
    list: (params = {}) => apiRequest("empleados", "/empleados", { params }),
    get: (id) => apiRequest("empleados", `/empleados/${id}`),
    create: (payload) => apiRequest("empleados", "/empleados", { method: "POST", body: payload }),
    update: (id, payload) => apiRequest("empleados", `/empleados/${id}`, { method: "PUT", body: payload }),
    changeStatus: (id, estado) => apiRequest("empleados", `/empleados/${id}/estado`, {
        method: "PATCH",
        body: { estado }
    })
};

const IncapacidadesApi = {
    list: (params = {}) => apiRequest("incapacidades", "/incapacidades", { params }),
    get: (id) => apiRequest("incapacidades", `/incapacidades/${id}`),
    create: (payload) => apiRequest("incapacidades", "/incapacidades", { method: "POST", body: payload }),
    update: (id, payload) => apiRequest("incapacidades", `/incapacidades/${id}`, { method: "PUT", body: payload }),
    finalize: (id) => apiRequest("incapacidades", `/incapacidades/${id}/finalizar`, { method: "PATCH" })
};

const SeguimientoApi = {
    recent: (limite = 50) => apiRequest("seguimiento", "/seguimiento", { params: { limite } }),
    byIncapacidad: (id) => apiRequest("seguimiento", `/seguimiento/incapacidad/${id}`),
    controlTiempos: () => apiRequest("seguimiento", "/seguimiento/control-tiempos"),
    create: (payload) => apiRequest("seguimiento", "/seguimiento", { method: "POST", body: payload })
};

const ReportesApi = {
    resumen: () => apiRequest("incapacidades", "/reportes/resumen")
};
