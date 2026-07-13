<?php
namespace App\Models;

use App\Core\Model;

class Presence extends Model {
    public static function getUserPresence(int $evenementId, int $membreId): ?string
    {
        $stmt = self::db()->prepare("SELECT statut FROM presences WHERE evenement_id = ? AND membre_id = ? LIMIT 1");
        $stmt->execute([$evenementId, $membreId]);
        $row = $stmt->fetch();
        return $row['statut'] ?? null;
    }

    public static function updatePresence(int $choraleId, int $evenementId, int $membreId, string $statut, ?string $motif = null): bool
    {
        $stmt = self::db()->prepare(
            'INSERT INTO presences (chorale_id, evenement_id, membre_id, statut, motif, date_reponse)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE statut = VALUES(statut), motif = VALUES(motif), date_reponse = NOW()'
        );
        return $stmt->execute([$choraleId, $evenementId, $membreId, $statut, $motif ?: null]);
    }

    public static function getEventPresenceCounts(int $evenementId): array
    {
        $stmt = self::db()->prepare("SELECT statut, COUNT(*) c FROM presences WHERE evenement_id = ? GROUP BY statut");
        $stmt->execute([$evenementId]);
        $counts = ['present' => 0, 'absent' => 0, 'indecis' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['statut']] = (int)$row['c'];
        }
        return $counts;
    }
}
