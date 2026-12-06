<?php
/**
 * Front controller: every request that is not a real file ends up here.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

ErrorHandler::register();
SecurityHeaders::send();

Session::start();
Auth::attemptRememberLogin();
Auth::refresh();

$router = new Router();
require app_path('config/routes.php');
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET');
