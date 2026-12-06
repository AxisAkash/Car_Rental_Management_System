<?php
/**
 * Maps "METHOD /path/{param}" to a controller action.
 */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', '/' . trim($path, '/'));
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method): void
    {
        $path = Request::path();
        $method = strtoupper($method) === 'HEAD' ? 'GET' : strtoupper($method);
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            [$controllerClass, $action] = $route['handler'];
            (new $controllerClass())->$action(...array_values($params));
            return;
        }

        if ($pathMatched) {
            throw new HttpException(405, 'That action is not allowed here.');
        }
        throw new HttpException(404);
    }
}
