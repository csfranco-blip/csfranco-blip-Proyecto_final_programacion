<?php

namespace App\Controllers;

use App\Models\Empleado;
use App\Models\Incapacidad;

class ReporteController
{
    function resumenGeneral(): array
    {
        return [
            'total_empleados' => Empleado::count(),
            'total_incapacidades' => Incapacidad::count(),
            'dias_totales_incapacidad' => (int) Incapacidad::sum('dias_incapacidad'),
            'por_estado' => [
                'registrada' => Incapacidad::where('estado', 'registrada')->count(),
                'en_revision' => Incapacidad::where('estado', 'en_revision')->count(),
                'aprobada' => Incapacidad::where('estado', 'aprobada')->count(),
                'rechazada' => Incapacidad::where('estado', 'rechazada')->count(),
                'finalizada' => Incapacidad::where('estado', 'finalizada')->count(),
            ],
            'por_tipo' => [
                'enfermedad_general' => Incapacidad::where('tipo', 'enfermedad_general')->count(),
                'accidente_laboral' => Incapacidad::where('tipo', 'accidente_laboral')->count(),
                'licencia_medica' => Incapacidad::where('tipo', 'licencia_medica')->count(),
                'incapacidad_temporal' => Incapacidad::where('tipo', 'incapacidad_temporal')->count(),
            ]
        ];
    }

    function reportePorFechas(string $fecha_inicio, string $fecha_fin): array
    {
        $incapacidades = Incapacidad::with('empleado')
            ->whereBetween('fecha_inicio', [$fecha_inicio, $fecha_fin])
            ->get();

        return [
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin,
            'cantidad' => $incapacidades->count(),
            'dias_acumulados' => (int) $incapacidades->sum('dias_incapacidad'),
            'detalle' => $incapacidades
        ];
    }
}
