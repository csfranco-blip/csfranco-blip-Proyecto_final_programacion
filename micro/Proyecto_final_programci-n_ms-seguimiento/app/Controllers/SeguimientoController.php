<?php

namespace App\Controllers;

use App\Models\Incapacidad;
use App\Models\Seguimiento;
use App\Models\UsuarioSeguimiento;
use DateTimeImmutable;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Capsule\Manager as Capsule;

class SeguimientoController
{
    private const ESTADOS = ['registrada', 'en_revision', 'aprobada', 'rechazada', 'finalizada'];

    private const TRANSICIONES = [
        'registrada' => ['en_revision', 'aprobada', 'rechazada'],
        'en_revision' => ['aprobada', 'rechazada'],
        'aprobada' => ['finalizada'],
        'rechazada' => ['finalizada'],
        'finalizada' => [],
    ];

    function obtenerPorIncapacidad(int $incapacidad_id): Collection
    {
        return Seguimiento::where("incapacidad_id", $incapacidad_id)
            ->orderBy("fecha", "asc")
            ->orderBy("id", "asc")
            ->get();
    }

    function obtenerPorEmpleado(int $empleado_id): Collection
    {
        $incapacidadesIds = Incapacidad::where("empleado_id", $empleado_id)->pluck("id")->all();

        if (empty($incapacidadesIds)) {
            return new Collection();
        }

        return Seguimiento::whereIn("incapacidad_id", $incapacidadesIds)
            ->orderBy("fecha", "desc")
            ->orderBy("id", "desc")
            ->get();
    }

    function registrarEvento(array $data): Seguimiento
    {
        $datos = $this->validarDatos($data);

        $seguimiento = Capsule::connection()->transaction(function () use ($datos) {
            $seguimiento = new Seguimiento();
            $seguimiento->incapacidad_id = $datos["incapacidad_id"];
            $seguimiento->fecha = $datos["fecha"];
            $seguimiento->comentario = $datos["comentario"];
            $seguimiento->estado = $datos["estado"];
            $seguimiento->usuario_responsable = $datos["usuario_responsable"];
            $seguimiento->save();

            // El estado de la incapacidad se mantiene sincronizado con el seguimiento.
            $incapacidad = Incapacidad::find($datos["incapacidad_id"]);
            $this->validarTransicion((string) $incapacidad->estado, (string) $datos["estado"]);
            $incapacidad->estado = $datos["estado"];
            $incapacidad->save();

            return $seguimiento;
        });

        return $seguimiento;
    }

    function listarActividadReciente(int $limite = 15): Collection
    {
        $limite = max(1, min($limite, 100));

        return Seguimiento::orderBy("fecha", "desc")
            ->orderBy("id", "desc")
            ->limit($limite)
            ->get();
    }

    private function validarTransicion(string $estadoActual, string $estadoNuevo): void
    {
        if ($estadoActual === $estadoNuevo) {
            return;
        }

        $permitidos = self::TRANSICIONES[$estadoActual] ?? [];

        if (!in_array($estadoNuevo, $permitidos, true)) {
            throw new Exception(
                "Transición de estado no permitida: {$estadoActual} -> {$estadoNuevo}",
                409
            );
        }
    }

    private function validarDatos(array $data): array
    {
        $requeridos = ["incapacidad_id", "comentario", "estado", "usuario_responsable"];

        foreach ($requeridos as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === "") {
                throw new Exception("El campo '{$campo}' es obligatorio", 400);
            }
        }

        $incapacidadId = (int) $data["incapacidad_id"];

        if ($incapacidadId <= 0 || !Incapacidad::whereKey($incapacidadId)->exists()) {
            throw new Exception("La incapacidad con ID {$incapacidadId} no existe", 404);
        }

        $estado = (string) $data["estado"];

        if (!in_array($estado, self::ESTADOS, true)) {
            throw new Exception("Estado de seguimiento no válido", 400);
        }

        $fecha = isset($data["fecha"]) && trim((string) $data["fecha"]) !== ""
            ? trim((string) $data["fecha"])
            : date("Y-m-d");

        $fechaObjeto = DateTimeImmutable::createFromFormat("!Y-m-d", $fecha);

        if (!$fechaObjeto || $fechaObjeto->format("Y-m-d") !== $fecha) {
            throw new Exception("La fecha del seguimiento no es válida. Use el formato AAAA-MM-DD", 400);
        }

        $usuarioResponsable = trim((string) $data["usuario_responsable"]);
        $usuarioExiste = UsuarioSeguimiento::where("estado", "activo")
            ->where(function ($query) use ($usuarioResponsable) {
                $query->where("usuario", $usuarioResponsable)
                    ->orWhere("correo", $usuarioResponsable)
                    ->orWhere("nombre", $usuarioResponsable);
            })
            ->exists();

        if (!$usuarioExiste) {
            throw new Exception("El usuario responsable no existe o está inactivo", 404);
        }

        return [
            "incapacidad_id" => $incapacidadId,
            "fecha" => $fecha,
            "comentario" => trim((string) $data["comentario"]),
            "estado" => $estado,
            "usuario_responsable" => $usuarioResponsable,
        ];
    }
}
