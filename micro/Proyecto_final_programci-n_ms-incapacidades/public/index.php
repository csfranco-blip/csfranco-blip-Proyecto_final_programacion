<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/global/database_config.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

require_once __DIR__ . '/../app/Middlewares/cors.php';

$app->get('/', function (Request $request, Response $response, $args): Response {
    $response->getBody()->write('Hello world!');
    return $response;
});

require_once __DIR__ . '/../app/Presentation/Routers/endpoints.php';

$app->run();
