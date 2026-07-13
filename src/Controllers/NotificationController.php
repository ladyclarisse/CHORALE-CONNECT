<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notification;

class NotificationController extends Controller {
    public function __construct()
    {
        require_login();
    }

    public function index()
    {
        $user = current_user();
        $notifications = Notification::getAll($user['id']);
        $unread = Notification::getUnreadCount($user['id']);

        $this->view('notifications/index', [
            'notifications' => $notifications,
            'unread' => $unread
        ]);
    }

    public function markRead()
    {
        csrf_check();
        $user = current_user();
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            Notification::markAsRead($id, $user['id']);
        } else {
            Notification::markAllAsRead($user['id']);
        }

        $this->redirect('notifications');
    }

    /** API: retourne le nombre de non-lues (AJAX) */
    public function unreadCount()
    {
        $user = current_user();
        $count = Notification::getUnreadCount($user['id']);
        $this->json(['count' => $count]);
    }
}