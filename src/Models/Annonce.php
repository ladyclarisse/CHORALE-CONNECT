<?php
namespace App\Models;

use App\Core\Model;
use App\Models\Notification;

class Annonce extends Model {
    private static function safeQuery(callable $callback, mixed $fallback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    public static function getLatest(int $choraleId, int $limit = 3): array
    {
        $stmt = self::db()->prepare(
            "SELECT a.*, m.prenom, m.nom FROM annonces a 
             LEFT JOIN membres m ON m.id = a.auteur_id 
             WHERE a.chorale_id = ? 
             ORDER BY a.epingle DESC, a.date_publication DESC LIMIT ?"
        );
        $stmt->bindValue(1, $choraleId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getAllByChorale(int $choraleId): array
    {
        $stmt = self::db()->prepare(
            "SELECT a.*, m.prenom, m.nom FROM annonces a 
             LEFT JOIN membres m ON m.id = a.auteur_id 
             WHERE a.chorale_id = ? 
             ORDER BY a.epingle DESC, a.date_publication DESC"
        );
        $stmt->execute([$choraleId]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO annonces (chorale_id, titre, contenu, epingle, auteur_id, date_publication)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['chorale_id'],
            trim($data['titre']),
            trim($data['contenu']),
            (int)($data['epingle'] ?? 0),
            $data['auteur_id']
        ]);
        $id = (int)self::db()->lastInsertId();

        // Crée une notification pour tous les membres actifs
        try {
            Notification::broadcast(
                $data['chorale_id'],
                'annonce',
                'Nouvelle annonce : ' . trim($data['titre']),
                mb_substr(trim(strip_tags($data['contenu'])), 0, 200),
                'membre/annonces'
            );
        } catch (\Throwable $e) {
            // Ne bloque jamais la création d'annonce si le module de notifications n'est pas prêt
        }

        return $id;
    }

    public static function delete(int $id, int $choraleId): bool
    {
        $stmt = self::db()->prepare("DELETE FROM annonces WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$id, $choraleId]);
    }

    public static function getUnreadCount(int $choraleId, int $membreId): int
    {
        try {
            $stmt = self::db()->prepare(
                "SELECT COUNT(*) c FROM annonces a 
                 LEFT JOIN annonces_lues al ON al.annonce_id = a.id AND al.membre_id = ?
                 WHERE a.chorale_id = ? AND al.id IS NULL"
            );
            $stmt->execute([$membreId, $choraleId]);
            return (int)$stmt->fetch()['c'];
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function marquerLue(int $annonceId, int $membreId): void
    {
        try {
            $stmt = self::db()->prepare(
                "INSERT IGNORE INTO annonces_lues (annonce_id, membre_id) VALUES (?, ?)"
            );
            $stmt->execute([$annonceId, $membreId]);
        } catch (\Throwable $e) {
        }
    }

    public static function marquerToutesLues(int $choraleId, int $membreId): void
    {
        try {
            $stmt = self::db()->prepare(
                "INSERT IGNORE INTO annonces_lues (annonce_id, membre_id)
                 SELECT id, ? FROM annonces WHERE chorale_id = ?"
            );
            $stmt->execute([$membreId, $choraleId]);
        } catch (\Throwable $e) {
        }
    }

    public static function getEngagementSummary(int $annonceId): array
    {
        return self::safeQuery(static function () use ($annonceId) {
            $stmt = self::db()->prepare(
                "SELECT
                    SUM(CASE WHEN reaction = 'like' THEN 1 ELSE 0 END) AS likes,
                    SUM(CASE WHEN reaction = 'love' THEN 1 ELSE 0 END) AS loves,
                    SUM(CASE WHEN reaction = 'support' THEN 1 ELSE 0 END) AS supports,
                    SUM(CASE WHEN reaction = 'celebrate' THEN 1 ELSE 0 END) AS celebrates,
                    COUNT(*) AS total_reactions
                 FROM annonces_reactions
                 WHERE annonce_id = ?"
            );
            $stmt->execute([$annonceId]);
            $summary = $stmt->fetch() ?: [];

            $stmt = self::db()->prepare("SELECT COUNT(*) c FROM annonces_commentaires WHERE annonce_id = ?");
            $stmt->execute([$annonceId]);
            $comments = (int)$stmt->fetch()['c'];

            return [
                'likes' => (int)($summary['likes'] ?? 0),
                'loves' => (int)($summary['loves'] ?? 0),
                'supports' => (int)($summary['supports'] ?? 0),
                'celebrates' => (int)($summary['celebrates'] ?? 0),
                'total_reactions' => (int)($summary['total_reactions'] ?? 0),
                'comments' => $comments,
            ];
        }, [
            'likes' => 0,
            'loves' => 0,
            'supports' => 0,
            'celebrates' => 0,
            'total_reactions' => 0,
            'comments' => 0,
        ]);
    }

    public static function getRecentComments(int $annonceId, int $limit = 3): array
    {
        return self::safeQuery(static function () use ($annonceId, $limit) {
            $stmt = self::db()->prepare(
                "SELECT c.*, m.prenom, m.nom
                 FROM annonces_commentaires c
                 INNER JOIN membres m ON m.id = c.membre_id
                 WHERE c.annonce_id = ?
                 ORDER BY c.date_commentaire DESC
                 LIMIT ?"
            );
            $stmt->bindValue(1, $annonceId, \PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return array_reverse($stmt->fetchAll());
        }, []);
    }

    public static function getUserReaction(int $annonceId, int $membreId): ?string
    {
        return self::safeQuery(static function () use ($annonceId, $membreId) {
            $stmt = self::db()->prepare("SELECT reaction FROM annonces_reactions WHERE annonce_id = ? AND membre_id = ? LIMIT 1");
            $stmt->execute([$annonceId, $membreId]);
            $row = $stmt->fetch();
            return $row['reaction'] ?? null;
        }, null);
    }

    public static function react(int $annonceId, int $membreId, string $reaction): bool
    {
        $allowed = ['like', 'love', 'support', 'celebrate'];
        if (!in_array($reaction, $allowed, true)) {
            return false;
        }

        return self::safeQuery(static function () use ($annonceId, $membreId, $reaction) {
            $stmt = self::db()->prepare("SELECT auteur_id, titre, chorale_id FROM annonces WHERE id = ? LIMIT 1");
            $stmt->execute([$annonceId]);
            $annonce = $stmt->fetch();
            if (!$annonce) {
                return false;
            }

            $stmt = self::db()->prepare(
                "INSERT INTO annonces_reactions (annonce_id, membre_id, reaction, date_reaction)
                 VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE reaction = VALUES(reaction), date_reaction = NOW()"
            );
            $saved = $stmt->execute([$annonceId, $membreId, $reaction]);

            if ($saved && !empty($annonce['auteur_id']) && (int)$annonce['auteur_id'] !== $membreId) {
                $labels = [
                    'like' => 'a aimé',
                    'love' => 'a réagi avec un cœur sur',
                    'support' => 'a soutenu',
                    'celebrate' => 'a célébré',
                ];
                Notification::create([
                    'chorale_id' => (int)$annonce['chorale_id'],
                    'membre_id' => (int)$annonce['auteur_id'],
                    'type' => 'annonce',
                    'titre' => 'Réaction à votre annonce',
                    'message' => 'Un membre ' . ($labels[$reaction] ?? 'a réagi à') . ' votre annonce « ' . trim($annonce['titre']) . ' ».',
                    'lien' => 'membre/annonces',
                ]);
            }

            return $saved;
        }, false);
    }

    public static function addComment(int $annonceId, int $membreId, string $contenu): bool
    {
        $contenu = trim($contenu);
        if ($contenu === '') {
            return false;
        }

        return self::safeQuery(static function () use ($annonceId, $membreId, $contenu) {
            $stmt = self::db()->prepare("SELECT auteur_id, titre, chorale_id FROM annonces WHERE id = ? LIMIT 1");
            $stmt->execute([$annonceId]);
            $annonce = $stmt->fetch();
            if (!$annonce) {
                return false;
            }

            $stmt = self::db()->prepare(
                "INSERT INTO annonces_commentaires (annonce_id, membre_id, contenu, date_commentaire)
                 VALUES (?, ?, ?, NOW())"
            );
            $saved = $stmt->execute([$annonceId, $membreId, $contenu]);

            if ($saved && !empty($annonce['auteur_id']) && (int)$annonce['auteur_id'] !== $membreId) {
                Notification::create([
                    'chorale_id' => (int)$annonce['chorale_id'],
                    'membre_id' => (int)$annonce['auteur_id'],
                    'type' => 'annonce',
                    'titre' => 'Nouveau commentaire sur votre annonce',
                    'message' => mb_substr($contenu, 0, 180),
                    'lien' => 'membre/annonces',
                ]);
            }

            return $saved;
        }, false);
    }
}
