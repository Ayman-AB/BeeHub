# BeeHub API

API REST Laravel 13 pour la gestion interne BeeHub (employés, congés, événements, produits, stocks, commandes client).

---

## Installation

### Prérequis

- PHP 8.3+
- Composer 2+
- Node.js 20+ (optionnel, pour le front)

> Le projet utilise **SQLite** par défaut. Aucune installation de MySQL ou PostgreSQL n'est nécessaire.

### Étapes

```bash
# 1. Cloner le dépôt
git clone <url> && cd beehub-api

# 2. Installer les dépendances PHP
composer install

# 3. Copier et configurer l'environnement
cp .env.example .env
php artisan key:generate

# 4. Créer la base SQLite et exécuter les migrations
touch database/database.sqlite
php artisan migrate --seed

# 5. Lancer le serveur de développement
php artisan serve
```

L'API est disponible sur `http://localhost:8000/api`.

---

## Tests

```bash
php artisan test
# ou directement :
php vendor/bin/phpunit
```

---

## Authentification

L'API utilise **Laravel Sanctum** (jetons Bearer). Les jetons expirent après 8 heures.

| Rôle        | Valeur enum  |
|-------------|--------------|
| Admin        | `ADMIN`      |
| Employé      | `EMPLOYE`    |
| Fournisseur  | `FOURNISSEUR`|

```
POST /api/auth/login    { email, password }  → { token, role, ... }
POST /api/auth/logout
GET  /api/auth/me
```

---

## Routes

### Authentification

| Méthode | Route              | Rôles    | Description              |
|---------|--------------------|----------|--------------------------|
| POST    | /api/auth/login    | Public   | Connexion                |
| POST    | /api/auth/logout   | Tous     | Déconnexion              |
| GET     | /api/auth/me       | Tous     | Profil connecté          |

### Catalogue (public)

| Méthode | Route          | Rôles  | Description               |
|---------|----------------|--------|---------------------------|
| GET     | /api/catalogue | Public | Produits actifs           |

### Employés

| Méthode | Route                   | Rôles         | Description              |
|---------|-------------------------|---------------|--------------------------|
| GET     | /api/employes           | ADMIN         | Liste paginée            |
| POST    | /api/employes           | ADMIN         | Créer un employé         |
| GET     | /api/employes/{id}      | ADMIN         | Détail                   |
| PUT     | /api/employes/{id}      | ADMIN         | Modifier                 |
| DELETE  | /api/employes/{id}      | ADMIN         | Supprimer                |
| GET     | /api/employes/me        | EMPLOYE       | Ses propres infos        |

### Événements

| Méthode | Route                    | Rôles              | Description      |
|---------|--------------------------|--------------------|------------------|
| GET     | /api/evenements          | ADMIN, EMPLOYE     | Liste            |
| POST    | /api/evenements          | ADMIN              | Créer            |
| GET     | /api/evenements/{id}     | ADMIN, EMPLOYE     | Détail           |
| PUT     | /api/evenements/{id}     | ADMIN              | Modifier         |
| DELETE  | /api/evenements/{id}     | ADMIN              | Supprimer        |

### Demandes de congé

| Méthode | Route                          | Rôles          | Description           |
|---------|--------------------------------|----------------|-----------------------|
| GET     | /api/demandes-conge            | ADMIN, EMPLOYE | Liste                 |
| POST    | /api/demandes-conge            | EMPLOYE        | Soumettre             |
| PATCH   | /api/demandes-conge/{id}       | ADMIN          | Accepter / Refuser    |

### Produits (admin)

| Méthode | Route                | Rôles         | Description              |
|---------|----------------------|---------------|--------------------------|
| GET     | /api/produits        | ADMIN, EMPLOYE| Liste des produits actifs|
| POST    | /api/produits        | ADMIN         | Créer un produit         |
| DELETE  | /api/produits/{id}   | ADMIN         | Archiver (soft delete)   |

### Stocks

| Méthode | Route                | Rôles              | Description              |
|---------|----------------------|--------------------|--------------------------|
| GET     | /api/stocks          | ADMIN, FOURNISSEUR | Consulter les stocks     |
| PATCH   | /api/stocks/{id}     | ADMIN              | Mettre à jour le stock   |

### Commandes client

| Méthode | Route                                  | Rôles          | Description                    |
|---------|----------------------------------------|----------------|--------------------------------|
| GET     | /api/commandes-client                  | ADMIN, EMPLOYE | Liste paginée + compteurs      |
| POST    | /api/commandes-client                  | ADMIN, EMPLOYE | Créer une commande             |
| GET     | /api/commandes-client/{id}             | ADMIN, EMPLOYE | Détail                         |
| PATCH   | /api/commandes-client/{id}/statut      | ADMIN          | Changer le statut              |

#### Statuts et transitions autorisées

```
EN_ATTENTE → CONFIRMEE → LIVREE
EN_ATTENTE → ANNULEE
CONFIRMEE  → ANNULEE
```

LIVREE et ANNULEE sont des **états finaux** : toute tentative de transition depuis ces états retourne `409 Conflict`.

**Règles de stock :**
- La décrémentation du stock se fait à la **création** de la commande.
- Le passage à **ANNULEE** réintègre les quantités de chaque ligne dans le stock.
- Le passage à CONFIRMEE ou LIVREE ne modifie pas le stock (déjà retiré à la création).
- La réintégration et le changement de statut s'exécutent dans la même transaction.
- Une commande ANNULEE ne peut plus changer de statut (409) — la réintégration ne peut donc jamais s'exécuter deux fois.

---

## Licence

MIT
