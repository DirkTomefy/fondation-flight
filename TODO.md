# ColocDépenses : partage des dépenses de colocation en Flight PHP

- **Équipe** : Tomefy et Tsimbina, répartition par fonctionnalité.
- **Stack** : PHP 8, Flight v3 (`flightphp/core`), `SimplePdo`, SQLite (fichier `storage/database.sqlite`, aucun serveur), vues PHP natives, un fichier CSS. Pas de framework JS.
- **Durée** : 2 jours, 3 h par jour et par personne (180 min).
- **Règle** : si le temps manque, faire seulement les P1.
- **Base de départ** : squelette MVC écrit à la main (pas de code de référence).
- **E-mails** : simulés, les liens sont écrits dans `storage/mails.log`.
- **Documentation de syntaxe** : [docs/01-flight.md](docs/01-flight.md), [docs/02-base-de-donnees.md](docs/02-base-de-donnees.md), [docs/03-php-securite-formulaires.md](docs/03-php-securite-formulaires.md).

## Le projet

Dans une colocation, chacun enregistre ce qu'il paie (courses, loyer, factures) et peut commenter les dépenses des autres. L'application calcule le total du mois, la part de chacun et le solde (payé moins part). Tous les membres voient toutes les dépenses. Un administrateur valide ou conteste les dépenses et gère la corbeille. Une seule colocation par installation.

Calcul : part = total des dépenses non contestées et non supprimées de la période / nombre de membres.

## Structure des dossiers

```
public/index.php          point d'entrée
public/style.css
app/config/config.php     configuration commitée (DSN SQLite, sans secret)
app/config/routes.php
app/controllers/
app/models/
app/middlewares/
app/views/                layout.php, partials/, auth/, expenses/, dashboard/, profile/, errors/
sql/schema.sql
sql/seed.php
storage/mails.log
storage/database.sqlite   base locale (non commitée, chacun recrée la sienne)
```

## Suivi du temps : règles

- **Théo.** = temps estimé en minutes, déjà rempli. **Réel** = à remplir juste après la tâche. **✔** = `x` quand la tâche est finie.
- Lancer un minuteur à chaque tâche.
- **Règle du 1,5 ×** : si une tâche atteint 1,5 × son temps théorique (et au moins 15 min), on s'arrête, on écrit dans le journal des dépassements, on redécoupe (`J1-07b`). Un dépassement n'est pas une faute, c'est une information pour mieux estimer.
- Le soir : reporter les totaux dans le récapitulatif, puis commit.
- Priorités : **P1** obligatoire, **P2** important, **P3** bonus.

## Modèle de données

SQLite n'a pas de `ENUM`, de `DATETIME` ni de `DECIMAL` : énumérations en `TEXT` avec `CHECK`, dates en `TEXT` (`YYYY-MM-DD` ou `YYYY-MM-DD HH:MM:SS`), montants en centimes (`INTEGER`). Voir `docs/02-base-de-donnees.md`.

| Table | Champs |
|---|---|
| `users` | `id` INTEGER PK AUTOINCREMENT, `name` TEXT, `email` TEXT UNIQUE, `password_hash` TEXT, `role` TEXT CHECK ('user','admin') défaut 'user', `email_verified_at` TEXT NULL, `per_page` INTEGER défaut 10, `failed_attempts` INTEGER défaut 0, `locked_until` TEXT NULL, `created_at` TEXT défaut CURRENT_TIMESTAMP |
| `expenses` | `id`, `user_id` FK users (payeur), `title` TEXT, `amount_cents` INTEGER, `category` TEXT CHECK ('courses','loyer','factures','autre') défaut 'courses', `status` TEXT CHECK ('a_verifier','validee','contestee') défaut 'a_verifier', `spent_on` TEXT (date), `note` TEXT NULL, `created_at`, `updated_at` TEXT NULL, `deleted_at` TEXT NULL |
| `comments` | `id`, `expense_id` FK expenses ON DELETE CASCADE, `user_id` FK users, `body` TEXT, `created_at` |
| `expense_history` | `id`, `expense_id` FK expenses ON DELETE CASCADE, `user_id` FK users, `action` TEXT, `details` TEXT, `created_at` |
| `tokens` | `id`, `user_id` FK users ON DELETE CASCADE, `type` TEXT CHECK ('reset','verify'), `token_hash` TEXT, `new_email` TEXT NULL, `expires_at` TEXT, `used_at` TEXT NULL |
| `journal` | `id`, `user_id` INTEGER, `action` TEXT, `target` TEXT, `created_at` (aucune clé étrangère vers `expenses` : la trace survit à la suppression) |

