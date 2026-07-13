<?php
namespace App\Models;

use App\Core\Model;

class Partition extends Model {
    public static function getAllByChorale(int $choraleId, ?int $dossierId = null): array
    {
        $sql = "SELECT p.*, d.nom AS dossier_nom FROM partitions p 
                LEFT JOIN dossiers d ON d.id = p.dossier_id 
                WHERE p.chorale_id = ?";
        $params = [$choraleId];

        if ($dossierId) {
            $sql .= " AND p.dossier_id = ?";
            $params[] = $dossierId;
        }

        $sql .= " ORDER BY p.date_ajout DESC";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getById(int $id, int $choraleId): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM partitions WHERE id = ? AND chorale_id = ? LIMIT 1");
        $stmt->execute([$id, $choraleId]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO partitions (chorale_id, dossier_id, titre, compositeur, fichier_path, lien_externe, notes, ajoute_par, date_ajout)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['chorale_id'],
            $data['dossier_id'] ?: null,
            trim($data['titre']),
            trim($data['compositeur'] ?? '') ?: null,
            $data['fichier_path'] ?? null,
            trim($data['lien_externe'] ?? '') ?: null,
            trim($data['notes'] ?? '') ?: null,
            $data['ajoute_par']
        ]);
        return (int)self::db()->lastInsertId();
    }

    public static function delete(int $id, int $choraleId): bool
    {
        $stmt = self::db()->prepare("DELETE FROM partitions WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$id, $choraleId]);
    }

    // Gestion des dossiers associés à la bibliothèque
    public static function getDossiers(int $choraleId): array
    {
        $stmt = self::db()->prepare("SELECT * FROM dossiers WHERE chorale_id = ? ORDER BY nom");
        $stmt->execute([$choraleId]);
        return $stmt->fetchAll();
    }

    public static function createDossier(int $choraleId, string $nom, string $type): int
    {
        $stmt = self::db()->prepare("INSERT INTO dossiers (chorale_id, nom, type, date_creation) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$choraleId, trim($nom), $type]);
        return (int)self::db()->lastInsertId();
    }

    public static function deleteDossier(int $id, int $choraleId): bool
    {
        $stmt = self::db()->prepare("DELETE FROM dossiers WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$id, $choraleId]);
    }
}
