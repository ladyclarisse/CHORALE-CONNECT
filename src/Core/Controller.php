<?php
namespace App\Core;

class Controller {
    protected function view(string $view, array $data = []): void
    {
        // Rend les variables associatives locales à la fonction pour la vue
        extract($data);

        // Expose l'utilisateur connecté s'il existe
        if (function_exists('current_user')) {
            $user = current_user();
        }

        $viewFile = __DIR__ . "/../Views/{$view}.php";
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            http_response_code(500);
            die("Vue '{$view}' introuvable (chemin : {$viewFile}).");
        }
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . base_url($path));
        exit;
    }
}
