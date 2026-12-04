<?php

namespace App\Controllers;

use App\Models\Seguimiento;
use App\Support\HttpClient;
use DateTime;
use Exception;

class ControlTiempoController
{
    private const LIMITE_EPS_DIAS = 180;
    private const LIMITE_MAXIMO_LEGAL_DIAS = 540;

    function calcularVencimientos(string $token): array
    {
        $incapacidadesActivas = $this->obtenerIncapacidadesActivas($token);
        $hoy = new DateTime("today");
        $resultados = [];

        foreach ($incapacidadesActivas as $incapacidad) {
            $incapacidadId = (int) $incapacidad["id"];

            $ultimoSeguimiento = Seguimiento::where("incapacidad_id", $incapacidadId)
                ->orderBy("fecha", "desc")
                ->orderBy("id", "desc")
                ->first();

            if ($ultimoSeguimiento && in_array($ultimoSeguimiento->estado, ["finalizada", "rechazada"])) {
                continue;
            }

            $fechaInicio = new DateTime($incapacidad["fecha_inicio"]);
            $fechaFin = new DateTime($incapacidad["fecha_fin"]);

            $diasTotales = (int) $fechaInicio->diff($fechaFin)->days + 1;

            $fechaReintegro = (clone $fechaFin)->modify("+1 day");
            $diferencia = $hoy->diff($fechaReintegro);
            $diasParaReintegro = $diferencia->invert ? -$diferencia->days : $diferencia->days;

            $alertaLegal = $this->evaluarLimiteLegal($diasTotales);

            $resultados[] = [
                "incapacidad_id"       => $incapacidadId,
                "empleado_id"          => $incapacidad["empleado_id"] ?? null,
                "estado_seguimiento"   => $ultimoSeguimiento ? $ultimoSeguimiento->estado : "registrada",
                "ultimo_comentario"    => $ultimoSeguimiento ? $ultimoSeguimiento->comentario : null,
                "fecha_inicio"         => $fechaInicio->format("Y-m-d"),
                "fecha_fin"            => $fechaFin->format("Y-m-d"),
                "fecha_reintegro"      => $fechaReintegro->format("Y-m-d"),
                "dias_totales"         => $diasTotales,
                "dias_para_reintegro"  => $diasParaReintegro,
                "vencida_sin_cierre"   => $diasParaReintegro < 0,
                "supera_limite_legal"  => $alertaLegal["supera_limite"],
                "nivel_alerta"         => $alertaLegal["nivel"],
                "detalle_legal"        => $alertaLegal["mensaje"],
            ];
        }

        usort($resultados, function ($a, $b) {
            return $a["dias_para_reintegro"] <=> $b["dias_para_reintegro"];
        });

        return $resultados;
    }

    private function evaluarLimiteLegal(int $dias): array
    {
        if ($dias > self::LIMITE_MAXIMO_LEGAL_DIAS) {
            return [
                "supera_limite" => true,
                "nivel"         => "CRITICO",
                "mensaje"       => "Supera el límite máximo de 540 días de cobertura legal.",
            ];
        }

        if ($dias > self::LIMITE_EPS_DIAS) {
            return [
                "supera_limite" => true,
                "nivel"         => "ALTO",
                "mensaje"       => "Supera los 180 días de cobertura EPS (requiere concepto de rehabilitación / AFP).",
            ];
        }

        return [
            "supera_limite" => false,
            "nivel"         => "NORMAL",
            "mensaje"       => "Dentro de los límites legales de cobertura.",
        ];
    }

    private function obtenerIncapacidadesActivas(string $token): array
    {
        // Las incapacidades pertenecen a ms-incapacidades: se consultan por API.
        $incapacidadesUrl = HttpClient::serviceUrl('INCAPACIDADES_URL', 'http://127.0.0.1:8002');
        $respuesta = HttpClient::get($incapacidadesUrl . '/incapacidades?estado=aprobada', $token);

        if (!$respuesta['ok']) {
            throw new Exception(
                'No se pudieron consultar las incapacidades aprobadas: '
                    . ($respuesta['error'] ?? 'servicio no disponible'),
                503
            );
        }

        return is_array($respuesta['data']) ? $respuesta['data'] : [];
    }
}
