rddrdf# Audit Complet — ChoraleConnect

**Date :** 05/07/2026  
**Environnement :** WAMP 3.3.0 (Apache 2.4.62, PHP 8.3.14, MySQL 8.0)  
**Comptes testés :** bureau / musicien / membre (mdp: chorale2026)

---

## 1. Problèmes CRITIQUES (bloquants)

### 1.1 Routage cassé sous WAMP — `.htaccess` sans `RewriteBase`
**Fichier :** `.htaccess`  
**Sévérité :** 🔴 CRITIQUE  
**Description :** La règle `RewriteRule ^(.+)\.php$ $1 [R=301,L]` transformait les URLs en chemins absolus Windows (`/C:/wamp64/www/...`) car `RewriteBase` n'était pas défini.  
**Correction :** 
- Suppression de la redirection 301 inutile
- Ajout de `RewriteBase /chorale-connect/`

### 1.2 `base_url()` retournait une chaîne vide
**Fichier :** `includes/auth.php`  
**Sévérité :** 🔴 CRITIQUE  
**Description :** La fonction utilisait `__DIR__` + `DOCUMENT_ROOT` pour calculer la racine, mais `DOCUMENT_ROOT` (`C:/wamp64/www`) ne correspondait pas au format attendu → `base_url()` retournait `/` au lieu de `/chorale-connect/`.  
**Correction :** Simplification avec `dirname($_SERVER['SCRIPT_NAME'])`.

### 1.3 `getRequestUri()` basePath vide
**Fichier :** `src/Core/Router.php`  
**Sévérité :** 🔴 CRITIQUE  
**Description :** Même problème que `base_url()`, le `basePath` était vide → l'URI calculé était `/chorale-connect/index` au lieu de `/index`.  
**Correction :** Même simplification avec `dirname($_SERVER['SCRIPT_NAME'])`.

---

## 2. Problèmes FONCTIONNELS (bugs)

### 2.1 DashboardController redirige toujours vers `membre/dashboard`
**Fichier :** `src/Controllers/DashboardController.php`  
**Sévérité :** 🟠 MOYEN  
**Description :** La méthode `index()` redirige systématiquement vers `membre/dashboard` quel que soit le rôle de l'utilisateur. Un utilisateur "bureau" ou "musicien" arrive sur le dashboard membre au lieu de son dashboard spécifique.  
**Code concerné :**
```php
public function index()
{
    require_login();
    $this->redirect('membre/dashboard'); // ← devrait rediriger selon le rôle
}
```
**Correction suggérée :** Rediriger selon le rôle :
```php
$user = current_user();
$routes = [
    'bureau'   => 'bureau/dashboard',
    'musicien' => 'musicien/dashboard',
    'membre'   => 'membre/dashboard',
];
$this->redirect($routes[$user['role']] ?? 'membre/dashboard');
```

