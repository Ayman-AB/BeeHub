# BeeHub API — Authentification, employés et calendrier

## Installation
```bash
composer create-project laravel/laravel beehub-api
cd beehub-api
php artisan install:api          # installe Sanctum + routes/api.php + migration des tokens
```
1. Supprimer `database/migrations/0001_01_01_000000_create_users_table.php`
2. Copier le contenu de ce dossier dans le projet (en écrasant `bootstrap/app.php`)
3. `.env` : configurer `DB_*` (MySQL ou PostgreSQL), puis `SESSION_DRIVER=file` et `CACHE_STORE=file`
4. `php artisan migrate --seed`
5. `php artisan serve`

Comptes de test (mot de passe `password123`) : admin@beehub.ma, samir@beehub.ma, fournisseur@beehub.ma

## Routes
| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | /api/auth/login | public | 200 `{jeton, role}` / 401 identifiants invalides |
| POST | /api/auth/logout | connecté | révoque le jeton |
| GET | /api/auth/me | connecté | utilisateur courant + rôle |
| GET | /api/employes?search= | ADMIN | liste paginée |
| POST | /api/employes | ADMIN | crée compte + fiche (201) |
| GET | /api/employes/{id} | ADMIN | détail |
| PUT | /api/employes/{id} | ADMIN | modifie (password/actif optionnels) |
| DELETE | /api/employes/{id} | ADMIN | supprime (204) |
| GET | /api/employes/me | EMPLOYE | ses propres infos |
| GET | /api/evenements?from=YYYY-MM-DD&to=YYYY-MM-DD | ADMIN, EMPLOYE | événements et jours fériés qui chevauchent la période |
| GET | /api/evenements/{id} | ADMIN, EMPLOYE | détail d’un événement ou jour férié |
| POST | /api/evenements | ADMIN | ajoute un événement ou jour férié |
| PUT/PATCH | /api/evenements/{id} | ADMIN | modifie une entrée du calendrier |
| DELETE | /api/evenements/{id} | ADMIN | supprime une entrée du calendrier |
| POST | /api/demandes-conge | EMPLOYE | soumet une demande de congé |
| GET | /api/demandes-conge | EMPLOYE | liste ses propres demandes |
| GET | /api/demandes-conge | ADMIN | liste les demandes de tous les employés |
| PATCH | /api/demandes-conge/{id} | ADMIN | accepte (`ACCEPTEE`) ou refuse (`REFUSEE`) une demande en attente |

Header sur les routes protégées : `Authorization: Bearer <jeton>`

Les jours fériés marocains sont saisis manuellement par un administrateur. Les dates de début et de fin sont inclusives, et les entrées sont visibles dans le calendrier des administrateurs et des employés.

Pour créer une entrée, `titre`, `type`, `date_debut` et `date_fin` sont obligatoires. La description est facultative. Les dates utilisent le format `YYYY-MM-DD`; les erreurs de titre et de date sont renvoyées avec un message explicite en français.

Pour créer une fiche employé, `nom`, `prenom`, `email`, `password`, `matricule`, `poste`, `telephone` et `date_embauche` sont obligatoires. Les erreurs de validation sont renvoyées avec un message explicite en français.

Une demande de congé requiert `date_debut`, `date_fin` et `motif`. La fin ne peut pas précéder le début; toute nouvelle demande reçoit automatiquement le statut `EN_ATTENTE`. Les employés consultent uniquement leurs propres demandes, tandis que les administrateurs voient la liste complète.

Seul un administrateur peut décider d’une demande. Une demande déjà acceptée ou refusée ne peut plus être modifiée (409).

## Test rapide
```bash
curl -X POST localhost:8000/api/auth/login -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"email":"admin@beehub.ma","password":"password123"}'

curl localhost:8000/api/employes -H "Accept: application/json" -H "Authorization: Bearer <jeton>"
```
