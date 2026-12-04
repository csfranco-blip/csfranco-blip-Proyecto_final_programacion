<?php

namespace App\Presentation\Repositories;

use App\Controllers\IncapacidadController;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IncapacidadRepository
{
    private IncapacidadController $controller;

    public function __construct()
    {
        $this->controller = new IncapacidadController();
    }

    public function all(Request $request, Response $response, $args): Response
    {
        try {
            $params = $request->getQueryParams();
            $rows = $this->controller->get_incapacidades([
                'estado' => $params['estado'] ?? null,
                'tipo' => $params['tipo'] ?? null,
                'empleado_id' => $params['empleado_id'] ?? null,
                'fecha' => $params['fecha'] ?? null,
                'fecha_inicio' => $params['fecha_inicio'] ?? null,
                'fecha_fin' => $params['fecha_fin'] ?? null,
                'buscar' => $params['buscar'] ?? null,
            ]);
            $response->getBody()->write($rows->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function porEmpleado(Request $request, Response $response, array $args): Response
    {
        try {
            $rows = $this->controller->get_incapacidades_por_empleado((int) $args['empleado_id']);
            $response->getBody()->write($rows->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function find(Request $request, Response $response, $args): Response
    {
        try {
            $row = $this->controller->find_incapacidad((int) $args['id']);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $this->notFound($response, 'Incapacidad no encontrada');
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function create(Request $request, Response $response, $args): Response
    {
        try {
            $data = $this->getBodyData($request);
            $row = $this->controller->create($data, $this->tokenFromRequest($request));
            $response->getBody()->write($row->toJson());
            return $response->withStatus(201)->withHeader("Content-Type", "application/json");
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function update(Request $request, Response $response, $args): Response
    {
        try {
            $data = $this->getBodyData($request);
            $row = $this->controller->update((int) $args['id'], $data, $this->tokenFromRequest($request));
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $this->notFound($response, 'Incapacidad no encontrada');
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function finalizar(Request $request, Response $response, array $args): Response
    {
        try {
            $row = $this->controller->finalizar((int) $args['id']);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $this->notFound($response, 'Incapacidad no encontrada');
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $row = $this->controller->delete((int) $args['id']);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $this->notFound($response, 'Incapacidad no encontrada');
        } catch (Exception $e) {
            return $this->error($response, $e);
        }
    }

    private function tokenFromRequest(Request $request): string
    {
        $authHeader = trim($request->getHeaderLine('Authorization'));

        if ($authHeader === '') {
            return '';
        }

        return trim(preg_replace('/^Bearer\s+/i', '', $authHeader));
    }

    private function getBodyData(Request $request): array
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

    private function notFound(Response $response, string $message): Response
    {
        $response->getBody()->write(json_encode(['error' => $message]));
        return $response->withStatus(404)->withHeader("Content-Type", "application/json");
    }

    private function error(Response $response, Exception $e): Response
    {
        $code = ($e->getCode() >= 400 && $e->getCode() < 600) ? (int) $e->getCode() : 400;
        $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
        return $response->withStatus($code)->withHeader("Content-Type", "application/json");
    }
}
