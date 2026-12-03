<?php

namespace App\Middlewares;

use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;
use Throwable;

class TokenMiddleware
{
    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        $token = $this->tokenFromRequest($request);

        if ($token === '') {
            return $this->unauthorized('Token de sesión requerido');
        }

        try {
            $usuario = Capsule::table('usuarios')
                ->where('token', $token)
                ->where('sesion_activa', true)
                ->where('estado', 'activo')
                ->first();
        } catch (Throwable $e) {
            return $this->unauthorized('No fue posible validar la sesión');
        }

        if (!$usuario) {
            return $this->unauthorized('Token inválido o sesión inactiva');
        }

        $request = $request->withAttribute('auth_user', (array) $usuario);

        return $handler->handle($request);
    }

    private function tokenFromRequest(Request $request): string
    {
        $authHeader = trim($request->getHeaderLine('Authorization'));

        if ($authHeader === '') {
            return '';
        }

        return trim(preg_replace('/^Bearer\s+/i', '', $authHeader));
    }

    private function unauthorized(string $message): Response
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(['error' => $message]));
        return $response
            ->withStatus(401)
            ->withHeader('Content-Type', 'application/json');
    }
}
