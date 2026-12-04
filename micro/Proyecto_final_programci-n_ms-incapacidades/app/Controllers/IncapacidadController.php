<?php

namespace App\Controllers;

use App\Models\Incapacidad;
use App\Support\HttpClient;
use DateTimeImmutable;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class IncapacidadController
{
    private const ESTADOS = ['registrada', 'en_revision', 'aprobada', 'rechazada', 'finalizada'];
    private const TIPOS = ['enfermedad_general', 'accidente_laboral', 'licencia_medica', 'incapacidad_temporal'];

    private const TRANSICIONES = [
        'registrada' => ['en_revision', 'aprobada', 'rechazada'],
        'en_revision' => ['aprobada', 'rechazada'],
        'aprobada' => ['finalizada'],
        'rechazada' => ['finalizada'],
        'finalizada' => [],
    ];

    function get_incapacidades(array $filtros = []): Collection
    {
        $query = Incapacidad::query();

        if (!empty($filtros['estado'])) {
            $this->validarEstado($filtros['estado']);
            $query->where('estado', $filtros['estado']);
        }

        if (!empty($filtros['tipo'])) {
            $this->validarTipo($filtros['tipo']);
            $query->where('tipo', $filtros['tipo']);
        }

        if (!empty($filtros['empleado_id'])) {
            $query->where('empleado_id', (int) $filtros['empleado_id']);
        }

        if (!empty($filtros['fecha'])) {
            $this->validarFecha($filtros['fecha'], 'fecha');
            $query->whereDate('fecha_inicio', '<=', $filtros['fecha'])
                ->whereDate('fecha_fin', '>=', $filtros['fecha']);
        }

        if (!empty($filtros['fecha_inicio'])) {
            $this->validarFecha($filtros['fecha_inicio'], 'fecha_inicio');
            $query->whereDate('fecha_inicio', '>=', $filtros['fecha_inicio']);
        }

        if (!empty($filtros['fecha_fin'])) {
            $this->validarFecha($filtros['fecha_fin'], 'fecha_fin');
            $query->whereDate('fecha_fin', '<=', $filtros['fecha_fin']);
        }

        if (!empty($filtros['buscar'])) {
            $termino = '%' . $filtros['buscar'] . '%';
            $query->where(function ($subquery) use ($termino) {
                $subquery->where('diagnostico_general', 'like', $termino)
                    ->orWhere('entidad_medica', 'like', $termino)
                    ->orWhere('observaciones', 'like', $termino);
            });
        }

        return $query->orderByDesc('fecha_inicio')->orderByDesc('id')->get();
    }

    function get_incapacidades_por_empleado(int $empleado_id): Collection
    {
        return Incapacidad::where('empleado_id', $empleado_id)
            ->orderBy('fecha_inicio', 'desc')
            ->get();
    }

    function find_incapacidad(int $id): Incapacidad
    {
        return Incapacidad::findOrFail($id);
    }

    function create(array $data, string $token): Incapacidad
    {
        $datos = $this->prepararDatos($data, $token);

        $this->validarDuplicado(
            $datos['empleado_id'],
            $datos['fecha_inicio'],
            $datos['fecha_fin']
        );

        $incapacidad = new Incapacidad();
        $this->asignarDatos($incapacidad, $datos);
        $incapacidad->save();

        return $incapacidad->fresh();
    }

    function update(int $id, array $data, string $token): Incapacidad
    {
        $incapacidad = Incapacidad::findOrFail($id);

        $actual = $incapacidad->toArray();
        $datos = $this->prepararDatos(array_merge($actual, $data), $token, $id);

        $this->validarTransicion((string) $incapacidad->estado, (string) $datos['estado']);

        $this->validarDuplicado(
            $datos['empleado_id'],
            $datos['fecha_inicio'],
            $datos['fecha_fin'],
            $id
        );

        $this->asignarDatos($incapacidad, $datos);
        $incapacidad->save();

        return $incapacidad->fresh();
    }

    function finalizar(int $id): Incapacidad
    {
        $incapacidad = Incapacidad::findOrFail($id);
        $this->validarTransicion((string) $incapacidad->estado, 'finalizada');

        $incapacidad->estado = 'finalizada';
        $incapacidad->save();

        return $incapacidad->fresh();
    }

    function delete(int $id): Incapacidad
    {
        $incapacidad = Incapacidad::findOrFail($id);
        $incapacidad->delete();
        return $incapacidad;
    }

    private function prepararDatos(array $data, string $token, ?int $idExcluir = null): array
    {
        $requeridos = [
            'empleado_id',
            'fecha_inicio',
            'fecha_fin',
            'tipo',
            'diagnostico_general',
            'entidad_medica',
        ];

        foreach ($requeridos as $campo) {
            if (!isset($data[$campo]) || trim((string) $data[$campo]) === '') {
                throw new Exception("El campo '{$campo}' es obligatorio", 400);
            }
        }

        $empleadoId = (int) $data['empleado_id'];

        if ($empleadoId <= 0) {
            throw new Exception("El empleado indicado no existe", 404);
        }

        // El empleado pertenece a otro microservicio: se valida por su API REST.
        $empleadosUrl = HttpClient::serviceUrl('EMPLEADOS_URL', 'http://127.0.0.1:8001');
        $respuestaEmpleado = HttpClient::get($empleadosUrl . '/empleados/' . $empleadoId, $token);

        if ($respuestaEmpleado['status'] === 404) {
            throw new Exception("El empleado indicado no existe", 404);
        }

        if (!$respuestaEmpleado['ok'] || !is_array($respuestaEmpleado['data'])) {
            throw new Exception(
                "No fue posible validar el empleado: " . ($respuestaEmpleado['error'] ?? 'servicio no disponible'),
                503
            );
        }

        $fechaInicio = (string) $data['fecha_inicio'];
        $fechaFin = (string) $data['fecha_fin'];

        $this->validarFecha($fechaInicio, 'fecha_inicio');
        $this->validarFecha($fechaFin, 'fecha_fin');

        if ($fechaFin < $fechaInicio) {
            throw new Exception("La fecha fin no puede ser menor que la fecha inicio", 400);
        }

        $this->validarTipo((string) $data['tipo']);

        $estado = $data['estado'] ?? 'registrada';
        $this->validarEstado((string) $estado);

        $inicio = new DateTimeImmutable($fechaInicio);
        $fin = new DateTimeImmutable($fechaFin);
        $dias = (int) $inicio->diff($fin)->days + 1;

        return [
            'empleado_id' => $empleadoId,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'tipo' => (string) $data['tipo'],
            'diagnostico_general' => trim((string) $data['diagnostico_general']),
            'entidad_medica' => trim((string) $data['entidad_medica']),
            'observaciones' => isset($data['observaciones']) && trim((string) $data['observaciones']) !== ''
                ? trim((string) $data['observaciones'])
                : null,
            'dias_incapacidad' => $dias,
            'estado' => (string) $estado,
        ];
    }

    private function asignarDatos(Incapacidad $incapacidad, array $datos): void
    {
        $incapacidad->empleado_id = $datos['empleado_id'];
        $incapacidad->fecha_inicio = $datos['fecha_inicio'];
        $incapacidad->fecha_fin = $datos['fecha_fin'];
        $incapacidad->tipo = $datos['tipo'];
        $incapacidad->diagnostico_general = $datos['diagnostico_general'];
        $incapacidad->entidad_medica = $datos['entidad_medica'];
        $incapacidad->observaciones = $datos['observaciones'];
        $incapacidad->dias_incapacidad = $datos['dias_incapacidad'];
        $incapacidad->estado = $datos['estado'];
    }

    private function validarDuplicado(int $empleadoId, string $fechaInicio, string $fechaFin, ?int $idExcluir = null): void
    {
        $query = Incapacidad::where('empleado_id', $empleadoId)
            ->whereDate('fecha_inicio', '<=', $fechaFin)
            ->whereDate('fecha_fin', '>=', $fechaInicio);

        if ($idExcluir !== null) {
            $query->where('id', '!=', $idExcluir);
        }

        if ($query->exists()) {
            throw new Exception("Ya existe una incapacidad registrada para el empleado en ese rango de fechas", 409);
        }
    }

    private function validarEstado(string $estado): void
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new Exception("Estado no válido", 400);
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

    private function validarTipo(string $tipo): void
    {
        if (!in_array($tipo, self::TIPOS, true)) {
            throw new Exception("Tipo de incapacidad no válido", 400);
        }
    }

    private function validarFecha(string $fecha, string $campo): void
    {
        $objeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if (!$objeto || $objeto->format('Y-m-d') !== $fecha) {
            throw new Exception("La {$campo} no es válida. Use el formato AAAA-MM-DD", 400);
        }
    }
}
