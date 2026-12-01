<?php

namespace App\Presentation\Repositories;

use App\Controllers\EmpleadoController;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class EmpleadoRepository
{
    private EmpleadoController $controller;

    public function __construct()
    {
        $this->controller = new EmpleadoController();
    }

    public function all(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $estado = $params['estado'] ?? null;
        $area   = $params['area'] ?? null;

        $empleados = $this->controller->index($estado, $area);
        $response->getBody()->write($empleados->toJson());

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            $empleado = $this->controller->show((int) $args['id']);
            $response->getBody()->write($empleado->toJson());
            return $response->withHeader('Content-Type', 'application/json');
        } catch (ModelNotFoundException $e) {
            $response->getBody()->write(json_encode(['error' => 'Empleado no encontrado']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
    }

    public function buscarPorDocumento(Request $request, Response $response, array $args): Response
    {
        try {
            $empleado = $this->controller->buscarPorDocumento($args['documento']);
            $response->getBody()->write($empleado->toJson());
            return $response->withHeader('Content-Type', 'application/json');
        } catch (ModelNotFoundException $e) {
            $response->getBody()->write(json_encode(['error' => 'Empleado no encontrado']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
    }

    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody() ?? [];
            $empleado = $this->controller->store($data);
            $response->getBody()->write($empleado->toJson());
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (Exception $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 400;
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus($code)->withHeader('Content-Type', 'application/json');
        }
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody() ?? [];
            $empleado = $this->controller->update((int) $args['id'], $data);
            $response->getBody()->write($empleado->toJson());
            return $response->withHeader('Content-Type', 'application/json');
        } catch (ModelNotFoundException $e) {
            $response->getBody()->write(json_encode(['error' => 'Empleado no encontrado']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        } catch (Exception $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? $e->getCode() : 400;
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus($code)->withHeader('Content-Type', 'application/json');
        }
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody() ?? [];
            $estado = $data['estado'] ?? null;
            $empleado = $this->controller->cambiarEstado((int) $args['id'], $estado);
            $response->getBody()->write($empleado->toJson());
            return $response->withHeader('Content-Type', 'application/json');
        } catch (ModelNotFoundException $e) {
            $response->getBody()->write(json_encode(['error' => 'Empleado no encontrado']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        } catch (Exception $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }
    }
}
