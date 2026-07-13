# ChoraleConnect — Plateforme de gestion de chorale (100% locale)

Application web locale (PHP 8 / MySQL) pour la gestion complète d'une
chorale : bibliothèque musicale, calendrier et présences, finances
transparentes, annuaire, annonces — installable comme une application
(PWA) sur les téléphones des membres, **sans connexion internet requise**.

> Comptes de démonstration (mot de passe unique : `chorale2026`) :
> `musicien` · `bureau` · `membre` (voir `sql/seed.php` pour la liste complète)

---

## 1. Architecture

```
chorale-connect/
├── index.php                 # Point d'entrée (redirection selon rôle)
├── manifest.json / sw.js      # PWA (installation + cache hors-ligne)
├── config/config.php          # Connexion base de données (à adapter)
├── includes/                  # auth.php, functions.php, header/footer/sidebar
├── auth/                      # login.php, logout.php
├── membre/                    # Espace consultation (calendrier, bibliothèque…)
├── musicien/                  # Gestion de la bibliothèque musicale
├── bureau/                    # Gestion membres, finances, événements, annonces
├── api/                       # Endpoints AJAX (présence)
├── uploads/                   # Fichiers déposés (partitions PDF, audios)
├── sql/                       # schema.sql (structure) + seed.php (démo)
├── scripts/                   # backup.sh / backup.bat (sauvegarde USB)
├── assets/
│   ├── css/                   # tailwind.css (build compilé), style.css (charte)
│   ├── js/                    # app.js, player.js
│   └── vendor/                # Font Awesome + polices auto-hébergées
└── offline/offline.html       # Page affichée hors connexion (PWA)
```

**Tout est auto-hébergé** (Tailwind CSS compilé, Font Awesome, polices
Fraunces/Inter) : aucune requête vers un CDN externe n'est nécessaire, ce
qui garantit un fonctionnement réellement 100% hors-ligne sur le Wi-Fi
local de la salle de répétition, même sans accès internet du tout.

---

## 2. Installation (XAMPP / Laragon)

### Étape 1 — Prérequis
Installez [XAMPP](https://www.apachefriends.org/) ou
[Laragon](https://laragon.org/) sur l'ordinateur qui servira de serveur
pendant les répétitions (PHP 8.1+ et MySQL/MariaDB).

### Étape 2 — Copier le projet
Placez le dossier `chorale-connect/` dans :
- XAMPP : `C:\xampp\htdocs\chorale-connect`
- Laragon : `C:\laragon\www\chorale-connect`

### Étape 3 — Créer la base de données
1. Démarrez Apache et MySQL depuis le panneau XAMPP/Laragon.
2. Ouvrez **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Importez `sql/schema.sql` (crée la base `chorale_connect` et ses tables).
4. Depuis un terminal, générez les comptes de démonstration :
   ```bash
   cd chorale-connect
   php sql/seed.php
   ```

### Étape 4 — Configuration
Ouvrez `config/config.php` et vérifiez les identifiants (par défaut,
XAMPP utilise `root` sans mot de passe — aucune modification nécessaire
dans ce cas) :
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'chorale_connect');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Étape 5 — Accéder à l'application
Ouvrez `http://localhost/chorale-connect/` dans un navigateur.
Connectez-vous avec un compte de démonstration (voir en-tête de ce fichier).

---

## 3. Déploiement en réseau local (répétitions)

1. Sur l'ordinateur serveur, notez son adresse IP locale (`ipconfig` sous
   Windows, ex : `192.168.1.42`).
2. Assurez-vous que le pare-feu Windows autorise Apache sur le port 80.
3. Connectez un routeur Wi-Fi autonome (sans accès internet requis) dans
   la salle de répétition, et connectez l'ordinateur serveur dessus.
4. Les membres se connectent au même Wi-Fi puis ouvrent, depuis leur
   téléphone :
   ```
   http://192.168.1.42/chorale-connect/
   ```
5. **Installer comme application (PWA)** : sur mobile, le navigateur
   propose « Ajouter à l'écran d'accueil ». Une fois installée, l'icône
   ChoraleConnect apparaît comme une vraie application, et les pages déjà
   visitées restent accessibles même en cas de coupure Wi-Fi ponctuelle.

---

## 4. Comptes et rôles

| Rôle | Peut faire |
|---|---|
| **Membre** | Consulter calendrier, bibliothèque, ses cotisations, l'annuaire, les annonces ; répondre présent/absent |
| **Musicien** | Tout ce que peut le Membre + gérer la bibliothèque (dossiers, partitions PDF, audios par pupitre) + valider l'apprentissage des pupitres |
| **Bureau** | Tout ce que peut le Membre + créer des comptes, saisir cotisations/dépenses, planifier les événements, publier des annonces, générer le rapport financier |

