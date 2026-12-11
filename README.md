# BeeHub API — Tâche 1 (BD + Auth) & Tâche 2 (Employés)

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

Header sur les routes protégées : `Authorization: Bearer <jeton>`

## Test rapide
```bash
curl -X POST localhost:8000/api/auth/login -H "Accept: application/json" \
  -H "Content-Type: application/json" -d '{"email":"admin@beehub.ma","password":"password123"}'

curl localhost:8000/api/employes -H "Accept: application/json" -H "Authorization: Bearer <jeton>"
```
