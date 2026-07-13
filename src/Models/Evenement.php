<?php
namespace App\Models;

use App\Core\Model;
use App\Models\Notification;

class Evenement extends Model {
    public static function getUpcoming(int $choraleId, int $limit = 3): array
    {
        $stmt = self::db()->prepare(
            "SELECT * FROM evenements 
             WHERE chorale_id = ? AND date_evenement >= CURDATE() 
             ORDER BY date_evenement ASC, heure_debut ASC LIMIT ?"
        );
        // Utilise PDO::PARAM_INT car LIMIT requiert un entier en mode strict
        $stmt->bindValue(1, $choraleId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getAllByChorale(int $choraleId): array
    {
        $stmt = self::db()->prepare("SELECT * FROM evenements WHERE chorale_id = ? ORDER BY date_evenement DESC, heure_debut DESC");
        $stmt->execute([$choraleId]);
        return $stmt->fetchAll();
    }

    public static function getById(int $id, int $choraleId): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM evenements WHERE id = ? AND chorale_id = ? LIMIT 1");
        $stmt->execute([$id, $choraleId]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO evenements (chorale_id, titre, type, date_evenement, heure_debut, heure_fin, lieu, description, cree_par, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['chorale_id'],
            trim($data['titre']),
            $data['type'] ?? 'Répétition',
            $data['date_evenement'],
            $data['heure_debut'] ?: null,
            $data['heure_fin'] ?: null,
            trim($data['lieu'] ?? '') ?: null,
            trim($data['description'] ?? '') ?: null,
            $data['cree_par']
        ]);
        $id = (int)self::db()->lastInsertId();

        // Notifie tous les membres actifs
        Notification::broadcast(
            $data['chorale_id'],
            'evenement',
            'Nouvel événement : ' . trim($data['titre']),
            ($data['type'] ?? 'Répétition') . ' — le ' . $data['date_evenement'] . ($data['lieu'] ? ' à ' . trim($data['lieu']) : ''),
            'membre/calendrier'
        );

        return $id;
    }

    public static function delete(int $id, int $choraleId): bool
    {
        $stmt = self::db()->prepare("DELETE FROM evenements WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$id, $choraleId]);
    }
}
