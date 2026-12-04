<?php

namespace App\Controllers;

use App\Models\Seguimiento;
use App\Support\HttpClient;
use DateTimeImmutable;
use Exception;
use Illuminate\Database\Eloquent\Collection;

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

    function obtenerPorEmpleado(int $empleado_id, string $token): Collection
    {
        // Las incapacidades pertenecen a ms-incapacidades: se consultan por API.
        $incapacidadesUrl = HttpClient::serviceUrl('INCAPACIDADES_URL', 'http://127.0.0.1:8002');
        $respuesta = HttpClient::get($incapacidadesUrl . '/incapacidades/empleado/' . $empleado_id, $token);

        if (!$respuesta['ok']) {
            throw new Exception(
                'No se pudieron consultar las incapacidades del empleado: '
                    . ($respuesta['error'] ?? 'servicio no disponible'),
                503
            );
        }

        $incapacidades = is_array($respuesta['data']) ? $respuesta['data'] : [];
        $incapacidadesIds = array_values(array_filter(array_map(
            fn ($item) => (int) ($item['id'] ?? 0),
            $incapacidades
        )));

        if (empty($incapacidadesIds)) {
            return new Collection();
        }

        return Seguimiento::whereIn("incapacidad_id", $incapacidadesIds)
            ->orderBy("fecha", "desc")
            ->orderBy("id", "desc")
            ->get();
    }

    function registrarEvento(array $data, string $token, array $authUser): Seguimiento
    {
        $datos = $this->validarDatos($data);
        $this->validarUsuarioResponsable($datos["usuario_responsable"], $token, $authUser);

        $incapacidadesUrl = HttpClient::serviceUrl('INCAPACIDADES_URL', 'http://127.0.0.1:8002');

        $consulta = HttpClient::get($incapacidadesUrl . '/incapacidades/' . $datos["incapacidad_id"], $token);

        if ($consulta['status'] === 404) {
            throw new Exception("La incapacidad con ID {$datos["incapacidad_id"]} no existe", 404);
        }

        if (!$consulta['ok'] || !is_array($consulta['data'])) {
            throw new Exception(
                'No se pudo consultar la incapacidad: ' . ($consulta['error'] ?? 'servicio no disponible'),
                503
            );
        }

        $incapacidad = $consulta['data'];
        $this->validarTransicion((string) ($incapacidad["estado"] ?? 'registrada'), (string) $datos["estado"]);

        // El estado de la incapacidad se mantiene sincronizado con el seguimiento.
        $actualizacion = HttpClient::put(
            $incapacidadesUrl . '/incapacidades/' . $datos["incapacidad_id"],
            [
                'empleado_id' => $incapacidad['empleado_id'] ?? null,
                'fecha_inicio' => $incapacidad['fecha_inicio'] ?? null,
                'fecha_fin' => $incapacidad['fecha_fin'] ?? null,
                'tipo' => $incapacidad['tipo'] ?? null,
                'diagnostico_general' => $incapacidad['diagnostico_general'] ?? null,
                'entidad_medica' => $incapacidad['entidad_medica'] ?? null,
                'observaciones' => $incapacidad['observaciones'] ?? null,
                'estado' => $datos["estado"],
            ],
            $token
        );

        if (!$actualizacion['ok']) {
            $codigo = in_array($actualizacion['status'], [400, 404, 409], true)
                ? $actualizacion['status']
                : 503;

            throw new Exception(
                'No se pudo actualizar el estado de la incapacidad: '
                    . ($actualizacion['error'] ?? 'servicio no disponible'),
                $codigo
            );
        }

        $seguimiento = new Seguimiento();
        $seguimiento->incapacidad_id = $datos["incapacidad_id"];
        $seguimiento->fecha = $datos["fecha"];
        $seguimiento->comentario = $datos["comentario"];
        $seguimiento->estado = $datos["estado"];
        $seguimiento->usuario_responsable = $datos["usuario_responsable"];
        $seguimiento->save();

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

    private function validarUsuarioResponsable(string $usuarioResponsable, string $token, array $authUser): void
    {
        // Los usuarios pertenecen a ms-auth: se validan por su API.
        $authUrl = HttpClient::serviceUrl('AUTH_URL', 'http://127.0.0.1:8000');
        $respuesta = HttpClient::get(
            $authUrl . '/api/auth/usuarios?identificador=' . rawurlencode($usuarioResponsable),
            $token
        );

        if ($respuesta['status'] === 404) {
            throw new Exception("El usuario responsable no existe o está inactivo", 404);
        }

        if ($respuesta['ok']) {
            return;
        }

        // Si ms-auth no responde, se valida contra la sesión autenticada.
        $permitidos = array_filter([
            $authUser['usuario'] ?? null,
            $authUser['correo'] ?? null,
            $authUser['nombre'] ?? null,
        ]);

        if (!in_array($usuarioResponsable, $permitidos, true)) {
            throw new Exception("No se pudo validar el usuario responsable", 503);
        }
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

        if ($incapacidadId <= 0) {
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

        return [
            "incapacidad_id" => $incapacidadId,
            "fecha" => $fecha,
            "comentario" => trim((string) $data["comentario"]),
            "estado" => $estado,
            "usuario_responsable" => trim((string) $data["usuario_responsable"]),
        ];
    }
}
