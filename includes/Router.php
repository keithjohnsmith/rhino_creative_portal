<?php
/**
 * Simple Router Class for Clean URL Routing
 */

class Router {
    private $routes = [];
    
    public function add($method, $path, $handler) {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler
        ];
    }
    
    public function dispatch() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove base path if running in subdirectory
        $basePath = '/rhino_creative_portal';
        if (strpos($requestUri, $basePath) === 0) {
            $requestUri = substr($requestUri, strlen($basePath));
        }
        
        // Default to root if empty
        if (empty($requestUri) || $requestUri === '/') {
            $requestUri = '/';
        }
        
        // Check for /client/{id} pattern and convert to /client?id={id}
        if (preg_match('#^/client/(\d+)$#', $requestUri, $matches)) {
            $_GET['id'] = $matches[1];
            $requestUri = '/client';
        }
        
        // Check for /client/{id}/edit pattern and convert to /client/edit?id={id}
        if (preg_match('#^/client/(\d+)/edit$#', $requestUri, $matches)) {
            $_GET['id'] = $matches[1];
            $requestUri = '/client/edit';
        }
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $requestMethod && $route['path'] === $requestUri) {
                $handler = $route['handler'];
                
                if (file_exists(__DIR__ . '/../' . $handler)) {
                    require __DIR__ . '/../' . $handler;
                    return;
                }
            }
        }
        
        // 404 Not Found
        http_response_code(404);
        require __DIR__ . '/../views/404.php';
    }
}