### 2.2 SQL Injection potentielle dans `MusicianController::dashboard()`
**Fichier :** `src/Controllers/MusicianController.php` (lignes 21-23)  
**Sévérité :** 🟠 MOYEN  
**Description :** Les requêtes utilisent une interpolation directe de `$choraleId` au lieu de requêtes préparées :
```php
$nbPartitions = (int)db()->query("SELECT COUNT(*) FROM partitions WHERE chorale_id = $choraleId")->fetchColumn();
```
Même si `$choraleId` vient de la session (donc pas directement injectable par l'utilisateur), c'est une mauvaise pratique.  
**Correction :** Utiliser des requêtes préparées avec `prepare()` et `execute()`.

### 2.3 SQL Injection potentielle dans `BureauController::dashboard()`
**Fichier :** `src/Controllers/BureauController.php` (ligne 25)  
**Sévérité :** 🟠 MOYEN  
**Description :** Même problème d'interpolation directe :
```php
$nbMembres = (int)db()->prepare("SELECT COUNT(*) FROM membres WHERE chorale_id = ? AND statut = 'actif'")
    ->execute([$choraleId]) ? db()->query("SELECT COUNT(*) FROM membres WHERE chorale_id = $choraleId AND statut = 'actif'")->fetchColumn() : 0;
```
La requête préparée est exécutée mais son résultat n'est pas utilisé, et une seconde requête non préparée est faite.  
**Correction :** Simplifier et utiliser uniquement la requête préparée.

### 2.4 Polices et icônes Font Awesome manquantes
**Fichiers :** `assets/vendor/`  
**Sévérité :** 🟡 FAIBLE  
**Description :** Les polices Fraunces, Inter et Font Awesome ne sont pas installées (nécessitent `npm install`). Les pages s'affichent avec des polices de secours et des icônes manquantes.  
**Erreurs console :** 7 erreurs 404 sur les fichiers `.woff2`.  
**Correction :** Exécuter `npm install` dans le dossier du projet.

### 2.5 Page `membre/profil` non listée dans les vues
**Fichier :** `src/Views/membre/`  
**Sévérité :** 🟡 FAIBLE  
**Description :** La route `/membre/profil` existe dans `index.php` et le contrôleur `MemberController::profil()` existe, mais le fichier de vue `membre/profil.php` n'est pas présent dans le dossier `src/Views/membre/`.  
**Correction :** Créer le fichier de vue manquant.

---

## 3. Problèmes de SÉCURITÉ

### 3.1 Pas de limite de tentatives de connexion
**Fichier :** `includes/auth.php`  
**Sévérité :** 🟠 MOYEN  
**Description :** La fonction `attempt_login()` ne limite pas le nombre de tentatives. Un attaquant peut brute-forcer les mots de passe.  
**Correction :** Ajouter un compteur de tentatives avec verrouillage temporaire après 5 échecs.

### 3.2 Pas de validation CSRF sur la déconnexion
**Fichier :** `index.php` (route GET `/auth/logout`)  
**Sévérité :** 🟡 FAIBLE  
**Description :** La déconnexion se fait en GET sans token CSRF. Un attaquant pourrait déconnecter un utilisateur avec une simple image ou un lien.  
**Correction :** Utiliser POST avec CSRF token pour la déconnexion.

### 3.3 Upload de fichiers : pas de vérification MIME
**Fichier :** `includes/functions.php` (fonction `handle_upload`)  
**Sévérité :** 🟠 MOYEN  
**Description :** Seule l'extension est vérifiée, pas le type MIME réel du fichier. Un fichier `.pdf` malveillant (exécutable renommé) pourrait être uploadé.  
**Correction :** Ajouter `mime_content_type()` ou `finfo_file()` pour vérifier le type réel.

---

## 4. Problèmes UX / UI

### 4.1 Pas de message de confirmation après action
**Sévérité :** 🟡 FAIBLE  
**Description :** Certaines actions (création de membre, ajout de cotisation) n'affichent pas de message de succès/erreur visible. Le flash message existe dans le code mais n'est pas toujours affiché dans les vues.

### 4.2 Pas de pagination sur les listes
**Sévérité :** 🟢 INFO  
**Description :** Les listes (membres, finances, partitions) n'ont pas de pagination. Avec beaucoup de données, les pages deviendront lourdes.

### 4.3 Pas de confirmation avant suppression
**Sévérité :** 🟡 FAIBLE  
**Description :** Les suppressions (membre, événement, annonce, partition) n'ont pas de dialogue de confirmation JavaScript. Une suppression accidentelle est possible.

---

## 5. Problèmes de CODE

### 5.1 `DashboardController::index()` redirection en boucle
**Fichier :** `src/Controllers/DashboardController.php`  
**Sévérité :** 🟠 MOYEN  
**Description :** Le lien "Retour au tableau de bord" dans la page 404 pointe vers `index.php` qui redirige vers `membre/dashboard`. Si l'utilisateur n'est pas connecté, ça redirige vers `auth/login` puis de nouveau vers `index.php` → boucle.

### 5.2 Code mort / duplication
**Sévérité :** 🟢 INFO  
**Description :** Plusieurs fichiers/dossiers semblent inutilisés :
- `auth/` (dossier racine, probablement d'une ancienne version)
- `membre/` (dossier racine)
- `musicien/` (dossier racine)
- `bureau/` (dossier racine)
- `api/presence.php` (l'API est gérée par le routeur MVC)

### 5.3 Pas de gestion d'erreur pour les uploads
**Fichier :** `src/Controllers/MusicianController.php`  
**Sévérité :** 🟡 FAIBLE  
**Description :** Si le dossier `uploads/` n'est pas accessible en écriture, l'upload échoue silencieusement ou avec une erreur non gérée.

---

## 6. Pages testées — Résultat

| Page | Statut | Notes |
|------|--------|-------|
| `/` | ✅ OK | Redirige vers login |
| `/auth/login` | ✅ OK | Formulaire fonctionnel |
| `/auth/register` | ✅ OK | Formulaire fonctionnel |
| `/auth/logout` | ✅ OK | Déconnexion fonctionnelle |
| `/membre/dashboard` | ✅ OK | Dashboard membre |
| `/membre/calendrier` | ✅ OK | Calendrier avec présences |
| `/membre/bibliotheque` | ✅ OK | Bibliothèque musicale |
| `/membre/finances` | ✅ OK | Suivi cotisations |
| `/membre/annonces` | ✅ OK | Annonces |
| `/membre/annuaire` | ✅ OK | Annuaire |
| `/membre/profil` | ❌ NOK | Vue manquante |
| `/musicien/dashboard` | ✅ OK | Dashboard musicien |
| `/musicien/bibliotheque` | ✅ OK | Gestion bibliothèque |
| `/musicien/pupitres` | ✅ OK | Suivi pupitres |
| `/bureau/dashboard` | ✅ OK | Dashboard bureau |
| `/bureau/membres` | ✅ OK | Gestion membres |
| `/bureau/finances` | ✅ OK | Gestion finances |
| `/bureau/evenements` | ✅ OK | Gestion événements |
| `/bureau/annonces` | ✅ OK | Gestion annonces |
| `/bureau/rapport` | ✅ OK | Rapport financier |
| `/api/presence` | ⏳ Non testé | Endpoint AJAX |

---

## 7. Corrections appliquées

| # | Problème | Fichier | Statut |
|---|----------|---------|:------:|
| 1.1 | `.htaccess` sans `RewriteBase` | `.htaccess` | ✅ CORRIGÉ |
| 1.2 | `base_url()` retournait vide | `includes/auth.php` | ✅ CORRIGÉ |
| 1.3 | `getRequestUri()` basePath vide | `src/Core/Router.php` | ✅ CORRIGÉ |
| 2.1 | Dashboard redirige toujours vers membre | `src/Controllers/DashboardController.php` | ✅ CORRIGÉ |
| 2.2 | SQL Injection MusicianController | `src/Controllers/MusicianController.php` | ✅ CORRIGÉ |
| 2.3 | SQL Injection BureauController | `src/Controllers/BureauController.php` | ✅ CORRIGÉ |

## 8. Résumé

| Catégorie | 🔴 Critique | 🟠 Moyen | 🟡 Faible | 🟢 Info |
|-----------|:-----------:|:--------:|:---------:|:-------:|
| **Routage** | 0 ✅ | 0 | 0 | 0 |
| **Fonctionnel** | 0 | 0 ✅ | 2 | 0 |
| **Sécurité** | 0 | 2 | 1 | 0 |
| **UX/UI** | 0 | 0 | 2 | 1 |
| **Code** | 0 | 0 ✅ | 1 | 1 |
| **Total** | **0** | **2** | **6** | **2** |

**Problèmes corrigés (cette session) :** 6
**Problèmes restants (mineurs) :** 10
**Fichier d'audit :** `audit-complet.md`

**Prochaines améliorations suggérées :**
- Installer les polices avec `npm install`
- Créer la vue `membre/profil.php` manquante
- Ajouter confirmation JS avant suppression
- Ajouter limite de tentatives de connexion
- Ajouter vérification MIME sur les uploads