Les comptes sont créés **uniquement par le bureau** (menu *Membres →
Nouveau membre*) — aucune adresse email externe n'est nécessaire, conforme
au cahier des charges.

---

## 5. Sauvegardes

Le fonctionnement étant 100% local, la base de données n'existe que sur
l'ordinateur serveur. **Sauvegardez régulièrement** :

- **Windows (XAMPP/Laragon)** : lancez `scripts/backup.bat` après chaque
  répétition (à adapter : chemin de `mysqldump.exe` et dossier de
  destination, ex. une clé USB).
- **Linux/Mac** : `./scripts/backup.sh` (à adapter de la même façon), ou
  planifiez-le via `cron`.

Chaque sauvegarde copie à la fois la base SQL et le dossier `uploads/`
(partitions et audios).

---

## 6. Fonctionnalités incluses

**Espace Membre**
- Calendrier des répétitions/messes/concerts + réponse de présence en un clic
- Bibliothèque musicale (PDF + lecteur audio avec contrôle de vitesse 0.5x–1.5x)
- Suivi personnel des cotisations (statut à jour/en retard, historique)
- Annuaire interne (appel/SMS direct depuis mobile)
- Tableau d'affichage des annonces

**Espace Musicien**
- Création de dossiers (Messe / Concert / Style)
- Ajout de partitions (PDF) avec lien externe optionnel (YouTube, Google)
- Téléversement de plusieurs fichiers audio par pupitre (Soprano/Alto/Tenor/Basse)
- Suivi et validation de l'apprentissage par choriste et par œuvre

**Espace Bureau**
- Registre des membres + création de comptes (login/mot de passe, pas d'email requis)
- Réinitialisation de mot de passe, activation/désactivation de compte
- Saisie des cotisations individuelles et des dépenses globales
- Planification des événements avec statistiques de présence en temps réel
- Publication d'annonces (avec épinglage)
- **Rapport financier mensuel imprimable / exportable en PDF** (bouton
  « Imprimer » → « Enregistrer en PDF » du navigateur)

**Transverse**
- PWA installable, 100% assets auto-hébergés (aucun CDN)
- Authentification par session, mots de passe hachés (bcrypt), jetons CSRF
- Architecture multi-chorale (`chorale_id`) prête pour une évolution SaaS
- `.htaccess` de sécurisation (config/includes/sql non accessibles, exécution
  de scripts désactivée dans `uploads/`)

---

## 7. Pistes d'évolution (V2 — SaaS multi-chorales)

Le schéma SQL est déjà structuré autour de `chorale_id` sur chaque table :
il suffit d'ajouter une table de gestion des abonnements et une page
d'inscription de nouvelle chorale pour ouvrir la plateforme à plusieurs
clientes. Autres pistes mentionnées au cahier des charges :
- Moteur de recherche hybride (local + API musicales externes)
- Catalogue de partitions libres de droits partagé entre chorales clientes
- Notifications push (nécessiterait un accès internet, donc optionnel/désactivable)

---

## 8. Notes techniques

- **Pourquoi pas de framework JS ?** Conformément au cahier des charges
  (« JavaScript Vanilla — pas de framework pour la performance »), tout
  l'interactif (menu mobile, lecteur audio, présences AJAX, modales) est
  écrit en JS natif dans `assets/js/`.
- **Pourquoi Tailwind est-il "compilé" et pas en CDN ?** Le CDN Tailwind
  (`cdn.tailwindcss.com`) nécessite internet à chaque chargement de page,
  ce qui casserait le fonctionnement hors-ligne. Un build compilé et purgé
  (`assets/css/tailwind.css`, ~108 Ko) est généré une fois pour toutes.
  Pour le régénérer après modification des vues (`npm` requis) :
  ```bash
  npm install
  npx tailwindcss -i assets/css/tailwind-input.css -o assets/css/tailwind.css --minify
  ```
- **Export PDF** : réalisé via l'impression navigateur (`window.print()`)
  sur une page stylée pour l'impression — aucune librairie PHP (FPDF/TCPDF)
  n'est donc nécessaire, ce qui simplifie l'installation locale.
- **`.htaccess` et serveur de développement PHP** : les règles `.htaccess`
  ne sont interprétées que par **Apache** (XAMPP/Laragon). Elles n'ont pas
  d'effet si vous testez avec `php -S` (serveur de développement intégré).

---

## 9. Prochaines étapes suggérées avant mise en production

- Changer immédiatement les mots de passe des comptes de démonstration.
- Adapter `config/config.php` avec vos identifiants MySQL définitifs.
- Personnaliser le nom de la chorale et le logo (table `chorales`).
- Définir `APP_DEBUG` à `false` dans `config/config.php` avant tout usage réel.
- Tester la sauvegarde USB (`scripts/backup.*`) au moins une fois en conditions réelles.
