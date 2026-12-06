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

## Questions à trancher avant de commencer

Valeur retenue par défaut. À modifier avant de coder si vous n'êtes pas d'accord.

| Sujet | Valeur retenue |
|---|---|
| Arrondi de la part | Calcul en centimes : `intdiv(total, nombre de membres)`. Le reste (moins d'un centime par membre) n'est pas réparti. |
| Compte dont l'e-mail n'est pas vérifié | Il peut se connecter et saisir des dépenses. L'adresse est affichée « non vérifiée » dans le profil. |
| Dépense supprimée encore visible ? | Non : absente de la liste, du détail (404) et des totaux. Visible seulement dans la corbeille de l'`admin`. |
| Dépense contestée | Visible dans la liste avec un badge. Exclue des totaux. |
| Modification d'une dépense | Non prévue : on supprime et on recrée. À proposer en tâche P3 si le temps le permet. |
| Membre qui s'inscrit en cours de mois | Le nombre de membres est celui du jour où l'on affiche. La part de tout le mois est recalculée. |
| Premier administrateur | Créé par `seed.php`. Pas d'écran de gestion des membres. |
| Suppression d'un compte | Non prévue. |

## Suivi du temps : règles

- **Théo.** = temps estimé en minutes, déjà rempli. **Réel** = à remplir juste après la tâche. **✔** = `✔` quand la tâche est finie.
- Lancer un minuteur à chaque tâche.
- **Règle du 1,5 ×** : si une tâche atteint 1,5 × son temps théorique (et au moins 15 min), on s'arrête, on écrit dans le journal des dépassements, on redécoupe (`J1-07F2`). Un dépassement n'est pas une faute, c'est une information pour mieux estimer.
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

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R1-01 | Le site démarre et la page `/` répond. Chacun recrée sa base et les données de démo avec `schema.sql` et `seed.php`. | P1 | J1-01, J1-10, J1-11, J1-12, J1-13 |
| R1-02 | Une adresse e-mail correspond à un seul compte. Le mot de passe fait au moins 8 caractères. | P1 | J1-04 |
| R1-03 | Toute inscription crée un membre (`user`). Personne ne choisit son rôle. | P1 | J1-04S, J1-04F |
| R1-04 | Le message d'erreur de connexion ne dit pas si l'e-mail existe. | P1 | J1-05F |
| R1-05 | Après 5 échecs de connexion, le compte est bloqué 15 minutes. | P2 | J1-06 |
| R1-06 | La session expire après 30 minutes d'inactivité. | P1 | J1-05F |
| R1-07 | Sans connexion, aucune dépense n'est visible. Les pages d'administration sont réservées à l'`admin`. | P1 | J1-07 |
| R1-08 | Tout POST exige un jeton CSRF valide. | P1 | J1-03F |
| R1-09 | Tout membre voit toutes les dépenses de la colocation. | P1 | J1-15S, J1-16F |
| R1-10 | Le payeur d'une dépense est la personne connectée qui la saisit. | P1 | J1-19F |
| R1-11 | Le montant est supérieur à 0. La date n'est pas dans le futur. | P1 | J1-19F, J1-19A |
| R1-12 | Une nouvelle dépense a le statut « à vérifier » et la catégorie « courses » par défaut. | P1 | J1-11S, J1-18A, J1-19S |
| R1-13 | Les totaux excluent les dépenses contestées et supprimées. | P1 | J1-15S, J1-16F |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E1-01 | Layout commun, messages flash | P1 | J1-02, J1-14 |
| E1-02 | Inscription et connexion | P1 | J1-04A, J1-05A |
| E1-03 | Accueil, menu, fil d'Ariane | P1 | J1-08 |
| E1-04 | Pages 403, 404 et 500 | P1 | J1-07A, J1-09 |
| E1-05 | Liste avec filtres, tri et pagination | P1 | J1-16A, J1-17 |
| E1-06 | Formulaire d'ajout d'une dépense | P1 | J1-18, J1-19A |

### Réalisation

**À apprendre** : routes, groupes, middlewares, `Flight::render` avec layout, `Flight::request()`, `SimplePdo`, sessions PHP. Lire les 3 fichiers de `docs/` au fil des tâches.

**Légende « Dépend de »** : `—` aucune dépendance, `J1-03F` sa propre tâche, `⚠ J1-11S` tâche d'un coéquipier. Lettre de l'ID : `S` = SQL, `F` = Fonction, `A` = Affichage (sans lettre : pas de type). Fichiers : `+` à créer, `~` à modifier. Ordre de travail : SQL, puis Fonction, puis Affichage.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J1-01F | Installation | Fonction | composer, autoload PSR-4 `App\`, `index.php`, `routes.php`, git, page `/` répond | — | Tomefy | P1 | 15 | | ✔ | + composer.json · + public/index.php · + app/config/routes.php · + .gitignore |
| J1-02F | Layout | Fonction | Helper `view()` qui injecte le contenu dans le layout | J1-01F | Tomefy | P1 | 5 | | ✔ | + app/helpers.php · ~ composer.json |
| J1-02A | Layout | Affichage | `layout.php` et `style.css` minimal | J1-02F | Tomefy | P1 | 10 | | ✔ | + app/views/layout.php · + public/style.css |
| J1-03F | CSRF | Fonction | `CsrfMiddleware` + `csrf_field()`, appliqué à tous les POST | J1-02F | Tomefy | P1 | 15 | | ✔ | + app/middlewares/CsrfMiddleware.php · ~ app/helpers.php · ~ public/index.php |
| J1-04S | Inscription | SQL | `UserModel` : `findByEmail`, `create` (rôle `user` fixé) | ⚠ J1-11S, ⚠ J1-12F | Tomefy | P1 | 5 | | | + app/models/UserModel.php |
| J1-04F | Inscription | Fonction | Validation serveur, `password_hash`, e-mail unique, route GET/POST | J1-03F, J1-04S | Tomefy | P1 | 10 | | | + app/controllers/AuthController.php · ~ app/config/routes.php |
| J1-04A | Inscription | Affichage | Formulaire d'inscription, erreurs par champ | J1-02A, J1-04F | Tomefy | P1 | 5 | | | + app/views/auth/register.php |
| J1-05F | Connexion | Fonction | Login/logout : `password_verify`, `session_regenerate_id`, message générique, session 30 min | J1-04F | Tomefy | P1 | 10 | | | ~ app/controllers/AuthController.php · ~ public/index.php · ~ app/config/routes.php |
| J1-05A | Connexion | Affichage | Formulaire de connexion, bouton Déconnexion | J1-05F | Tomefy | P1 | 5 | | | + app/views/auth/login.php |
| J1-06S | Limite de tentatives | SQL | `UserModel` : incrémenter `failed_attempts`, poser `locked_until`, remettre à 0 | J1-05F | Tomefy | P2 | 5 | | | ~ app/models/UserModel.php |
| J1-06F | Limite de tentatives | Fonction | 5 échecs bloquent 15 min, même message d'erreur | J1-06S | Tomefy | P2 | 10 | | | ~ app/controllers/AuthController.php |
| J1-07F | Autorisation | Fonction | `AuthMiddleware` et `AdminMiddleware` sur des groupes de routes, rôle relu en base | J1-05F | Tomefy | P1 | 15 | | | + app/middlewares/AuthMiddleware.php · + app/middlewares/AdminMiddleware.php · ~ app/config/routes.php |
| J1-07A | Autorisation | Affichage | Page 403 | J1-07F | Tomefy | P1 | 5 | | | + app/views/errors/403.php |
| J1-08F | Navigation | Fonction | `HomeController`, variable `$breadcrumb`, route `/` | J1-07F | Tomefy | P1 | 4 | | | + app/controllers/HomeController.php · ~ app/config/routes.php |
| J1-08A | Navigation | Affichage | Menu selon le rôle, lien actif, fil d'Ariane, page d'accueil | J1-08F, J1-02A | Tomefy | P1 | 6 | | | + app/views/partials/menu.php · + app/views/partials/breadcrumb.php · + app/views/home/index.php · ~ app/views/layout.php · ~ public/style.css |
| J1-09F | Pages d'erreur | Fonction | `Flight::map('notFound')` et `Flight::map('error')`, détail dans le log | J1-02F | Tomefy | P1 | 5 | | | ~ public/index.php |
| J1-09A | Pages d'erreur | Affichage | Pages 404 et 500 sans détail technique | J1-09F, J1-02A | Tomefy | P1 | 5 | | | + app/views/errors/404.php · + app/views/errors/500.php |
| J1-10S | Base SQLite | SQL | Vérifier `php -m`, créer `storage/database.sqlite` vide | — | Tsimbina | P1 | 5 | | | + storage/database.sqlite (local, non commité) |
| J1-11S | Schéma | SQL | `schema.sql` : 6 tables, `CHECK`, clés étrangères, index, import | J1-10S | Tsimbina | P1 | 20 | | | + sql/schema.sql |
| J1-12F | Configuration | Fonction | `config.php` (DSN) et `Flight::register('db', SimplePdo)` avec `PRAGMA foreign_keys = ON` | J1-10S, ⚠ J1-01F | Tsimbina | P1 | 5 | | | + app/config/config.php · ~ public/index.php |
| J1-13S | Seed | SQL | `seed.php` : 1 admin, 2 membres, 30 dépenses sur 3 mois | J1-11S, J1-12F | Tsimbina | P1 | 10 | | | + sql/seed.php |
| J1-14F | Messages flash | Fonction | Helper `flash()` (visible jusqu'à la page suivante) | ⚠ J1-02F | Tsimbina | P1 | 5 | | | ~ app/helpers.php |
| J1-14A | Messages flash | Affichage | Partial avec icône et texte | J1-14F, ⚠ J1-02A | Tsimbina | P1 | 5 | | | + app/views/partials/flash.php · ~ app/views/layout.php |
| J1-15S | Recherche des dépenses | SQL | `ExpenseModel::search()` : recherche, filtres, tri en liste blanche, `LIMIT/OFFSET`, `deleted_at IS NULL` | J1-13S | Tsimbina | P1 | 20 | | | + app/models/ExpenseModel.php |
| J1-16F | Liste | Fonction | `ExpenseController::index`, total filtré, route `/expenses` | J1-15S, ⚠ J1-02F | Tsimbina | P1 | 4 | | | + app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J1-16A | Liste | Affichage | Tableau, badges avec texte, message « Aucune dépense » | J1-16F, ⚠ J1-02A | Tsimbina | P1 | 6 | | | + app/views/expenses/index.php · ~ public/style.css |
| J1-17F | Filtres, tri, pagination | Fonction | Lecture des paramètres GET, listes blanches, calcul des pages | J1-16F | Tsimbina | P1 | 8 | | | ~ app/controllers/ExpenseController.php |
| J1-17A | Filtres, tri, pagination | Affichage | Barre de filtres, tri par colonne, pagination qui conserve l'URL | J1-16A, J1-17F | Tsimbina | P1 | 12 | | | + app/views/partials/filters.php · + app/views/partials/pagination.php · ~ app/views/expenses/index.php · ~ public/style.css |
| J1-18F | Ajout d'une dépense | Fonction | `ExpenseController::create` et route GET | J1-16F, ⚠ J1-02F | Tsimbina | P1 | 3 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J1-18A | Ajout d'une dépense | Affichage | Formulaire : champs typés, date du jour, Annuler et Enregistrer | J1-18F, ⚠ J1-02A | Tsimbina | P1 | 7 | | | + app/views/expenses/create.php |
| J1-19S | Création | SQL | `ExpenseModel::insert` | J1-15S | Tsimbina | P1 | 4 | | | ~ app/models/ExpenseModel.php |
| J1-19F | Création | Fonction | POST : validation (montant > 0, date non future), payeur pris dans la session, redirection | J1-19S, J1-18F, J1-14F, ⚠ J1-03F, ⚠ J1-05F | Tsimbina | P1 | 10 | | | ~ app/controllers/ExpenseController.php |
| J1-19A | Création | Affichage | Message par champ, saisie conservée, bouton « Envoi… » | J1-19F, J1-18A | Tsimbina | P1 | 6 | | | ~ app/views/expenses/create.php · ~ public/style.css |
| J1-20 | Questions du jour | — | Répondre ensemble | J1-09A, J1-19A | Tous | P1 | 10 | | | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 10 | 59 |
| Fonction | 89 | 35 |
| Affichage | 36 | 36 |
| — | 10 | 10 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tomefy (J1-04S) | Table `users` (J1-11S) et `Flight::db()` (J1-12F) | Tsimbina | Écrire `UserModel` sans l'exécuter |
| Tsimbina (J1-12F) | J1-01F poussé : autoload et `index.php` | Tomefy | Finir `schema.sql` |
| Tsimbina (J1-14F, J1-16F, J1-18F) | Helper `view()` (J1-02F) | Tomefy | Écrire le contrôleur sans le rendu |
| Tsimbina (J1-14A, J1-16A, J1-18A) | `layout.php` (J1-02A) | Tomefy | Vue HTML seule |
| Tsimbina (J1-19F) | `csrf_field()` (J1-03F) et `$_SESSION['user_id']` (J1-05F) | Tomefy | Faux `$_SESSION['user_id']` temporaire |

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

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R2-01 | Part = total du mois / nombre de membres. Solde = ce que j'ai payé moins ma part. | P1 | J2-08, J2-04A |
| R2-02 | Tout membre peut commenter. Seul l'`admin` valide ou conteste. | P1 | J2-05 |
| R2-03 | Seuls le payeur et l'`admin` peuvent supprimer une dépense, après confirmation. | P1 | J2-01 |
| R2-04 | Une dépense supprimée va à la corbeille. Seul l'`admin` la restaure ou l'efface définitivement. | P1 | J2-12 |
| R2-05 | La suppression définitive efface aussi les commentaires et l'historique. La trace reste dans `journal`. | P1 | J1-11S, J2-12S |
| R2-06 | Chaque commentaire, changement de statut et suppression est tracé avec son auteur et sa date. | P1 | J2-01S, J2-05 |
| R2-07 | Une dépense « à vérifier » depuis plus de 3 jours déclenche une alerte. | P2 | J2-09 |
| R2-08 | Un lien de réinitialisation est valable 1 heure et une seule fois. | P1 | J2-02 |
| R2-09 | Le changement de mot de passe exige l'ancien. Le rôle n'est pas modifiable depuis le profil. | P1 | J2-10F, J2-11 |
| R2-10 | Une nouvelle adresse e-mail ne remplace l'ancienne qu'après validation du lien. | P2 | J2-13 |
| R2-11 | Un identifiant de dépense inconnu affiche la page 404. | P1 | J2-03S, J2-04F |
| R2-12 | Le retour à la liste restaure les filtres et la page. | P2 | J2-06A |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E2-01 | Confirmation de suppression | P1 | J2-01A |
| E2-02 | Mot de passe oublié et nouveau mot de passe | P1 | J2-02A |
| E2-03 | Détail d'une dépense avec commentaires et historique | P1 | J2-04A, J2-05A |
| E2-04 | Tableau de bord | P1 | J2-08, J2-09 |
| E2-05 | Profil, mot de passe, e-mail | P1 | J2-10, J2-11A, J2-13 |
| E2-06 | Corbeille admin | P1 | J2-12A |

### Réalisation

**À apprendre** : `JOIN` et problème N+1, suppression logique, transactions, agrégats SQL (`SUM`, `GROUP BY`), `Flight::json`, jetons à usage unique. Rappel : middlewares, `SimplePdo`, flash.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J2-01S | Suppression | SQL | `ExpenseModel::softDelete`, `JournalModel::add` | J1-07F, ⚠ J1-15S | Tomefy | P1 | 6 | | | ~ app/models/ExpenseModel.php · + app/models/JournalModel.php |
| J2-01F | Suppression | Fonction | Confirmation, POST, contrôle payeur ou admin, routes | J2-01S, ⚠ J1-16F | Tomefy | P1 | 10 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-01A | Suppression | Affichage | Page de confirmation | J2-01F | Tomefy | P1 | 4 | | | + app/views/expenses/delete.php |
| J2-02S | Mot de passe oublié | SQL | `TokenModel` : créer (hash), trouver valide, consommer | J1-05F | Tomefy | P1 | 7 | | | + app/models/TokenModel.php |
| J2-02F | Mot de passe oublié | Fonction | Demande, expiration 1 h, usage unique, lien dans `mails.log`, même réponse si e-mail inconnu | J2-02S | Tomefy | P1 | 10 | | | + app/controllers/PasswordController.php · ~ app/helpers.php · ~ app/config/routes.php |
| J2-02A | Mot de passe oublié | Affichage | Formulaires « oublié » et « nouveau mot de passe », lien sur la page de connexion | J2-02F, J1-05A | Tomefy | P1 | 8 | | | + app/views/auth/forgot.php · + app/views/auth/reset.php · ~ app/views/auth/login.php |
| J2-03S | Détail | SQL | `ExpenseModel::findWithDetails()` : `JOIN`, sans requête dans une boucle | ⚠ J1-15S | Tomefy | P1 | 10 | | | ~ app/models/ExpenseModel.php |
| J2-04F | Détail | Fonction | `ExpenseController::show`, 404 si id inconnu, droit d'afficher Supprimer, route | J2-01F, J2-03S | Tomefy | P1 | 8 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-04A | Détail | Affichage | Infos, part de chacun, commentaires, historique | J2-04F, J1-02A | Tomefy | P1 | 12 | | | + app/views/expenses/show.php · ~ public/style.css |
| J2-05S | Commentaires et statut | SQL | `CommentModel::add`, `HistoryModel::add`, changement de statut | J2-04F | Tomefy | P1 | 6 | | | + app/models/CommentModel.php · + app/models/HistoryModel.php · ~ app/models/ExpenseModel.php |
| J2-05F | Commentaires et statut | Fonction | Ajouter un commentaire, valider ou contester (admin), écrire l'historique | J2-05S | Tomefy | P1 | 8 | | | + app/controllers/CommentController.php · ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-05A | Commentaires et statut | Affichage | Formulaire de commentaire, boutons Valider et Contester | J2-04A, J2-05F | Tomefy | P1 | 6 | | | ~ app/views/expenses/show.php |
| J2-06A | Retour à la liste | Affichage | Lien « Retour à la liste » qui restaure filtres et page | J2-04A, ⚠ J1-17A | Tomefy | P2 | 5 | | | ~ app/views/expenses/index.php · ~ app/views/expenses/show.php |
| J2-07 | Correction de bugs | — | Correction de bugs sur ses fonctionnalités | J2-05A | Tomefy | P2 | 10 | | | selon les bugs |
| J2-08S | Tableau de bord | SQL | Total du mois, ma part, mon solde (mêmes conditions que la liste) | J1-15S | Tsimbina | P1 | 8 | | | ~ app/models/ExpenseModel.php |
| J2-08F | Tableau de bord | Fonction | `DashboardController::index`, choix du mois, route | J2-08S, ⚠ J1-07F | Tsimbina | P1 | 6 | | | + app/controllers/DashboardController.php · ~ app/config/routes.php |
| J2-08A | Tableau de bord | Affichage | 3 indicateurs avec date et source | J2-08F | Tsimbina | P1 | 6 | | | + app/views/dashboard/index.php |
| J2-09S | Graphique et alerte | SQL | Total par catégorie, nombre de dépenses « à vérifier » depuis plus de 3 jours | J2-08S | Tsimbina | P2 | 6 | | | ~ app/models/ExpenseModel.php |
| J2-09F | Graphique et alerte | Fonction | Route `/api/stats` protégée (`Flight::json`) | J2-09S, J2-08F | Tsimbina | P2 | 6 | | | ~ app/controllers/DashboardController.php · ~ app/config/routes.php |
| J2-09A | Graphique et alerte | Affichage | Barres CSS par catégorie, alerte, raccourcis | J2-08A, J2-09F, ⚠ J1-02A | Tsimbina | P2 | 8 | | | ~ app/views/dashboard/index.php · ~ public/style.css |
| J2-10S | Profil | SQL | `UserModel::updateProfile` (nom, `per_page`) | ⚠ J1-07F | Tsimbina | P1 | 4 | | | ~ app/models/UserModel.php |
| J2-10F | Profil | Fonction | `ProfileController`, validation, aucun champ `role`, route | J2-10S, ⚠ J1-03F | Tsimbina | P1 | 6 | | | + app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-10A | Profil | Affichage | Formulaire de profil, lien dans le menu | J2-10F, ⚠ J1-08A | Tsimbina | P1 | 5 | | | + app/views/profile/index.php · ~ app/views/partials/menu.php |
| J2-11S | Mot de passe (profil) | SQL | `UserModel::updatePassword` | J2-10S | Tsimbina | P1 | 3 | | | ~ app/models/UserModel.php |
| J2-11F | Mot de passe (profil) | Fonction | Vérification de l'ancien mot de passe, route | J2-11S, J2-10F | Tsimbina | P1 | 5 | | | ~ app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-11A | Mot de passe (profil) | Affichage | Formulaire de changement de mot de passe | J2-11F, J2-10A | Tsimbina | P1 | 2 | | | ~ app/views/profile/index.php |
| J2-12S | Corbeille | SQL | Lister, restaurer, supprimer définitivement (transaction + `journal`) | ⚠ J2-01S | Tsimbina | P1 | 8 | | | ~ app/models/ExpenseModel.php · ~ app/models/JournalModel.php |
| J2-12F | Corbeille | Fonction | `TrashController` : restaurer, supprimer, confirmation, routes admin | J2-12S, ⚠ J2-01F | Tsimbina | P1 | 7 | | | + app/controllers/TrashController.php · ~ app/config/routes.php |
| J2-12A | Corbeille | Affichage | Page de la corbeille, lien dans le menu admin | J2-12F, ⚠ J1-08A | Tsimbina | P1 | 5 | | | + app/views/admin/trash.php · ~ app/views/partials/menu.php |
| J2-13S | Vérification d'e-mail | SQL | Jeton `verify`, `new_email`, confirmation de l'adresse | J2-10S, ⚠ J2-02S | Tsimbina | P2 | 8 | | | ~ app/models/TokenModel.php · ~ app/models/UserModel.php |
| J2-13F | Vérification d'e-mail | Fonction | Lien à l'inscription et au changement d'adresse, `VerifyController`, ancienne adresse active avant validation | J2-13S, ⚠ J2-02F, J2-10F | Tsimbina | P2 | 12 | | | ~ app/controllers/AuthController.php · + app/controllers/VerifyController.php · ~ app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-13A | Vérification d'e-mail | Affichage | Champ « nouvelle adresse », message « en attente de validation » | J2-13F, J2-10A | Tsimbina | P2 | 5 | | | ~ app/views/profile/index.php |
| J2-14 | Test croisé | — | Attaquer les écrans de l'autre avec le tableau « Couverture des besoins » | J2-07, J2-13A | Tous | P1 | 20 | | | aucun |
| J2-15 | README et démo | — | `README.md` et répétition de la démo | J2-14 | Tous | P1 | 10 | | | + README.md |
| J2-16 | Questions du jour | — | Répondre ensemble | J2-15 | Tous | P1 | 10 | | | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 29 | 37 |
| Fonction | 36 | 42 |
| Affichage | 35 | 31 |
| — | 50 | 40 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tomefy (J2-01S, J2-03S) | `ExpenseModel.php` (J1-15S) | Tsimbina | Écrire les méthodes dans un fichier à part, à copier ensuite |
| Tomefy (J2-01F) | `ExpenseController.php` (J1-16F) | Tsimbina | Écrire les actions dans un fichier à part, à copier ensuite |
| Tsimbina (J2-09A) | `style.css` (J1-02A) | Tomefy | Déjà livré le jour 1 |
| Tomefy (J2-06A) | Filtres de la liste (J1-17A) | Tsimbina | Lien sans paramètres |
| Tsimbina (J2-08F, J2-10S) | Middlewares (J1-07F) | Tomefy | Route sans protection, ajoutée après |
| Tsimbina (J2-10F) | `CsrfMiddleware` (J1-03F) | Tomefy | Déjà appliqué à tous les POST |
| Tsimbina (J2-10A, J2-12A) | `menu.php` (J1-08A) | Tomefy | Lien posé à la main dans la page |
| Tsimbina (J2-12S, J2-12F) | `softDelete` (J2-01S) et routes (J2-01F) | Tomefy | Faire J2-08 à J2-11 d'abord ; remplir `deleted_at` à la main pour tester |
| Tsimbina (J2-13S, J2-13F) | `TokenModel` (J2-02S) et helper de jetons (J2-02F) | Tomefy | Convenir des signatures `createToken()` et `consumeToken()` |
| Tous (J2-14) | Les deux parties poussées | Les deux | Relire le tableau « Couverture des besoins » |

**Fini quand** : depuis une base vide (`schema.sql` + `seed.php`), la démo passe sans erreur : mot de passe oublié, dépense commentée, supprimée, restaurée, total du tableau de bord identique au total de la liste pour le même mois (hors dépenses contestées).

**Questions**
1. Quand préférer la suppression logique à la suppression définitive, et quel est son coût sur les requêtes ?
2. Pourquoi stocker le hachage du jeton et pas le jeton lui-même ?
3. Pourquoi stocker un montant en centimes (`INTEGER`) et pas en `REAL` ?

---

## Fichiers touchés par plusieurs développeurs

| Fichier | Qui y touche | Tâches |
|---|---|---|
| `app/config/routes.php` | Tomefy, Tsimbina | J1-01F, J1-04F, J1-05F, J1-07F, J1-08F, J1-16F, J1-18F, J2-01F, J2-02F, J2-04F, J2-05F, J2-08F, J2-09F, J2-10F, J2-11F, J2-12F, J2-13F |
| `app/controllers/AuthController.php` | Tomefy, Tsimbina | J1-04F, J1-05F, J1-06F, J2-13F |
| `app/controllers/ExpenseController.php` | Tomefy, Tsimbina | J1-16F, J1-17F, J1-18F, J1-19F, J2-01F, J2-04F, J2-05F |
| `app/helpers.php` | Tomefy, Tsimbina | J1-02F, J1-03F, J1-14F, J2-02F |
| `app/models/ExpenseModel.php` | Tomefy, Tsimbina | J1-15S, J1-19S, J2-01S, J2-03S, J2-05S, J2-08S, J2-09S, J2-12S |
| `app/models/JournalModel.php` | Tomefy, Tsimbina | J2-01S, J2-12S |
| `app/models/TokenModel.php` | Tomefy, Tsimbina | J2-02S, J2-13S |
| `app/models/UserModel.php` | Tomefy, Tsimbina | J1-04S, J1-06S, J2-10S, J2-11S, J2-13S |
| `app/views/expenses/index.php` | Tomefy, Tsimbina | J1-16A, J1-17A, J2-06A |
| `app/views/layout.php` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-14A |
| `app/views/partials/menu.php` | Tomefy, Tsimbina | J1-08A, J2-10A, J2-12A |
| `public/index.php` | Tomefy, Tsimbina | J1-01F, J1-03F, J1-05F, J1-09F, J1-12F |
| `public/style.css` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-16A, J1-17A, J1-19A, J2-04A, J2-09A |

## CRUD par entité

| Entité | Création | Lecture | Modification | Suppression |
|---|---|---|---|---|
| Dépense | J1-18, J1-19 | J1-15, J1-16, J2-04 | non prévu : supprimer puis recréer (voir « Questions à trancher ») | J2-01, J2-12 |
| Commentaire | J2-05 | J2-04 | non prévu : un commentaire ne se modifie pas | non prévu : effacé avec sa dépense |
| Compte | J1-04 | J2-10 | J2-10, J2-11, J2-13 | non prévu : pas de suppression de compte |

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
| 5. Détail | J2-03, J2-04, J2-05, J2-06 | id inexistant, pas de N+1, `password_hash` jamais affiché, URL partageable |
| 6. Formulaire | J1-18, J1-19 | validation serveur, message précis, pas de double envoi, saisie conservée |
| 7. Suppression | J2-01, J2-12 | confirmation, cascade, droit vérifié, restauration |
| 8. Tableau de bord | J2-08, J2-09 | 3 indicateurs, date et source, totaux cohérents |
| 9. Profil | J2-10, J2-11, J2-13 | ancien mot de passe exigé, rôle non modifiable, préférences en base |
| 10. Retour utilisateur | J1-09, J1-14, J1-16, J1-19 | pas d'erreur technique, texte en plus de la couleur, retour après chaque action |
