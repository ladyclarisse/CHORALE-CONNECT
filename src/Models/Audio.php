<?php
namespace App\Models;

use App\Core\Model;

class Audio extends Model {
    public static function getByPartition(int $partitionId): array
    {
        $stmt = self::db()->prepare("SELECT * FROM audios WHERE partition_id = ? ORDER BY pupitre");
        $stmt->execute([$partitionId]);
        return $stmt->fetchAll();
    }

    public static function getByPartitionIds(array $partitionIds): array
    {
        if (empty($partitionIds)) {
            return [];
        }
        $in = implode(',', array_fill(0, count($partitionIds), '?'));
        $stmt = self::db()->prepare("SELECT * FROM audios WHERE partition_id IN ($in) ORDER BY pupitre");
        $stmt->execute($partitionIds);
        
        $audios = [];
        foreach ($stmt->fetchAll() as $row) {
            $audios[$row['partition_id']][] = $row;
        }
        return $audios;
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO audios (chorale_id, partition_id, pupitre, fichier_path, duree_secondes, date_ajout)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['chorale_id'],
            $data['partition_id'],
            $data['pupitre'] ?? 'Ensemble',
            $data['fichier_path'],
            $data['duree_secondes'] ?? null
        ]);
        return (int)self::db()->lastInsertId();
    }

    public static function delete(int $id, int $choraleId): bool
    {
        $stmt = self::db()->prepare("DELETE FROM audios WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$id, $choraleId]);
    }
}
