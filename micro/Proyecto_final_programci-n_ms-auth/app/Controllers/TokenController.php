<?php

namespace App\Controllers;

use App\Models\UsuarioAuth;
use Illuminate\Database\Eloquent\Collection;

class TokenController
{
    public function get_tokens(): Collection
    {
        // Devuelve los usuarios que tienen un token asignado
        return UsuarioAuth::whereNotNull('token')
            ->get(['id', 'nombre', 'correo', 'usuario', 'rol', 'token', 'sesion_activa']);
    }

    public function find_token(int $id): UsuarioAuth
    {
        // Busca por ID del usuario
        return UsuarioAuth::findOrFail($id, ['id', 'nombre', 'correo', 'token', 'sesion_activa']);
    }

    public function get_by_user(int $userId): Collection
    {
        return UsuarioAuth::where('id', $userId)
            ->where('sesion_activa', true)
            ->whereNotNull('token')
            ->get(['id', 'nombre', 'correo', 'token', 'sesion_activa']);
    }

    public function revoke(int $id): UsuarioAuth
    {
        $user = UsuarioAuth::findOrFail($id);
        $user->sesion_activa = false;
        $user->save();
        return $user;
    }

    public function delete(int $id): UsuarioAuth
    {
        $user = UsuarioAuth::findOrFail($id);
        $user->token = null;
        $user->sesion_activa = false;
        $user->save();
        return $user;
    }
}
