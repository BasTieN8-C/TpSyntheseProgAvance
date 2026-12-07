# SGRDS v2 — Rapport de reprise (TP de synthèse CodeIgniter 4)

Toutes les modifications dans le code sont repérées par un commentaire `[v2]`
(`grep -rn "\[v2\]" app/` les liste).

## 1. Analyse de l'existant

### Présentation
Application CI4 4.6.3 + PostgreSQL. Deux rôles : **DE** (crée/modifie les DS, saisit les absents)
et **ENS** (programme, modifie ou annule le rattrapage d'un DS, ou indique qu'il n'y en a pas).
- Contrôleurs : `Auth`, `Profil`, `DS`, `Rattrapage`, `MailController`
- Modèles : `DsModel`, `RattrapageModel`, `StudentsModel`, `TeachersModel`, `AbsentModel`, `RessourceModel`, `SemestersModel`
- Vues : un layout `layouts/default.php` + vues par module ; schéma dans `BD/BD.sql`.

### Problèmes identifiés

| # | Gravité | Problème | Où |
|---|---|---|---|
| S1 | **Critique** | Le cookie « se souvenir de moi » contenait le **code enseignant en clair** : en forgeant `remember_code=<code du DE>` on se connectait en DE sans mot de passe | `Auth::login` |
| S2 | **Critique** | Mot de passe SMTP Gmail et identifiants BD écrits dans le code source | `Config/Email.php`, `Config/Database.php` |
| S3 | Élevée | Aucune protection CSRF ; actions modifiantes en **GET** (`ds/refuser`, `rattrapage/refuser`) | `Config/Filters.php`, `Routes.php` |
| S4 | Élevée | Aucun contrôle de propriété : n'importe quel enseignant peut modifier/annuler le rattrapage d'un autre ; les champs cachés `codeEnseignant`, `teacher`… venant du navigateur étaient utilisés | `Rattrapage::save/update/refuser` |
| S5 | Élevée | Nouveaux enseignants créés avec le mot de passe commun `changeme123`, affiché à l'écran | `Profil::store_teacher` |
| S6 | Moyenne | Pages `profil/gestion-ressources` sans contrôle de connexion | `Profil` |
| S7 | Moyenne | Pas de régénération de l'ID de session à la connexion (fixation de session) | `Auth` |
| S8 | Faible | Messages flash affichés sans `esc()` ; `alert('<?= addslashes(...) ?>')` | vues, layout |
| A1 | Architecture | Contrôle d'accès copié-collé dans **chaque méthode** via `new Auth()` ; `isConnected()` renvoie `true` quand on **n'est pas** connecté ; ces méthodes publiques étaient des actions de contrôleur | tous les contrôleurs |
| A2 | Architecture | `MailController` (un contrôleur) instancié dans d'autres contrôleurs comme une librairie ; il fait des `echo` qui polluent la réponse HTTP et affiche `printDebugger` | `MailController` |
| A3 | Architecture | Corps des mails (HTML) construits par concaténation dans les contrôleurs, données non échappées, code dupliqué 5 fois | `DS`, `Rattrapage` |
| A4 | Architecture | Le layout (vue) instancie `TeachersModel` et fait 2 requêtes SQL à chaque page | `layouts/default.php` |
| A5 | Architecture | `getRole()` appelé dans chaque constructeur (1 requête/page) pour stocker une clé de session jamais lue | `TeachersModel`, `DS`, `Rattrapage` |
| A6 | Architecture | Accès BD direct dans le contrôleur `Profil::updateRessources` | `Profil` |
| B1 | **Bug (perte de données)** | Modification d'un DS : toutes les absences sont supprimées puis seules celles de la **page affichée (10 étudiants)** sont recréées → les absents des autres pages disparaissent | `DS::update` |
| B2 | Bug | Création de rattrapage : seuls les 10 premiers absents (pagination) peuvent être convoqués | `Rattrapage::ajout/save` |
| B3 | Bug | Colonne `enseignant.photo` utilisée mais absente du schéma → l'upload de photo de profil plante | `BD.sql` |
| B4 | Bug | Salle limitée à 3 caractères exactement alors que les données sont `S101` → rattrapages existants non modifiables | `Rattrapage` |
| B5 | Bug | `Rattrapage::update` passe l'état à PREVU **avant** la validation ; en cas d'erreur la vue plante (`$students`/`$pager` absents) | `Rattrapage::update` |
| B6 | Bug | Mail de modification/annulation envoyé à **tous** les absents, même non convoqués ; mails envoyés avant l'enregistrement | `Rattrapage` |
| B7 | Bug | Plusieurs rattrapages possibles pour un même DS | `Rattrapage::ajout` |
| B8 | Bug | Annuler un rattrapage laissait le DS « PREVU » (re-forcé à chaque affichage de la liste) | `DsModel` |
| B9 | Bug | Message « 8 caractères » mais règle `min_length[6]` | `Profil::save_password` |
| B10 | Bug | Routes AJAX sans paramètre → `TypeError` (null passé à un `string`) → erreur 500 | `DS`, `Profil` |
| B11 | Code mort | `DS::validerRattrapage` : TODO vide qui affiche « Rattrapage validé » ; route `POST profil` en doublon | `DS`, `Routes` |
| P1 | Performance | États des DS/rattrapages recalculés par une boucle d'UPDATE (1 requête par ligne) à chaque affichage de liste | `DsModel`, `RattrapageModel` |
| F1 | Fonctionnel | Le sujet demande un **commentaire** quand il n'y a pas de rattrapage : non implémenté | — |
| F2 | Fonctionnel | Le sujet demande la consultation **par état ou par étudiant** (DE) : filtres absents | `ds/index` |

## 2. Réalisation

### Corrections
| Problème | Correction | Fichiers |
|---|---|---|
| A1, S6 | **Filtre CI4** `App\Filters\AuthFilter` (alias `auth`, arguments `auth:DE` / `auth:ENS`) appliqué par **groupes de routes**. Les contrôleurs ne contiennent plus aucun test d'accès. Le filtre mémorise la page demandée pour y revenir après connexion. | `app/Filters/AuthFilter.php`, `Config/Filters.php`, `Config/Routes.php` |
| S1 | Jeton aléatoire 256 bits dans le cookie, **hash SHA-256 en BD** (`enseignant.remember_token`), cookie posé via la `Response` CI4 (HttpOnly), invalidé à la déconnexion | `Auth.php`, migration |
| S2 | Secrets retirés de `Config/*.php`, lus depuis `.env` (`email.SMTPPass`, `database.default.*`) ; modèle dans `env` ; `.gitignore` | `Config/Email.php`, `Config/Database.php`, `.env`, `env` |
| S3 | Filtre `csrf` global + `secureheaders` ; `ds/refuser` et `rattrapage/refuser` en **POST** (formulaires) | `Config/Filters.php`, `Routes.php`, vues |
| S4 | Vérification que le DS appartient à l'enseignant connecté (`ownsDs`) ; champs cachés ignorés, données prises du DS en BD | `Rattrapage.php`, `DS.php`, `rattrapage/ajout.php` |
| S5 | Mot de passe aléatoire + **lien de définition du mot de passe** envoyé par mail (48 h), réutilise le mécanisme « mot de passe oublié » | `Profil::store_teacher` |
| S7 | `session()->regenerate()` à la connexion | `Auth.php` |
| S8 | Messages flash centralisés dans le layout et échappés ; `alert()` supprimée | `layouts/default.php`, vues |
| A2, A3 | `MailController` supprimé → **librairie** `App\Libraries\Mailer` exposée en **service** `service('mailer')` (même principe que le TP8) ; corps des mails en **vues** `app/Views/emails/*` avec `esc()` ; échecs journalisés au lieu d'`echo` | `Libraries/Mailer.php`, `Config/Services.php`, `Views/emails/` |
| A4, A5 | Nom/prénom/photo mis en session à la connexion (et à la mise à jour du profil) ; `getRole()` supprimé | layout, `Auth`, `Profil`, `TeachersModel` |
| A6 | `TeachersModel::setResourcesForTeacher()` en **transaction** + filtrage des codes de ressources valides | `TeachersModel`, `Profil` |
| B1 | Formulaire de modification sur tous les étudiants du semestre + **transaction** | `DS::modifier/update` |
| B2 | `StudentsModel::getAbsentStudentsByDs()` (non paginé) utilisé pour les formulaires/traitements de rattrapage | `StudentsModel`, `Rattrapage` |
| B3 | **Migration CI4** ajoutant `enseignant.photo` | `Database/Migrations/…_SgrdsV2.php` |
| B4–B6 | Règles de validation communes (`RULES`), salle 2–10 caractères ; état modifié après validation ; redirection `withInput()` ; mails après commit et uniquement aux convoqués ; `mail_envoye` renseigné | `Rattrapage.php` |
| B7, B8 | `DsModel::hasActiveRattrapage()` ; annulation → DS repasse « EN ATTENTE » | `DsModel`, `Rattrapage` |
| B9, B10, B11 | 8 caractères partout ; cast `(string)` des paramètres GET ; code mort supprimé | `Profil`, `Auth`, `DS`, `Routes` |
| P1 | `DsModel::refreshEtats()` : 2 `UPDATE` ensemblistes ; `RattrapageModel::updateEtatByDate()` : 1 `UPDATE` (et n'écrase plus un rattrapage annulé) | modèles |
| — | Fuseau horaire `Europe/Paris` | `Config/App.php` |

### Nouvelles fonctionnalités
1. **Pas de rattrapage + commentaire** (demandé par le sujet) : sur le détail d'un DS, l'enseignant responsable peut indiquer « Pas de rattrapage » avec un commentaire (≤ 500 car.), affiché ensuite avec l'état du DS. Colonne `ds.commentaire`.
2. **Consultation par état et par étudiant** (demandé par le sujet) : filtres « État » et « Étudiant (nom ou n°) » sur la liste des DS.
3. **Export CSV** de la liste des DS (avec les filtres courants, compatible Excel).
4. **Création d'enseignant par lien d'activation** envoyé par mail.
5. Les boutons d'action n'apparaissent que pour l'enseignant concerné et seulement si l'action est possible (DS en attente, rattrapage non annulé).

### Choix techniques / organisation
- Mécanismes CI4 utilisés : **Filtres** (auth, csrf, secureheaders), **groupes de routes**, **Services**, **Librairie**, **Migrations**, **transactions** du Query Builder, **validation** avec `redirect()->back()->withInput()` + `validation_show_error()`, **Response::setCookie/download**, **fichier .env**.
- MVC : contrôleurs = orchestration ; requêtes SQL dans les modèles ; HTML (pages et mails) dans les vues ; services transverses (mail) dans `Libraries`.

## 3. Checklist fonctionnelle

| Fonctionnalité | Statut |
|---|---|
| Connexion / déconnexion / mot de passe oublié | Opérationnelle, **améliorée** (session régénérée, message neutre) |
| Se souvenir de moi | **Corrigée** (faille critique) |
| Profil : modification, photo, mot de passe | **Corrigée** (photo plantait, longueur mdp) |
| DE : création d'enseignant | **Améliorée** (lien d'activation) |
| Gestion des ressources de l'enseignant | **Corrigée** (accès non contrôlé, CSRF, transaction) |
| DE : création / modification de DS + absents/justifiés | **Corrigée** (perte d'absences, transaction) |
| Liste des DS : filtres semestre/ressource/enseignant/dates | Opérationnelle |
| Liste des DS : filtres état / étudiant | **Ajoutée** |
| Export CSV des DS | **Ajoutée** |
| ENS : programmer un rattrapage (date, heure, type, salle, durée, convoqués) | **Corrigée** (pagination, propriétaire, doublons) |
| ENS : modifier / annuler un rattrapage | **Corrigée** (validation, mails, propriétaire, POST) |
| ENS : pas de rattrapage + commentaire | **Ajoutée** |
| Notifications mail (enseignant, étudiants) | **Améliorée** (service + vues, erreurs journalisées) |
| Tests automatisés PHPUnit | **Non implémenté** (PHPUnit non installé, pas de `vendor/`) |
| Limitation des tentatives de connexion (brute force) | Reste à faire |
| Le DE peut-il annuler un rattrapage ? | Non prévu (seul l'enseignant responsable) |

### Tests réalisés
- `php -l` sur tous les fichiers de `app/` : OK.
- `php spark routes` : chaque route protégée a bien les filtres `auth` / `auth:DE` / `auth:ENS` et `csrf`.
- Avec `php spark serve` (sans BD) :
  - `GET /ds`, `GET /rattrapage/ajouter/3` non connecté → 302 vers `/connecter` avec message ;
  - `POST /connecter` sans jeton CSRF → 403 ;
  - `GET /rattrapage/refuser/1` (ancienne URL) → 404 ; `POST` sans jeton → 403 ;
  - `/auth/isConnected` → 404 ; en-têtes `X-Frame-Options` et `X-Content-Type-Options` présents.
- Rendu des vues modifiées avec des données factices : OK, contenus utilisateur échappés.
- **À faire avec la base** : parcours complet DE (créer DS avec absents sur plusieurs pages, le modifier) puis ENS (programmer, modifier, annuler, « pas de rattrapage »), export CSV, cookie « se souvenir de moi ».

## 4. Manuel d'installation et d'utilisation

### Prérequis
PHP ≥ 8.1 avec `intl`, `mbstring`, `pgsql` ; PostgreSQL.

### Installation
```bash
cp env .env                       # puis renseigner database.default.* et email.SMTPPass
psql -h <hôte> -U <user> -d <base> -f BD/BD.sql
psql -h <hôte> -U <user> -d <base> -f BD/initData.sql
php spark migrate                  # ajoute photo, remember_token, commentaire
php spark serve                    # http://localhost:8080
```
Attention : `BD/BD.sql` supprime les tables `ressource`, `semestre`, `etudiant`… existantes : utiliser une base (ou un schéma) dédiée.

### Utilisation
- **Directeur des études** : onglet *DS* → « + Ajouter un DS » (semestre, ressource, enseignant, date, type, durée, cocher les absents et les absences justifiées). Filtrer la liste par état ou par étudiant, exporter en CSV. *Profil* → créer un enseignant (il reçoit un mail pour définir son mot de passe).
- **Enseignant** : onglet *DS* → ouvrir un de ses DS « EN ATTENTE » → « Programmer le rattrapage » (date, heure, salle, type, durée, étudiants convoqués) ou « Pas de rattrapage » avec commentaire. Onglet *Rattrapage* → détail → modifier ou annuler. *Profil* → gérer ses ressources.