---

## Jour 1 : socle, authentification, autorisation, navigation, liste, formulaire

### Cahier des charges du jour

**Fonctionnalités**

- **Compte (Tomefy)** : s'inscrire, se connecter, se déconnecter.
- **Accès et navigation (Tomefy)** : pages protégées, menu selon le rôle, fil d'Ariane, page d'accueil, pages 404 et 500.
- **Liste des dépenses (Tsimbina)** : consulter, rechercher, filtrer par catégorie, mois et payeur, trier, paginer, voir le total.
- **Ajout d'une dépense (Tsimbina)** : libellé, montant, catégorie, date, note facultative.
- **Retour utilisateur (Tsimbina)** : messages de succès et d'erreur, message de liste vide, état d'envoi.

**Règles métier**

- Une adresse e-mail correspond à un seul compte. Le mot de passe fait au moins 8 caractères.
- Toute inscription crée un membre (`user`). Personne ne choisit son rôle.
- Après 5 échecs de connexion, le compte est bloqué 15 minutes. Le message d'erreur ne dit pas si l'e-mail existe.
- La session expire après 30 minutes d'inactivité.
- Sans connexion, aucune dépense n'est visible. Les pages d'administration sont réservées à l'`admin`.
- Tout membre voit toutes les dépenses de la colocation.
- Le payeur d'une dépense est la personne connectée qui la saisit.
- Le montant est supérieur à 0. La date n'est pas dans le futur.
- Une nouvelle dépense a le statut « à vérifier » et la catégorie « courses » par défaut.
- Les totaux excluent les dépenses contestées et supprimées.

### Réalisation

**À apprendre** : routes, groupes, middlewares, `Flight::render` avec layout, `Flight::request()`, `SimplePdo`, sessions PHP. Lire les 3 fichiers de `docs/` au fil des tâches.

**Légende « Dépend de »** : `—` aucune dépendance, `J1-02` sa propre tâche, `⚠` tâche d'un coéquipier. Faire les tâches dans l'ordre des ID.

