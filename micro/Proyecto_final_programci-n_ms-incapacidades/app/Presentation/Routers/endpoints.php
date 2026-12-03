<?php

use App\Middlewares\TokenMiddleware;
use App\Presentation\Repositories\IncapacidadRepository;
use App\Presentation\Repositories\ReporteRepository;
use Slim\Routing\RouteCollectorProxy;

$middleware = new TokenMiddleware();

$app->group('/incapacidades', function (RouteCollectorProxy $group) {
    $group->get('', [IncapacidadRepository::class, 'all']);
    $group->get('/empleado/{empleado_id}', [IncapacidadRepository::class, 'porEmpleado']);
    $group->get('/{id}', [IncapacidadRepository::class, 'find']);
    $group->post('', [IncapacidadRepository::class, 'create']);
    $group->put('/{id}', [IncapacidadRepository::class, 'update']);
    $group->patch('/{id}/finalizar', [IncapacidadRepository::class, 'finalizar']);
    $group->delete('/{id}', [IncapacidadRepository::class, 'delete']);
})->add($middleware);

$app->group('/reportes', function (RouteCollectorProxy $group) {
    $group->get('/resumen', [ReporteRepository::class, 'resumen']);
    $group->get('/fechas', [ReporteRepository::class, 'porFechas']);
})->add($middleware);
