<?php
namespace App\Models;

use App\Core\Model;

class Notification extends Model {
    public static function create(array $data): int
    {
        try {
            $stmt = self::db()->prepare(
                "INSERT INTO notifications (chorale_id, membre_id, type, titre, message, lien, lue)
                 VALUES (?, ?, ?, ?, ?, ?, 0)"
            );
            $stmt->execute([
                $data['chorale_id'],
                $data['membre_id'] ?? null,
                $data['type'] ?? 'systeme',
                $data['titre'],
                $data['message'] ?? null,
                $data['lien'] ?? null
            ]);
            return (int)self::db()->lastInsertId();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Crée une notification pour tous les membres actifs d'une chorale */
    public static function broadcast(int $choraleId, string $type, string $titre, ?string $message = null, ?string $lien = null): int
    {
        try {
            $stmt = self::db()->prepare("SELECT id FROM membres WHERE chorale_id = ? AND statut = 'actif'");
            $stmt->execute([$choraleId]);
            $count = 0;
            while ($m = $stmt->fetch()) {
                self::create([
                    'chorale_id' => $choraleId,
                    'membre_id' => $m['id'],
                    'type' => $type,
                    'titre' => $titre,
                    'message' => $message,
                    'lien' => $lien,
                ]);
                $count++;
            }
            return $count;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function getUnreadCount(int $membreId): int
    {
        try {
            $stmt = self::db()->prepare("SELECT COUNT(*) c FROM notifications WHERE membre_id = ? AND lue = 0");
            $stmt->execute([$membreId]);
            return (int)$stmt->fetch()['c'];
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function getLatest(int $membreId, int $limit = 10): array
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT * FROM notifications WHERE membre_id = ? ORDER BY date_creation DESC LIMIT ?"
            );
            $stmt->bindValue(1, $membreId, \PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function getAll(int $membreId): array
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT * FROM notifications WHERE membre_id = ? ORDER BY date_creation DESC"
            );
            $stmt->execute([$membreId]);
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function markAsRead(int $id, int $membreId): bool
    {
        try {
            $stmt = self::db()->prepare("UPDATE notifications SET lue = 1 WHERE id = ? AND membre_id = ?");
            return $stmt->execute([$id, $membreId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function markAllAsRead(int $membreId): bool
    {
        try {
            $stmt = self::db()->prepare("UPDATE notifications SET lue = 1 WHERE membre_id = ? AND lue = 0");
            return $stmt->execute([$membreId]);
        } catch (\Throwable $e) {
            return false;
        }
    }
}