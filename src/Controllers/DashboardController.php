<?php
namespace App\Controllers;

use App\Core\Controller;

class DashboardController extends Controller {
    public function index()
    {
        require_login();
        $user = current_user();
        $routes = [
            'bureau'   => 'bureau/dashboard',
            'musicien' => 'musicien/dashboard',
            'membre'   => 'membre/dashboard',
        ];
        $this->redirect($routes[$user['role']] ?? 'membre/dashboard');
    }
}
