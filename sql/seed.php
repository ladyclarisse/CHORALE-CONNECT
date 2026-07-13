<?php
/**
 * sql/seed.php
 * Script CLI à exécuter UNE FOIS après l'import de schema.sql pour créer
 * des comptes de démonstration (1 par rôle) et quelques données d'exemple.
 *
 * Utilisation :
 *   php sql/seed.php
 *
 * Comptes créés (mot de passe identique pour la démo : chorale2026) :
 *   - musicien / chorale2026   → rôle "musicien" (bibliothèque)
 *   - bureau   / chorale2026   → rôle "bureau" (gestion + super admin)
 *   - membre   / chorale2026   → rôle "membre" (consultation)
 */

require_once __DIR__ . '/../config/config.php';

$pdo = db();
$password = password_hash('chorale2026', PASSWORD_BCRYPT);

$membres = [
    ['MUS-001', 'Kodjo',  'Amenyo',   'Direction', '90000001', 'musicien@choraleconnect.local', 'musicien', 1, 'musicien'],
    ['BUR-001', 'Afi',    'Mensah',   'Alto',      '90000002', 'bureau@choraleconnect.local',   'bureau',   1, 'bureau'],
    ['MBR-001', 'Kossi',  'Adjovi',   'Tenor',     '90000003', 'membre@choraleconnect.local',   'membre',   0, 'membre'],
    ['MBR-002', 'Ama',    'Dogbe',    'Soprano',   '90000004', 'ama.dogbe@choraleconnect.local','membre',   0, 'ama'],
    ['MBR-003', 'Yao',    'Kponou',   'Basse',     '90000005', 'yao.kponou@choraleconnect.local','membre',  0, 'yao'],
];

$stmt = $pdo->prepare(
    'INSERT IGNORE INTO membres (chorale_id, matricule, nom, prenom, pupitre, telephone, email, role, is_super_admin, login, password_hash, statut, date_adhesion)
     VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "actif", CURDATE())'
);
foreach ($membres as $m) {
    [$matricule, $nom, $prenom, $pupitre, $tel, $email, $role, $superAdmin, $login] = $m;
    $stmt->execute([$matricule, $nom, $prenom, $pupitre, $tel, $email, $role, $superAdmin, $login, $password]);
}

// Dossiers de bibliothèque
$pdo->exec("INSERT IGNORE INTO dossiers (id, chorale_id, nom, type) VALUES
    (1, 1, 'Messe de Noël 2026', 'Messe'),
    (2, 1, 'Concert de printemps', 'Concert'),
    (3, 1, 'Chants grégoriens', 'Style')");

// Partitions d'exemple
$pdo->exec("INSERT IGNORE INTO partitions (id, chorale_id, dossier_id, titre, compositeur, lien_externe, ajoute_par) VALUES
    (1, 1, 1, 'Minuit Chrétien', 'Adolphe Adam', 'https://www.youtube.com/results?search_query=minuit+chretien', 1),
    (2, 1, 1, 'Sainte Nuit', 'Franz Gruber', 'https://www.youtube.com/results?search_query=sainte+nuit+choeur', 1),
    (3, 1, 2, 'Alleluia (Haendel)', 'Georg Friedrich Haendel', 'https://www.youtube.com/results?search_query=hallelujah+chorus', 1)");

// Événements (répétitions / messes)
$pdo->exec("INSERT IGNORE INTO evenements (id, chorale_id, titre, type, date_evenement, heure_debut, heure_fin, lieu, cree_par) VALUES
    (1, 1, 'Répétition hebdomadaire', 'Répétition', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18:30:00', '20:30:00', 'Salle paroissiale Saint-Michel', 2),
    (2, 1, 'Messe de Noël', 'Messe', DATE_ADD(CURDATE(), INTERVAL 20 DAY), '20:00:00', '22:00:00', 'Église Saint-Michel', 2),
    (3, 1, 'Répétition générale concert', 'Répétition', DATE_ADD(CURDATE(), INTERVAL 10 DAY), '18:30:00', '21:00:00', 'Salle paroissiale Saint-Michel', 2)");

// Finances d'exemple (cotisations + dépenses)
$pdo->exec("INSERT IGNORE INTO finances (id, chorale_id, type, membre_id, montant, mois_concerne, categorie, description, date_operation, saisi_par) VALUES
    (1, 1, 'cotisation', 3, 1000.00, '2026-06-01', NULL, 'Cotisation juin', '2026-06-03', 2),
    (2, 1, 'cotisation', 4, 1000.00, '2026-06-01', NULL, 'Cotisation juin', '2026-06-05', 2),
    (3, 1, 'cotisation', 3, 1000.00, '2026-05-01', NULL, 'Cotisation mai', '2026-05-04', 2),
    (4, 1, 'depense', NULL, 25000.00, NULL, 'Location salle', 'Location salle répétition juin', '2026-06-10', 2),
    (5, 1, 'depense', NULL, 12000.00, NULL, 'Partitions', 'Achat de partitions pour le concert', '2026-06-15', 2)");

// Annonces
$pdo->exec("INSERT IGNORE INTO annonces (id, chorale_id, titre, contenu, epingle, auteur_id) VALUES
    (1, 1, 'Bienvenue sur ChoraleConnect', 'La plateforme de gestion de notre chorale est en ligne sur le réseau local. Connectez-vous avec les identifiants fournis par le bureau.', 1, 2),
    (2, 1, 'Tenue pour la messe de Noël', 'Merci de porter la tenue officielle (aube blanche) pour la messe de Noël. Réunion tenue le 15 décembre.', 0, 2)");

echo "✅ Données de démonstration insérées avec succès.\n";
echo "Comptes de test (mot de passe : chorale2026) :\n";
echo "  - musicien (rôle Musicien)\n";
echo "  - bureau   (rôle Bureau)\n";
echo "  - membre, ama, yao (rôle Membre)\n";
