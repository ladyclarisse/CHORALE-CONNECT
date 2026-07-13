<?php
namespace App\Models;

use App\Core\Model;

class Chorale extends Model {
    public static function getAll(): array
    {
        $stmt = self::db()->query("SELECT * FROM chorales WHERE actif = 1 ORDER BY nom_chorale");
        return $stmt->fetchAll();
    }

    public static function getById(int $id): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM chorales WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $nom, ?string $paroisse = null, ?string $adresse = null): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO chorales (nom_chorale, paroisse_ou_structure, adresse, date_creation, actif)
             VALUES (?, ?, ?, NOW(), 1)"
        );
        $stmt->execute([$nom, $paroisse, $adresse]);
        return (int)self::db()->lastInsertId();
    }
}
