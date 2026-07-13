<?php
namespace App\Models;

use App\Core\Model;

class JournalActivite extends Model {
    public static function log(int $choraleId, ?int $membreId, string $action): void
    {
        try {
            $stmt = self::db()->prepare(
                'INSERT INTO journal_activite (chorale_id, membre_id, action, date_action) 
                 VALUES (?, ?, ?, NOW())'
            );
            $stmt->execute([$choraleId, $membreId, $action]);
        } catch (\Throwable $e) {
            // Silencieux : le journal d'activité ne doit pas bloquer l'application
        }
    }
}
