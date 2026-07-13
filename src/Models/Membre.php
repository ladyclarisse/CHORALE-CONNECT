<?php
namespace App\Models;

use App\Core\Model;

class Membre extends Model {
    public static function getById(int $id): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM membres WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $membre = $stmt->fetch();
        if ($membre) {
            unset($membre['password_hash']);
        }
        return $membre ?: null;
    }

    public static function getWithPassword(string $login, int $choraleId): ?array
    {
        $stmt = self::db()->prepare("SELECT * FROM membres WHERE login = ? AND chorale_id = ? AND statut = 'actif' LIMIT 1");
        $stmt->execute([$login, $choraleId]);
        return $stmt->fetch() ?: null;
    }

    public static function loginExists(string $login, int $choraleId): bool
    {
        $stmt = self::db()->prepare("SELECT COUNT(*) c FROM membres WHERE login = ? AND chorale_id = ?");
        $stmt->execute([$login, $choraleId]);
        return (int)$stmt->fetch()['c'] > 0;
    }

    public static function create(array $data): int
    {
        $choraleId = (int)$data['chorale_id'];
        $role = $data['role'] ?? 'membre';
        $pupitre = $data['pupitre'] ?? 'Autre';
        $nom = trim($data['nom'] ?? '');
        $prenom = trim($data['prenom'] ?? '');
        $telephone = trim($data['telephone'] ?? '');
        $email = trim($data['email'] ?? '');
        $login = trim($data['login'] ?? '');
        $password = $data['password'] ?? '';
            $dateNaissance = $data['date_naissance'] ?? null;

        // Génération automatique de matricule unique
        $rolePrefix = strtoupper(substr($role, 0, 3));
        $stmt = self::db()->prepare("SELECT COUNT(*) c FROM membres WHERE chorale_id = ?");
        $stmt->execute([$choraleId]);
        $count = $stmt->fetch()['c'];
        $matricule = $rolePrefix . '-' . str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        if (db_column_exists('membres', 'date_naissance')) {
            $stmt = self::db()->prepare(
                "INSERT INTO membres (chorale_id, matricule, nom, prenom, date_naissance, pupitre, telephone, email, role, login, password_hash, statut, date_adhesion)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'actif', CURDATE())"
            );
            $stmt->execute([
                $choraleId, $matricule, $nom, $prenom, $dateNaissance ?: null, $pupitre,
                $telephone ?: null, $email ?: null, $role, $login, $passwordHash
            ]);
        } else {
            $stmt = self::db()->prepare(
                "INSERT INTO membres (chorale_id, matricule, nom, prenom, pupitre, telephone, email, role, login, password_hash, statut, date_adhesion)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'actif', CURDATE())"
            );
            $stmt->execute([
                $choraleId, $matricule, $nom, $prenom, $pupitre,
                $telephone ?: null, $email ?: null, $role, $login, $passwordHash
            ]);
        }

        return (int)self::db()->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $nom = trim($data['nom'] ?? '');
        $prenom = trim($data['prenom'] ?? '');
        $pupitre = $data['pupitre'] ?? 'Autre';
        $telephone = trim($data['telephone'] ?? '');
        $email = trim($data['email'] ?? '');
        $login = trim($data['login'] ?? '');
            $dateNaissance = $data['date_naissance'] ?? null;

        // Validation login unique (hors le membre lui-même)
        $stmt = self::db()->prepare("SELECT chorale_id FROM membres WHERE id = ?");
        $stmt->execute([$id]);
        $c = $stmt->fetch();
        if ($c) {
            $choraleId = $c['chorale_id'];
            $stmt = self::db()->prepare("SELECT COUNT(*) c FROM membres WHERE login = ? AND chorale_id = ? AND id != ?");
            $stmt->execute([$login, $choraleId, $id]);
            if ((int)$stmt->fetch()['c'] > 0) {
                throw new \RuntimeException("Cet identifiant est déjà utilisé par un autre membre.");
            }
        }

        if (db_column_exists('membres', 'date_naissance')) {
            $sql = "UPDATE membres SET nom = ?, prenom = ?, date_naissance = ?, pupitre = ?, telephone = ?, email = ?, login = ?";
            $params = [$nom, $prenom, $dateNaissance ?: null, $pupitre, $telephone ?: null, $email ?: null, $login];
        } else {
            $sql = "UPDATE membres SET nom = ?, prenom = ?, pupitre = ?, telephone = ?, email = ?, login = ?";
            $params = [$nom, $prenom, $pupitre, $telephone ?: null, $email ?: null, $login];
        }

        if (!empty($data['password'])) {
            $sql .= ", password_hash = ?";
            $params[] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        $sql .= " WHERE id = ?";
        $params[] = $id;

        $stmt = self::db()->prepare($sql);
        return $stmt->execute($params);
    }

    public static function updateStatus(int $id, int $choraleId, string $status): bool
    {
        $stmt = self::db()->prepare("UPDATE membres SET statut = ? WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$status, $id, $choraleId]);
    }

    public static function resetPassword(int $id, int $choraleId, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = self::db()->prepare("UPDATE membres SET password_hash = ? WHERE id = ? AND chorale_id = ?");
        return $stmt->execute([$hash, $id, $choraleId]);
    }

    public static function getAllByChorale(int $choraleId, string $searchQuery = ''): array
    {
        $sql = "SELECT * FROM membres WHERE chorale_id = ?";
        $params = [$choraleId];

        if ($searchQuery !== '') {
            $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR login LIKE ?)";
            $params[] = "%{$searchQuery}%";
            $params[] = "%{$searchQuery}%";
            $params[] = "%{$searchQuery}%";
        }

        $sql .= " ORDER BY statut DESC, nom, prenom";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function updateLastLogin(int $id): void
    {
        $stmt = self::db()->prepare("UPDATE membres SET derniere_connexion = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }
}
