<?php

namespace App\Middlewares;

use App\Support\HttpClient;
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
            // La sesión se valida contra el microservicio de autenticación.
            $authUrl = HttpClient::serviceUrl('AUTH_URL', 'http://127.0.0.1:8000');
            $result = HttpClient::get($authUrl . '/api/auth/validate', $token);
        } catch (Throwable $e) {
            return $this->unauthorized('No fue posible validar la sesión');
        }

        $usuario = $result['data'] ?? null;

        if (!$result['ok'] || !is_array($usuario) || empty($usuario['valido'])) {
            return $this->unauthorized($result['error'] ?? 'Token inválido o sesión inactiva');
        }

        $request = $request
            ->withAttribute('auth_user', $usuario)
            ->withAttribute('auth_token', $token);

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
