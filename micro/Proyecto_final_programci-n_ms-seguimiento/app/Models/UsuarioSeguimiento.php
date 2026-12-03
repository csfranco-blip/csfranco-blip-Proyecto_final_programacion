<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuarioSeguimiento extends Model
{
    protected $table = 'usuarios';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'correo',
        'usuario',
        'rol',
        'sesion_activa',
        'estado',
    ];

    protected $hidden = [
        'contrasena',
        'token',
    ];
}
