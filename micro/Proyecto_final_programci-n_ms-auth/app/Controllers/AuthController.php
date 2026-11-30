<?php

namespace App\Controllers;

use App\Models\UsuarioAuth;
use Exception;

class AuthController
{
    public function login(string $correo, string $password): array
    {
        $user = UsuarioAuth::where("correo", $correo)
            ->where("estado", "activo")
            ->first();

        $passwordValida = $user && (
            password_verify($password, $user->contrasena) || 
            $password === $user->contrasena
        );

        if (!$passwordValida) {
            throw new Exception("Credenciales inválidas", 401);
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
            "rol" => $user->rol
        ];
    }

    public function register(array $data): UsuarioAuth
    {
        if (empty($data['correo']) || empty($data['contrasena']) || empty($data['usuario'])) {
            throw new Exception("Correo, usuario y contraseña requeridos", 400);
        }

        if (UsuarioAuth::where("correo", $data['correo'])->exists()) {
            throw new Exception("El correo ya está registrado", 409);
        }

        $user = new UsuarioAuth();
        $user->nombre = $data['nombre'] ?? '';
        $user->correo = $data['correo'];
        $user->usuario = $data['usuario'];
        $user->contrasena = password_hash($data['contrasena'], PASSWORD_DEFAULT);
        $user->rol = $data['rol'] ?? 'empleado';
        $user->estado = 'activo';
        $user->sesion_activa = false;
        $user->save();

        return $user;
    }
}
