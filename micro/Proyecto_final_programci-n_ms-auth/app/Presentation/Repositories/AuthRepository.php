<?php

namespace App\Presentation\Repositories;

use App\Controllers\AuthController;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthRepository
{
    private function getHttpStatus(Exception $ex, int $default = 400): int
    {
        $code = $ex->getCode();
        return (is_int($code) && $code >= 100 && $code <= 599) ? $code : $default;
    }

    private function bodyData(Request $request): array
    {
        $data = $request->getParsedBody();

        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        if (!is_array($data)) {
            $data = json_decode((string) $request->getBody(), true);
        }

        return is_array($data) ? $data : [];
    }

    private function tokenFromRequest(Request $request): string
    {
        $authHeader = trim($request->getHeaderLine("Authorization"));

        if ($authHeader !== '') {
            return trim(preg_replace('/^Bearer\s+/i', '', $authHeader));
        }

        $data = $this->bodyData($request);
        return trim((string) ($data['token'] ?? ''));
    }

    public function login(Request $request, Response $response, $args): Response
    {
        try {
            $data = $this->bodyData($request);

            $identificador = $data['usuario'] ?? $data['correo'] ?? $data['identificador'] ?? '';
            $password = $data['contrasena'] ?? $data['password'] ?? '';

            $controller = new AuthController();
            $row = $controller->login((string) $identificador, (string) $password);

            $response->getBody()->write(json_encode($row));
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $ex) {
            $response->getBody()->write(json_encode(["error" => $ex->getMessage()]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus($this->getHttpStatus($ex, 400));
        }
    }

    public function logout(Request $request, Response $response, $args): Response
    {
        try {
            $controller = new AuthController();
            $controller->logout($this->tokenFromRequest($request));

            $response->getBody()->write(json_encode(["mensaje" => "Sesión cerrada correctamente"]));
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $ex) {
            $response->getBody()->write(json_encode(["error" => $ex->getMessage()]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus($this->getHttpStatus($ex, 400));
        }
    }

    public function validate(Request $request, Response $response, $args): Response
    {
        try {
            $controller = new AuthController();
            $row = $controller->validarToken($this->tokenFromRequest($request));

            $response->getBody()->write(json_encode($row));
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $ex) {
            $response->getBody()->write(json_encode(["valido" => false, "error" => $ex->getMessage()]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus(401);
        }
    }

    public function buscarUsuario(Request $request, Response $response, $args): Response
    {
        try {
            $params = $request->getQueryParams();
            $identificador = (string) ($params['identificador'] ?? $params['usuario'] ?? '');

            $controller = new AuthController();
            $row = $controller->buscarUsuarioActivo($identificador);

            $response->getBody()->write(json_encode($row));
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $ex) {
            $response->getBody()->write(json_encode(["error" => $ex->getMessage()]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus($this->getHttpStatus($ex, 400));
        }
    }

    public function register(Request $request, Response $response, $args): Response
    {
        try {
            $controller = new AuthController();
            $row = $controller->register($this->bodyData($request));

            $response->getBody()->write($row->toJson());
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus(201);
        } catch (ModelNotFoundException $ex) {
            $response->getBody()->write(json_encode(["error" => "Usuario no encontrado"]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus(404);
        } catch (Exception $ex) {
            $response->getBody()->write(json_encode(["error" => $ex->getMessage()]));
            return $response
                ->withHeader("Content-Type", "application/json")
                ->withStatus($this->getHttpStatus($ex, 406));
        }
    }
}
