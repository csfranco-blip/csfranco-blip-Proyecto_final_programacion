<?php

use App\Middlewares\TokenMiddleware;
use App\Presentation\Repositories\AuthRepository;
use App\Presentation\Repositories\TokenRepository;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->post('/api/auth/login', [AuthRepository::class, 'login']);
    $app->post('/api/auth/logout', [AuthRepository::class, 'logout']);
    $app->get('/api/auth/validate', [AuthRepository::class, 'validate']);
    $app->get('/api/auth/usuarios', [AuthRepository::class, 'buscarUsuario'])->add(new TokenMiddleware());
    $app->post('/api/auth/register', [AuthRepository::class, 'register']);

    $app->group('/api/tokens', function (RouteCollectorProxy $group) {
        $group->get('', [TokenRepository::class, 'all']);
        $group->get('/usuario/{user_id}', [TokenRepository::class, 'byUser']);
        $group->get('/{id}', [TokenRepository::class, 'find']);
        $group->put('/{id}/revoke', [TokenRepository::class, 'revoke']);
        $group->delete('/{id}', [TokenRepository::class, 'delete']);
    })->add(new TokenMiddleware());
};
