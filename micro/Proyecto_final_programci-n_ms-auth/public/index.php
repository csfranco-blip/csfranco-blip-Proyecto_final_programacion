<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/global/database_config.php';

$Auth_routers = require __DIR__ . '/../app/Presentation/Routers/endpoints.php';

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

$cors = require __DIR__ . '/../app/Middlewares/cors.php';

$Auth_routers($app);

$app->get('/', function (Request $request, Response $response, $args): Response {
    $response->getBody()->write('Hello world!');
    return $response;
});

$app->run();
