/*
 * Pantalla de inicio de sesión.
 */
document.addEventListener("DOMContentLoaded", async () => {
    const form = document.getElementById("login-form");
    const errorBox = document.getElementById("login-error");
    const submit = document.getElementById("login-submit");
    const identifier = document.getElementById("identificador");
    const password = document.getElementById("contrasena");

    if (new URLSearchParams(window.location.search).get("expired")) {
        errorBox.textContent = "La sesión anterior venció. Inicia sesión nuevamente.";
        errorBox.hidden = false;
    }

    if (Session.get()) {
        try {
            const session = await Session.validate();
            if (session) {
                window.location.href = "inicio.html";
                return;
            }
        } catch (error) {
            console.error("Error al validar la sesión:", error);
        }
    }

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        errorBox.hidden = true;

        const usuario = identifier.value.trim();
        const contrasena = password.value;

        if (!usuario || !contrasena) {
            errorBox.textContent = "Ingresa tu usuario o correo y tu contraseña.";
            errorBox.hidden = false;
            return;
        }

        submit.disabled = true;
        submit.textContent = "Ingresando...";

        try {
            await Session.login(usuario, contrasena);
            window.location.href = "inicio.html";
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            submit.disabled = false;
            submit.textContent = "Iniciar sesión";
        }
    });
});
