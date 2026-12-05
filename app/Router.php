<?php
declare(strict_types=1);

/** Tiny router: exact paths and {param} segments, per HTTP method. */
final class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void  { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, callable $handler): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[a-z0-9-]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[$method][$pattern] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        foreach ($this->routes[$method] ?? [] as $pattern => $handler) {
            if (preg_match($pattern, $path, $m)) {
                $handler(array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                return;
            }
        }
        $allowed = array_keys(array_filter($this->routes, fn ($r) => (bool) array_filter(array_keys($r), fn ($p) => preg_match($p, $path))));
        if ($allowed) {
            http_response_code(405);
            header('Allow: ' . implode(', ', $allowed));
            echo 'Method not allowed';
            return;
        }
        http_response_code(404);
        render('pages/404', ['title' => t('Page not found'), 'noindex' => true]);
    }
}
