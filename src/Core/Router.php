<?php
namespace App\Core;

class Router {
    protected array $routes = [];
    protected string $basePath = '';

    public function get(string $path, string $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, string $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function getRequestUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH);

        // Détection du dossier racine du projet via SCRIPT_NAME
        // ex: /chorale-connect/index.php → basePath = /chorale-connect
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $this->basePath = rtrim(dirname($scriptName), '/');

        // Retire le préfixe s'il est présent dans l'URI
        if ($this->basePath !== '' && $this->basePath !== '/' && strpos($uri, $this->basePath) === 0) {
            $uri = substr($uri, strlen($this->basePath));
        }

        // Retire l'extension .php pour matcher les routes définies sans extension
        if (substr($uri, -4) === '.php') {
            $uri = substr($uri, 0, -4);
        }

        return '/' . trim($uri, '/');
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $this->getRequestUri();

        // Fallback de secours par paramètre GET ?route=
        if (isset($_GET['route'])) {
            $uri = '/' . trim($_GET['route'], '/');
            if (substr($uri, -4) === '.php') {
                $uri = substr($uri, 0, -4);
            }
        }

        $handler = $this->routes[$method][$uri] ?? null;

        // Si la route exacte n'existe pas, on tente de faire correspondre avec un slash à la fin ou au début
        if (!$handler && $uri !== '/') {
            $altUri = '/' . rtrim($uri, '/');
            $handler = $this->routes[$method][$altUri] ?? null;
        }

        if ($handler) {
            [$controllerClass, $methodName] = explode('@', $handler);
            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();
                if (method_exists($controller, $methodName)) {
                    $controller->$methodName();
                    return;
                }
            }
        }

        // Si aucun contrôleur ou route trouvé, erreur 404
        http_response_code(404);
        $view = __DIR__ . '/../Views/system/404.php';
        if (is_file($view)) {
            require $view;
            return;
        }

        die('<div style="font-family:sans-serif;padding:3rem;text-align:center;">
              <h1 style="color:#2563EB;">Page non trouvée (404)</h1>
              <p>La page demandée n\'existe pas ou a été déplacée.</p>
              <a href="' . base_url('index.php') . '">&larr; Retour au tableau de bord</a>
             </div>');
    }
}
