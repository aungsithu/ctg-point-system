<?php
namespace App\Core;

class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $uri, $action): self
    {
        return $this->add('GET', $uri, $action);
    }

    public function post(string $uri, $action): self
    {
        return $this->add('POST', $uri, $action);
    }

    public function any(string $uri, $action): self
    {
        $this->add('GET', $uri, $action);
        $this->add('POST', $uri, $action);
        return $this;
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $uri, $action): self
    {
        $prefix     = '';
        $middleware = [];
        foreach ($this->groupStack as $g) {
            if (isset($g['prefix']))     $prefix .= '/' . trim($g['prefix'], '/');
            if (isset($g['middleware'])) $middleware = array_merge($middleware, (array)$g['middleware']);
        }
        $uri = '/' . trim($prefix . '/' . trim($uri, '/'), '/');

        $this->routes[] = [
            'method'     => $method,
            'uri'        => $uri,
            'action'     => $action,
            'middleware' => $middleware,
        ];
        return $this;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

        // Strip script base path
        $base = dirname($_SERVER['SCRIPT_NAME']);
        if ($base !== '/' && $base !== '\\' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');
        if ($uri === '') $uri = '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $route['uri']) . '$#';
            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);

                // CSRF check on POST
                if ($method === 'POST') {
                    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
                    if (!Session::verifyCsrf($token)) {
                        http_response_code(419);
                        echo '<h1>419 Session Expired</h1><p>CSRF token mismatch.</p>';
                        return;
                    }
                }

                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    $cls = '\\App\\Middleware\\' . $mw;
                    if (class_exists($cls)) {
                        $instance = new $cls();
                        if (!$instance->handle()) return;
                    }
                }

                $this->callAction($route['action'], $params);
                return;
            }
        }

        http_response_code(404);
        echo View::render('errors/404');
    }

    private function callAction($action, array $params): void
    {
        if (is_callable($action)) {
            echo call_user_func_array($action, $params);
            return;
        }
        if (is_string($action) && strpos($action, '@') !== false) {
            [$controller, $method] = explode('@', $action);
            $cls = '\\App\\Controllers\\' . $controller;
            $instance = new $cls();
            $result = call_user_func_array([$instance, $method], $params);
            if (is_string($result)) echo $result;
            return;
        }
        throw new \RuntimeException('Invalid route action');
    }
}