| ID | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ |
|---|---|---|---|---|---|---|---|
| J1-01 | Installer `composer`, `composer require flightphp/core`, autoload PSR-4 `App\\`, `public/index.php`, `routes.php`, dépôt git partagé : la page `/` répond | — | Tomefy | P1 | 15 | | ✔ |
| J1-02 | `layout.php` + helper `view()` qui injecte le contenu de la page, `style.css` minimal | J1-01 | Tomefy | P1 | 15 | | ✔ |
| J1-03 | `CsrfMiddleware` + helper `csrf_field()`, appliqué à tous les POST | J1-02 | Tomefy | P1 | 15 | | ✔ |
| J1-04 | Inscription : formulaire, validation serveur, `password_hash`, e-mail unique, rôle fixé par le serveur | J1-03, ⚠ J1-11 (Tsimbina), J1-12 (Tsimbina) | Tomefy | P1 | 20 | | |
| J1-05 | Connexion/déconnexion : `password_verify`, `session_regenerate_id`, message d'erreur générique, session expirée après 30 min d'inactivité | J1-04 | Tomefy | P1 | 15 | | |
| J1-06 | Limite de tentatives : 5 échecs bloquent 15 min (`failed_attempts`, `locked_until`) | J1-05 | Tomefy | P2 | 15 | | |
| J1-07 | `AuthMiddleware` et `AdminMiddleware` sur des groupes de routes, rôle relu en base, réponse 403 | J1-05 | Tomefy | P1 | 20 | | |
| J1-08 | Menu différent selon le rôle, lien actif, fil d'Ariane (variable `$breadcrumb`), page d'accueil | J1-07 | Tomefy | P1 | 10 | | |
| J1-09 | Pages 404 et 500 avec `Flight::map('notFound')` et `Flight::map('error')` : aucune erreur technique affichée, détail écrit dans le log | J1-02 | Tomefy | P1 | 10 | | |
| J1-10 | Vérifier `php -m \| grep sqlite`, installer le client `sqlite3` (facultatif), créer `storage/database.sqlite` vide (chaque machine) | — | Tsimbina | P1 | 5 | | |
| J1-11 | `sql/schema.sql` : les 6 tables (types SQLite, `CHECK`, clés étrangères) et index sur `spent_on`, `user_id`, `deleted_at`, import avec `sqlite3 storage/database.sqlite < sql/schema.sql` | J1-10 | Tsimbina | P1 | 20 | | |
| J1-12 | `config.php` commité (DSN `sqlite:`, sans mot de passe), `Flight::register('db', SimplePdo)` avec `PRAGMA foreign_keys = ON` | J1-10, ⚠ J1-01 (Tomefy) | Tsimbina | P1 | 5 | | |
| J1-13 | `sql/seed.php` : 1 admin, 2 membres, 30 dépenses sur 3 mois | J1-11, J1-12 | Tsimbina | P1 | 10 | | |
| J1-14 | Messages flash succès/erreur : helper `flash()` + partial avec icône et texte, visibles jusqu'à la page suivante | ⚠ J1-02 (Tomefy) | Tsimbina | P1 | 10 | | |
| J1-15 | `ExpenseModel::search()` : recherche, filtres catégorie/mois/payeur, tri sur liste blanche, `LIMIT/OFFSET`, `deleted_at IS NULL` | J1-13 | Tsimbina | P1 | 20 | | |
| J1-16 | Page `/expenses` : tableau, montant total filtré, badges avec texte, message « Aucune dépense » | J1-15, ⚠ J1-02 (Tomefy) | Tsimbina | P1 | 10 | | |
| J1-17 | Barre de filtres en GET (bouton « Rechercher »), tri par colonne, pagination qui conserve les paramètres d'URL | J1-16 | Tsimbina | P1 | 20 | | |
| J1-18 | Formulaire `/expenses/create` : champs montant, date et catégorie typés, date du jour par défaut, boutons Annuler et Enregistrer | ⚠ J1-02 (Tomefy) | Tsimbina | P1 | 10 | | |
| J1-19 | POST création : validation serveur (montant > 0, date non future), message par champ, saisie conservée, payeur pris dans la session, redirection, bouton désactivé avec « Envoi… » | J1-18, J1-14, ⚠ J1-03 (Tomefy), J1-05 (Tomefy) | Tsimbina | P1 | 20 | | |
| J1-20 | Questions du jour : répondre ensemble | ⚠ Tous : J1-09, J1-19 | Tous | P1 | 10 | | |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tsimbina (J1-12) | J1-01 poussé : autoload et `index.php` | Tomefy | Finir `schema.sql` |
| Tomefy (J1-04) | Table `users` et `Flight::db()` (J1-11, J1-12) | Tsimbina | Écrire le formulaire et la validation sans l'insertion |
| Tsimbina (J1-14, J1-16, J1-18) | Layout et helper `view()` (J1-02) | Tomefy | Vue HTML seule |
| Tsimbina (J1-19) | `csrf_field()` (J1-03) et `$_SESSION['user_id']` (J1-05) | Tomefy | Faux `$_SESSION['user_id']` temporaire |

**Fini quand** : on s'inscrit, on se connecte, on ajoute une dépense, on la retrouve dans la liste filtrée. Un membre qui tape une URL admin reçoit 403. `/nimporte` affiche la page 404.

**Questions**
1. Pourquoi masquer le lien « Admin » dans le menu ne protège-t-il rien ?
2. Pourquoi le payeur doit-il venir de la session et pas d'un champ du formulaire ?
3. Pourquoi rediriger après un POST réussi ?

---

## Jour 2 : suppression, détail, tableau de bord, profil, e-mails, finitions

### Cahier des charges du jour

**Fonctionnalités**

- **Détail d'une dépense (Tomefy)** : informations, part de chacun, commentaires, historique, retour à la liste.
- **Suivi (Tomefy)** : commenter une dépense, la valider ou la contester.
- **Suppression (Tomefy) et corbeille (Tsimbina)** : supprimer, restaurer, supprimer définitivement.
- **Mot de passe oublié (Tomefy)** : recevoir un lien pour choisir un nouveau mot de passe.
- **Tableau de bord (Tsimbina)** : total du mois, ma part, mon solde, graphique par catégorie, alerte, raccourcis.
- **Profil (Tsimbina)** : modifier son nom, ses préférences, son mot de passe et son e-mail.

**Règles métier**

- Part = total du mois / nombre de membres. Solde = ce que j'ai payé moins ma part.
- Tout membre peut commenter. Seul l'`admin` valide ou conteste.
- Seuls le payeur et l'`admin` peuvent supprimer une dépense, après confirmation.
- Une dépense supprimée va à la corbeille. Seul l'`admin` la restaure ou l'efface définitivement.
- La suppression définitive efface aussi les commentaires et l'historique. La trace reste dans `journal`.
- Chaque commentaire, changement de statut et suppression est tracé avec son auteur et sa date.
- Une dépense « à vérifier » depuis plus de 3 jours déclenche une alerte.
- Un lien de réinitialisation est valable 1 heure et une seule fois.
- Le changement de mot de passe exige l'ancien. Le rôle n'est pas modifiable depuis le profil.
- Une nouvelle adresse e-mail ne remplace l'ancienne qu'après validation du lien.

