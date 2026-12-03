const Session = (() => {
    const KEY = "cs_incapacidades_session";
    let cache = load();

    function load() {
        try {
            const raw = localStorage.getItem(KEY);
            if (!raw) return null;

            const data = JSON.parse(raw);
            if (!data || !data.token || !data.user) return null;
            return data;
        } catch (error) {
            localStorage.removeItem(KEY);
            return null;
        }
    }

    function persist() {
        if (cache) {
            localStorage.setItem(KEY, JSON.stringify(cache));
        }
    }

    function get() {
        return cache;
    }

    function getToken() {
        return cache ? cache.token : null;
    }

    function getUser() {
        return cache ? cache.user : null;
    }

    function save(data) {
        cache = { token: data.token, user: data.user };
        persist();
        return cache;
    }

    function clear() {
        cache = null;
        localStorage.removeItem(KEY);
    }

    async function login(identificador, contrasena) {
        const data = await AuthApi.login(identificador, contrasena);

        if (!data || !data.token || !data.user) {
            throw new Error("Respuesta de autenticación inválida.");
        }

        return save(data);
    }

    async function validate() {
        if (!cache) return null;

        try {
            const data = await AuthApi.validate();

            if (!data || data.valido !== true) {
                clear();
                return null;
            }

            cache.user = {
                ...cache.user,
                id: data.user_id ?? cache.user.id,
                nombre: data.nombre ?? cache.user.nombre,
                correo: data.correo ?? cache.user.correo,
                usuario: data.usuario ?? cache.user.usuario,
                rol: data.rol ?? cache.user.rol
            };
            persist();
            return cache;
        } catch (error) {
            if (error.status === 401) {
                clear();
                return null;
            }
            throw error;
        }
    }

    async function logout() {
        const token = getToken();
        clear();

        if (token) {
            try {
                await fetch(`${API_CONFIG.auth}/api/auth/logout`, {
                    method: "POST",
                    headers: {
                        Accept: "application/json",
                        Authorization: `Bearer ${token}`
                    }
                });
            } catch (error) {
                // La sesión local ya se limpió; el servicio puede estar apagado.
            }
        }

        window.location.href = "index.html";
    }

    function requireAuth() {
        if (!cache) {
            window.location.href = "index.html";
            return false;
        }
        return true;
    }

    return { KEY, get, getToken, getUser, save, clear, login, validate, logout, requireAuth };
})();
