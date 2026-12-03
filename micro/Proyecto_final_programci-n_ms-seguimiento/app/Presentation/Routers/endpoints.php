<?php

use App\Middlewares\TokenMiddleware;
use App\Presentation\Repositories\ControlTiempoRepository;
use App\Presentation\Repositories\SeguimientoRepository;
use Slim\Routing\RouteCollectorProxy;

$app->group('/seguimiento', function (RouteCollectorProxy $group) {
    $group->get('', [SeguimientoRepository::class, 'listarActividadReciente']);
    $group->get('/recientes', [SeguimientoRepository::class, 'listarActividadReciente']);
    $group->get('/control-tiempos', [ControlTiempoRepository::class, 'calcularVencimientos']);
    $group->get('/incapacidad/{incapacidad_id}', [SeguimientoRepository::class, 'obtenerPorIncapacidad']);
    $group->get('/empleado/{empleado_id}', [SeguimientoRepository::class, 'obtenerPorEmpleado']);
    $group->post('', [SeguimientoRepository::class, 'registrarEvento']);
})->add(new TokenMiddleware());
