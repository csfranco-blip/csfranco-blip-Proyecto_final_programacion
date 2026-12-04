<?php

namespace App\Controllers;

use App\Models\UsuarioAuth;
use Exception;

class AuthController
{
    public function login(string $identificador, string $password): array
    {
        $identificador = trim($identificador);

        if ($identificador === '' || $password === '') {
            throw new Exception("Usuario/correo y contraseña son obligatorios", 400);
        }

        $user = UsuarioAuth::where("estado", "activo")
            ->where(function ($query) use ($identificador) {
                $query->where("correo", $identificador)
                    ->orWhere("usuario", $identificador);
            })
            ->first();

        if (!$user) {
            throw new Exception("Credenciales inválidas", 401);
        }

        $passwordValida = password_verify($password, $user->contrasena);
        $passwordPlano = !$passwordValida && hash_equals((string) $user->contrasena, $password);

        if (!$passwordValida && !$passwordPlano) {
            throw new Exception("Credenciales inválidas", 401);
        }

        if ($passwordPlano) {
            $user->contrasena = password_hash($password, PASSWORD_DEFAULT);
        }

        $tokenString = bin2hex(random_bytes(32));
        $user->token = $tokenString;
        $user->sesion_activa = true;
        $user->save();

        return [
            "token" => $user->token,
            "user" => [
                "id" => $user->id,
                "nombre" => $user->nombre,
                "correo" => $user->correo,
                "usuario" => $user->usuario,
                "rol" => $user->rol
            ]
        ];
    }

    public function logout(string $tokenString): bool
    {
        $tokenString = trim($tokenString);

        if ($tokenString === '') {
            throw new Exception("Token requerido", 400);
        }

        $user = UsuarioAuth::where("token", $tokenString)->first();

        if (!$user) {
            throw new Exception("Token no encontrado", 404);
        }

        $user->token = null;
        $user->sesion_activa = false;
        $user->save();

        return true;
    }

    public function validarToken(string $tokenString): array
    {
        $tokenString = trim($tokenString);

        if ($tokenString === '') {
            throw new Exception("Token requerido", 401);
        }

        $user = UsuarioAuth::where("token", $tokenString)
            ->where("sesion_activa", true)
            ->where("estado", "activo")
            ->first();

        if (!$user) {
            throw new Exception("Token inválido o sesión inactiva", 401);
        }

        return [
            "valido" => true,
            "user_id" => $user->id,
            "nombre" => $user->nombre,
            "correo" => $user->correo,
            "usuario" => $user->usuario,
            "rol" => $user->rol
        ];
    }

    public function buscarUsuarioActivo(string $identificador): array
    {
        $identificador = trim($identificador);

        if ($identificador === '') {
            throw new Exception("Identificador de usuario requerido", 400);
        }

        $user = UsuarioAuth::where("estado", "activo")
            ->where(function ($query) use ($identificador) {
                $query->where("usuario", $identificador)
                    ->orWhere("correo", $identificador)
                    ->orWhere("nombre", $identificador);
            })
            ->first();

        if (!$user) {
            throw new Exception("El usuario no existe o está inactivo", 404);
        }

        return [
            "id" => $user->id,
            "nombre" => $user->nombre,
            "correo" => $user->correo,
            "usuario" => $user->usuario,
            "rol" => $user->rol,
            "estado" => $user->estado,
        ];
    }

    public function register(array $data): UsuarioAuth
    {
        $requeridos = ['nombre', 'correo', 'usuario', 'contrasena'];

        foreach ($requeridos as $campo) {
            if (empty($data[$campo])) {
                throw new Exception("El campo '{$campo}' es obligatorio", 400);
            }
        }

        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El correo no tiene un formato válido", 400);
        }

        if (UsuarioAuth::where("correo", $data['correo'])->exists()) {
            throw new Exception("El correo ya está registrado", 409);
        }

        if (UsuarioAuth::where("usuario", $data['usuario'])->exists()) {
            throw new Exception("El usuario ya está registrado", 409);
        }

        $rolesPermitidos = ['administrador', 'gestion_humana', 'empleado'];
        $rol = $data['rol'] ?? 'empleado';

        if (!in_array($rol, $rolesPermitidos, true)) {
            throw new Exception("Rol no válido", 400);
        }

        $user = new UsuarioAuth();
        $user->nombre = trim($data['nombre']);
        $user->correo = trim($data['correo']);
        $user->usuario = trim($data['usuario']);
        $user->contrasena = password_hash($data['contrasena'], PASSWORD_DEFAULT);
        $user->rol = $rol;
        $user->estado = 'activo';
        $user->sesion_activa = false;
        $user->save();

        return $user;
    }
}