### Réalisation

**À apprendre** : `JOIN` et problème N+1, suppression logique, transactions, agrégats SQL (`SUM`, `GROUP BY`), `Flight::json`, jetons à usage unique. Rappel : middlewares, `SimplePdo`, flash.

| ID | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ |
|---|---|---|---|---|---|---|---|
| J2-01 | Suppression logique d'une dépense : page de confirmation, POST, contrôle payeur ou admin, ligne dans `journal` | J1-07, ⚠ J1-15 (Tsimbina) | Tomefy | P1 | 20 | | |
| J2-02 | Mot de passe oublié : jeton aléatoire haché, expiration 1 h, usage unique, lien dans `mails.log`, même réponse si l'e-mail est inconnu | J1-05 | Tomefy | P1 | 25 | | |
| J2-03 | `ExpenseModel::findWithDetails()` : dépense + payeur, commentaires et historique avec `JOIN`, sans requête dans une boucle | ⚠ J1-11 (Tsimbina) | Tomefy | P1 | 10 | | |
| J2-04 | Page `/expenses/@id:[0-9]+` : infos, part de chacun, commentaires, historique, bouton Supprimer seulement si autorisé, 404 si id inconnu | J2-01, J2-03 | Tomefy | P1 | 20 | | |
| J2-05 | Actions : ajouter un commentaire, valider ou contester (admin), chaque action écrite dans `expense_history` | J2-04 | Tomefy | P1 | 20 | | |
| J2-06 | Lien « Retour à la liste » qui restaure filtres et page | J2-04, ⚠ J1-17 (Tsimbina) | Tomefy | P2 | 5 | | |
| J2-07 | Correction de bugs sur ses fonctionnalités | J2-05 | Tomefy | P2 | 10 | | |
| J2-08 | Tableau de bord : 3 indicateurs (total, ma part, mon solde) pour un mois choisi, mêmes conditions SQL que la liste | J1-15, ⚠ J1-07 (Tomefy) | Tsimbina | P1 | 20 | | |
| J2-09 | Graphique en barres CSS par catégorie, alerte « dépenses à vérifier depuis plus de 3 jours », raccourcis, date et source des chiffres, route `/api/stats` protégée | J2-08 | Tsimbina | P2 | 20 | | |
| J2-10 | Profil : modifier le nom et le nombre de dépenses par page (enregistré en base), sans champ `role` | ⚠ J1-03 (Tomefy), J1-07 (Tomefy) | Tsimbina | P1 | 15 | | |
| J2-11 | Changement de mot de passe avec vérification de l'ancien | J2-10 | Tsimbina | P1 | 10 | | |
| J2-12 | Corbeille admin : liste, restaurer, supprimer définitivement (confirmation + transaction + `journal`) | ⚠ J2-01 (Tomefy) | Tsimbina | P1 | 20 | | |
| J2-13 | Vérification d'e-mail à l'inscription et au changement d'adresse : lien dans `mails.log`, l'ancienne adresse reste active avant validation | J2-10, ⚠ J2-02 (Tomefy) | Tsimbina | P2 | 25 | | |
| J2-14 | Test croisé : chacun attaque les écrans de l'autre avec le tableau « Couverture des besoins » (modifier la dépense d'autrui, POST sans CSRF, double clic) | ⚠ Tous : J2-07, J2-13 | Tous | P1 | 20 | | |
| J2-15 | `README.md` (installation, comptes de démo, limites connues) et répétition de la démo | J2-14 | Tous | P1 | 10 | | |
| J2-16 | Questions du jour : répondre ensemble | J2-15 | Tous | P1 | 10 | | |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tsimbina (J2-12) | `deleted_at` rempli par J2-01 | Tomefy | Faire J2-08 à J2-11 d'abord ; remplir `deleted_at` à la main pour tester |
| Tsimbina (J2-13) | Helper de jetons de J2-02 | Tomefy | Convenir des signatures `createToken()` et `consumeToken()` |
| Tous (J2-14) | Les deux parties poussées | Les deux | Relire le tableau « Couverture des besoins » |

**Fini quand** : depuis une base vide (`schema.sql` + `seed.php`), la démo passe sans erreur : mot de passe oublié, dépense commentée, supprimée, restaurée, total du tableau de bord identique au total de la liste pour le même mois (hors dépenses contestées).

