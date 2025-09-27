<?php
// core/Router.php

require_once __DIR__ . '/Logger.php';

class Router
{
    private array $routes = [];
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Register a new route
     */
    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $this->compilePattern($pattern),
            'original' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }

    /**
     * Dispatch the request
     */
    public function dispatch(string $method, string $uri): void
    {
        $uri = rtrim($uri, '/') ?: '/';

        // Build full URL for logging
        $fullUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
        $fullUrl .= "://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}";

        foreach ($this->routes as $route) {
            if ($route['method'] === strtoupper($method) && preg_match($route['pattern'], $uri, $matches)) {
                $this->logger->info("Route matched: {$route['original']} (URL: {$fullUrl})");

                // Execute middleware
                foreach ($route['middleware'] as $middleware) {
                    if (is_callable($middleware)) {
                        call_user_func($middleware);
                    } else {
                        $this->logger->warn("Invalid middleware: not callable.");
                    }
                }

                // Call handler with matched params
                array_shift($matches); // Remove full regex match
                call_user_func_array($route['handler'], $matches);
                return;
            }
        }

        // 🚨 No route matched
        $this->logger->error("Route not found for URL: {$fullUrl} [{$method}]");
        http_response_code(404);
        echo json_encode([
            'error' => 'Route not found',
            'url' => $fullUrl,
            'method' => $method
        ]);
    }



    /**
     * Convert URL pattern to regex
     * e.g. /user/{id} → #^/user/(\d+)$#
     */
    private function compilePattern(string $pattern): string
    {
        $pattern = preg_replace('#\{(\w+)\}#', '(\d+)', $pattern);
        return '#^' . ($pattern === '/' ? '/' : rtrim($pattern, '/')) . '$#';
    }
}
