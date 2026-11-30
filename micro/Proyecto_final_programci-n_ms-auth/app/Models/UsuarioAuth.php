<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuarioAuth extends Model
{
    protected $table = 'usuarios';
    public $timestamps = false;
    protected $fillable = [
        'nombre',
        'correo',
        'contrasena',
        'rol',
        'token'
    ];
    protected $hidden = [
        'contrasena'
    ];
}