**Questions**
1. Quand préférer la suppression logique à la suppression définitive, et quel est son coût sur les requêtes ?
2. Pourquoi stocker le hachage du jeton et pas le jeton lui-même ?
3. Pourquoi stocker un montant en centimes (`INTEGER`) et pas en `REAL` ?

---

## Bonus P3

À découper en tâches avant de commencer.

- Remboursements entre colocataires, et calcul « qui doit combien à qui ».
- Photo du ticket de caisse jointe à une dépense.
- Choix de la langue (français/anglais) dans le profil.
- Notifications des nouveaux commentaires, avec préférence pour les désactiver.
- Recherche en direct en JavaScript avec délai (debounce) de 300 ms.
- Authentification de l'API par JWT avec expiration, secret dans `config.php`.

## Récapitulatif du temps

| Jour | Tomefy théo. | Tomefy réel | Écart | Tsimbina théo. | Tsimbina réel | Écart |
|---|---|---|---|---|---|---|
| J1 | 145 | | | 140 | | |
| J2 | 150 | | | 150 | | |
| **Total** | 295 | | | 290 | | |

## Journal des dépassements

| ID | Dev | Temps passé | Ce qui bloquait | Ce qui a débloqué |
|---|---|---|---|---|
| | | | | |

## Pièges fréquents

| Symptôme | Cause probable |
|---|---|
| `could not find driver` | Extension `pdo_sqlite` absente : installer `php-pdo` (Fedora : `sudo dnf install php-pdo`) |
| `SQLSTATE[HY000] [14] unable to open database file` | Dossier `storage/` absent ou sans droit d'écriture, ou chemin du DSN faux |
| `SQLSTATE[HY000]: General error: 8 attempt to write a readonly database` | Fichier ou dossier `storage/` en lecture seule |
| `SQLSTATE[HY000]: General error: 1 no such table` | `schema.sql` non importé dans CE fichier `storage/database.sqlite` |
| `FOREIGN KEY constraint failed` | Insertion d'une clé étrangère inexistante : insérer d'abord la ligne parente |
| `ON DELETE CASCADE` sans effet | `PRAGMA foreign_keys = ON` oublié à la connexion |
| `near "LIMIT": syntax error` avec `PRAGMA` | `fetchRow()` ajoute `LIMIT 1` : utiliser `runQuery()` pour un `PRAGMA` |
| `database is locked` | Deux processus écrivent en même temps : fermer le shell `sqlite3` ouvert |
| `Class "App\controllers\..." not found` | Casse du namespace différente du dossier, ou `composer dump-autoload` oublié |
| `Cannot modify header information - headers already sent` | Sortie avant `session_start()` ou avant une redirection |
| `Template file not found` | `flight.views.path` incorrect |
| La page continue après `Flight::redirect` | `return;` manquant dans la route, `exit;` manquant dans un middleware |
| 404 sur toutes les routes | Serveur lancé sans `-t public` |
| `SQLSTATE[42000]` près de `LIMIT` | Valeurs de `LIMIT/OFFSET` passées en chaînes : les convertir avec `(int)` et les insérer dans le SQL |
| La session se vide à chaque page | `session_start()` absent de `public/index.php` |

## Couverture des besoins

| Besoin | Tâches | Pièges à vérifier au test croisé |
|---|---|---|
| 1. Authentification | J1-04, J1-05, J1-06, J2-02, J2-13 | mot de passe haché, expiration, erreur générique, limite, aucun secret dans git |
| 2. Autorisation | J1-07, J2-01, J2-04, J2-05, J2-12 | contrôle serveur, rôle lu en base, dépense d'autrui non modifiable, 2 rôles seulement |
| 3. Navigation | J1-02, J1-08, J1-09 | menu par rôle, retour possible, aucun lien mort, état dans l'URL |
| 4. Liste | J1-15, J1-16, J1-17 | pagination SQL, tri global, liste vide, filtres conservés |
| 5. Détail | J2-03 à J2-06 | id inexistant, pas de N+1, `password_hash` jamais affiché, URL partageable |
| 6. Formulaire | J1-18, J1-19 | validation serveur, message précis, pas de double envoi, saisie conservée |
| 7. Suppression | J2-01, J2-12 | confirmation, cascade, droit vérifié, restauration |
| 8. Tableau de bord | J2-08, J2-09 | 3 indicateurs, date et source, totaux cohérents |
| 9. Profil | J2-10, J2-11, J2-13 | ancien mot de passe exigé, rôle non modifiable, préférences en base |
| 10. Retour utilisateur | J1-09, J1-14, J1-16, J1-19 | pas d'erreur technique, texte en plus de la couleur, retour après chaque action |
