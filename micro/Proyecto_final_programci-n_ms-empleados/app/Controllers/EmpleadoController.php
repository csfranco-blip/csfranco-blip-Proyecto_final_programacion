<?php

namespace App\Controllers;

use App\Models\Empleado;
use DateTimeImmutable;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class EmpleadoController
{
    private const ESTADOS = ['activo', 'inactivo'];

    function index(?string $estado = null, ?string $area = null, ?string $documento = null, ?string $buscar = null): Collection
    {
        $query = Empleado::query();

        if (!empty($estado)) {
            $this->validarEstado($estado);
            $query->where('estado', $estado);
        }

        if (!empty($area)) {
            $query->where('area', $area);
        }

        if (!empty($documento)) {
            $query->where('documento', 'like', '%' . $documento . '%');
        }

        if (!empty($buscar)) {
            $termino = '%' . $buscar . '%';
            $query->where(function ($subquery) use ($termino) {
                $subquery->where('nombres', 'like', $termino)
                    ->orWhere('apellidos', 'like', $termino)
                    ->orWhere('documento', 'like', $termino)
                    ->orWhere('correo', 'like', $termino)
                    ->orWhere('cargo', 'like', $termino);
            });
        }

        return $query->orderBy('apellidos')->orderBy('nombres')->get();
    }

    function show(int $id): Empleado
    {
        return Empleado::findOrFail($id);
    }

    function buscarPorDocumento(string $documento): Empleado
    {
        return Empleado::where('documento', $documento)->firstOrFail();
    }

    function store(array $data): Empleado
    {
        $requeridos = [
            'nombres',
            'apellidos',
            'documento',
            'correo',
            'telefono',
            'cargo',
            'area',
            'fecha_ingreso',
        ];

        foreach ($requeridos as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo '{$campo}' es obligatorio", 400);
            }
        }

        $data = $this->normalizar($data);
        $this->validarCorreo($data['correo']);
        $this->validarFecha($data['fecha_ingreso']);

        $estado = $data['estado'] ?? 'activo';
        $this->validarEstado($estado);

        if (Empleado::where('documento', $data['documento'])->exists()) {
            throw new Exception("El número de documento ya se encuentra registrado", 409);
        }

        if (Empleado::where('correo', $data['correo'])->exists()) {
            throw new Exception("El correo ya se encuentra registrado", 409);
        }

        $empleado = new Empleado();
        $empleado->nombres = $data['nombres'];
        $empleado->apellidos = $data['apellidos'];
        $empleado->documento = $data['documento'];
        $empleado->correo = $data['correo'];
        $empleado->telefono = $data['telefono'];
        $empleado->cargo = $data['cargo'];
        $empleado->area = $data['area'];
        $empleado->fecha_ingreso = $data['fecha_ingreso'];
        $empleado->estado = $estado;
        $empleado->save();

        return $empleado;
    }

    public function update(int $id, array $data): Empleado
    {
        $empleado = Empleado::findOrFail($id);
        $data = $this->normalizar($data);

        $requeridos = [
            'nombres',
            'apellidos',
            'documento',
            'correo',
            'telefono',
            'cargo',
            'area',
            'fecha_ingreso',
        ];

        foreach ($requeridos as $campo) {
            if (array_key_exists($campo, $data) && $data[$campo] === '') {
                throw new Exception("El campo '{$campo}' no puede estar vacío", 400);
            }
        }

        if (isset($data['correo']) && $data['correo'] !== '') {
            $this->validarCorreo($data['correo']);

            $correoDuplicado = Empleado::where('correo', $data['correo'])
                ->where('id', '!=', $id)
                ->exists();

            if ($correoDuplicado) {
                throw new Exception("El correo ya está en uso por otro empleado", 409);
            }
        }

        if (isset($data['documento']) && $data['documento'] !== '') {
            $docDuplicado = Empleado::where('documento', $data['documento'])
                ->where('id', '!=', $id)
                ->exists();

            if ($docDuplicado) {
                throw new Exception("El documento ya está en uso por otro empleado", 409);
            }
        }

        if (isset($data['fecha_ingreso']) && $data['fecha_ingreso'] !== '') {
            $this->validarFecha($data['fecha_ingreso']);
        }

        if (isset($data['estado']) && $data['estado'] !== '') {
            $this->validarEstado($data['estado']);
            $empleado->estado = $data['estado'];
        }

        foreach (['nombres', 'apellidos', 'documento', 'correo', 'telefono', 'cargo', 'area', 'fecha_ingreso'] as $campo) {
            if (isset($data[$campo]) && $data[$campo] !== '') {
                $empleado->{$campo} = $data[$campo];
            }
        }

        $empleado->save();

        return $empleado;
    }

    function cambiarEstado(int $id, ?string $estado = null): Empleado
    {
        $empleado = Empleado::findOrFail($id);

        if ($estado !== null) {
            $this->validarEstado($estado);
            $empleado->estado = $estado;
        } else {
            $empleado->estado = ($empleado->estado === 'activo') ? 'inactivo' : 'activo';
        }

        $empleado->save();
        return $empleado;
    }

    private function normalizar(array $data): array
    {
        foreach ($data as $campo => $valor) {
            if (is_string($valor)) {
                $data[$campo] = trim($valor);
            }
        }

        return $data;
    }

    private function validarEstado(string $estado): void
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new Exception("Estado no válido. Use 'activo' o 'inactivo'", 400);
        }
    }

    private function validarCorreo(string $correo): void
    {
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("El correo no tiene un formato válido", 400);
        }
    }

    private function validarFecha(string $fecha): void
    {
        $objeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if (!$objeto || $objeto->format('Y-m-d') !== $fecha) {
            throw new Exception("La fecha de ingreso no es válida. Use el formato AAAA-MM-DD", 400);
        }
    }
}
