<?php

namespace App\Presentation\Repositories;

use App\Controllers\IncapacidadController;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IncapacidadRepository
{
    public function all(Request $request, Response $response, $args): Response
    {
        $controller = new IncapacidadController();
        $rows = $controller->get_incapacidades();
        $response->getBody()->write($rows->toJson());
        return $response->withHeader("Content-Type", "application/json");
    }

    public function find(Request $request, Response $response, $args): Response
    {
        try {
            $id = $args['id'];
            $controller = new IncapacidadController();
            $row = $controller->find_incapacidad($id);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $response->withStatus(404);
        }
    }

    public function create(Request $request, Response $response, $args): Response
    {
        try {
            $data = $this->getBodyData($request);
            $controller = new IncapacidadController();
            $row = $controller->create($data);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $response->withStatus(406);
        }
    }

    public function update(Request $request, Response $response, $args): Response
    {
        try {
            $id = $args['id'];
            $data = $this->getBodyData($request);
            $controller = new IncapacidadController();
            $row = $controller->update($id, $data);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $response->withStatus(404);
        }
    }

    public function delete(Request $request, Response $response, $args): Response
    {
        try {
            $id = $args['id'];
            $controller = new IncapacidadController();
            $row = $controller->delete($id);
            $response->getBody()->write($row->toJson());
            return $response->withHeader("Content-Type", "application/json");
        } catch (ModelNotFoundException $ex) {
            return $response->withStatus(404);
        }
    }

    private function getBodyData(Request $request): array
    {
        $data = $request->getParsedBody();

        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        return is_array($data) ? $data : [];
    }
}
