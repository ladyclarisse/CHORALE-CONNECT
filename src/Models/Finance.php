<?php
namespace App\Models;

use App\Core\Model;

class Finance extends Model {
    /**
     * Calcule le statut de cotisation d'un membre pour le mois en cours.
     */
    public static function getStatutCotisation(int $membreId): array
    {
        $stmt = self::db()->prepare(
            "SELECT COUNT(*) AS nb FROM finances
             WHERE membre_id = ? AND type = 'cotisation'
             AND DATE_FORMAT(mois_concerne, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"
        );
        $stmt->execute([$membreId]);
        $aJour = (int)$stmt->fetch()['nb'] > 0;

        $stmt2 = self::db()->prepare(
            "SELECT COUNT(*) AS nb_mois FROM finances
             WHERE membre_id = ? AND type = 'cotisation'
             AND mois_concerne >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)"
        );
        $stmt2->execute([$membreId]);
        $moisPayes = (int)$stmt2->fetch()['nb_mois'];

        return [
            'a_jour'        => $aJour,
            'label'         => $aJour ? 'À jour' : 'En retard',
            'mois_payes_6m' => $moisPayes,
        ];
    }

    public static function getTransactions(int $choraleId, ?string $month = null): array
    {
        $sql = "SELECT f.*, m.nom, m.prenom FROM finances f 
                LEFT JOIN membres m ON m.id = f.membre_id
                WHERE f.chorale_id = ?";
        $params = [$choraleId];

        if ($month) {
            $sql .= " AND DATE_FORMAT(f.date_operation, '%Y-%m') = ?";
            $params[] = $month;
        }

        $sql .= " ORDER BY f.date_operation DESC, f.id DESC";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO finances (chorale_id, type, membre_id, montant, mois_concerne, categorie, description, date_operation, saisi_par, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $data['chorale_id'],
            $data['type'],
            $data['membre_id'] ?: null,
            $data['montant'],
            $data['mois_concerne'] ?: null,
            $data['categorie'] ?? null,
            trim($data['description'] ?? '') ?: null,
            $data['date_operation'],
            $data['saisi_par']
        ]);
        return (int)self::db()->lastInsertId();
    }

    public static function getMonthlyReport(int $choraleId, string $month): array
    {
        // 1. Transactions du mois
        $stmt = self::db()->prepare(
            "SELECT f.*, m.nom, m.prenom FROM finances f 
             LEFT JOIN membres m ON m.id = f.membre_id
             WHERE f.chorale_id = ? AND DATE_FORMAT(f.date_operation, '%Y-%m') = ? 
             ORDER BY f.date_operation ASC"
        );
        $stmt->execute([$choraleId, $month]);
        $operations = $stmt->fetchAll();

        $entrees = array_filter($operations, fn($o) => $o['type'] !== 'depense');
        $depenses = array_filter($operations, fn($o) => $o['type'] === 'depense');
        $totalEntrees = array_sum(array_column($entrees, 'montant'));
        $totalDepenses = array_sum(array_column($depenses, 'montant'));

        // 2. Solde cumulé jusqu'à la fin du mois
        $stmt2 = self::db()->prepare(
            "SELECT
             SUM(CASE WHEN type IN ('cotisation','don','autre_entree') THEN montant ELSE 0 END) e,
             SUM(CASE WHEN type = 'depense' THEN montant ELSE 0 END) s
             FROM finances WHERE chorale_id = ? AND date_operation <= LAST_DAY(?)"
        );
        $stmt2->execute([$choraleId, $month . '-01']);
        $cumule = $stmt2->fetch();
        $soldeCumule = (float)($cumule['e'] ?? 0) - (float)($cumule['s'] ?? 0);

        return [
            'operations'    => $operations,
            'entrees'       => $entrees,
            'depenses'      => $depenses,
            'totalEntrees'  => $totalEntrees,
            'totalDepenses' => $totalDepenses,
            'soldeCumule'   => $soldeCumule,
        ];
    }
}
