# API REST de Gestion de Stock Multi-Magasins

API REST développée avec **Laravel 12** et **SQLite** pour gérer les stocks d'une entreprise multi-magasins : magasins, vendeurs, articles, approvisionnements, ventes, transferts inter-magasins, alertes de stock bas et historique complet des mouvements.

---

## Fonctionnalités

- **Gestion des magasins** : création, consultation, liste paginée/filtrée, modification et suppression (protégée si le magasin possède des vendeurs, du stock actif ou un historique).
- **Gestion des vendeurs** : création avec affectation à un magasin, liste filtrable, modification, activation et désactivation.
- **Gestion des articles** : création (prix stocké en centimes de dollar US), consultation, liste filtrable par nom/SKU, modification et suppression protégée.
- **Opérations métier transactionnelles** :
  - **Approvisionnement (`supply`)** : entrée de stock (`in`), mise à jour du stock et du seuil d'alerte optionnel.
  - **Vente (`sale`)** : sortie de stock (`out`) réservée à un vendeur actif rattaché au magasin concerné, refusée si le stock disponible est insuffisant.
  - **Transfert (`transfer`)** : débit du magasin source (`out`) et crédit du magasin destinataire (`in`) au sein d'une même opération atomique.
- **Alertes de stock bas** : seuil individuel par article et par magasin, avec endpoint dédié listant les stocks sous leur seuil.
- **Traçabilité et historique** : chaque opération possède un UUID et génère des mouvements horodatés (`stock_after` enregistré après chaque mouvement).

---

## Technologies utilisées

- **PHP** 8.4+ (compatible PHP 8.2+ pour exécution locale)
- **Laravel** 12
- **SQLite** (avec mode de transaction `IMMEDIATE` et `busy_timeout`)
- **PHPUnit** 11 pour les tests automatisés

---

## Prérequis

- PHP 8.4 ou supérieur (extensions `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `json`)
- Composer 2.x

---

## Installation et configuration

### 1. Cloner le projet et installer les dépendances

```bash
git clone <url-du-depot>
cd exercice_evaluate
composer install
```

### 2. Configurer l'environnement

Copier le fichier `.env.example` vers `.env` puis générer la clé d'application :

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configuration SQLite

Vérifier dans `.env` que la connexion SQLite est active :

```dotenv
DB_CONNECTION=sqlite
DB_FOREIGN_KEYS=true
DB_BUSY_TIMEOUT=5000
DB_JOURNAL_MODE=WAL
```

Créer le fichier de base de données SQLite s'il n'existe pas encore :

```bash
touch database/database.sqlite
```

*(Sous Windows PowerShell : `New-Item -ItemType File -Path database/database.sqlite -Force`)*

### 4. Exécuter les migrations et charger les données de démonstration

```bash
php artisan migrate:fresh --seed
```

Le seeder crée :
- **3 magasins** (`MAG-PAR`, `MAG-LOK`, `MAG-MAL`)
- **6 vendeurs** (dont 1 inactif à Lokossa)
- **6 articles** (prix en centimes USD)
- **18 lignes de stock initiales** avec seuils d'alerte individuels (incluant des stocks sous le seuil et un stock vide à Malanville) ainsi que l'opération d'approvisionnement initiale.

### 5. Démarrer le serveur

```bash
php artisan serve
```

L'API est accessible sur `http://127.0.0.1:8000/api`.

---

## Exécution des tests

```bash
php artisan test
```

*(Les tests utilisent SQLite en mémoire `:memory:` configuré dans `phpunit.xml` et couvrent les CRUD, les validations, les refus métier, l'atomicité des transferts, les alertes de stock bas, l'historique et la concurrence.)*

---

## Endpoints disponibles

### Santé
- `GET /api/health` — Vérifie que l'API répond.

### Magasins
- `GET /api/stores` — Liste paginée (`search`, `code`, `per_page`)
- `POST /api/stores` — Créer un magasin
- `GET /api/stores/{store}` — Consulter un magasin
- `PUT/PATCH /api/stores/{store}` — Modifier un magasin
- `DELETE /api/stores/{store}` — Supprimer un magasin (si aucune dépendance active)

### Vendeurs
- `GET /api/sellers` — Liste paginée (`search`, `store_id`, `is_active`, `per_page`)
- `POST /api/sellers` — Créer un vendeur
- `GET /api/sellers/{seller}` — Consulter un vendeur
- `PUT/PATCH /api/sellers/{seller}` — Modifier un vendeur
- `PATCH /api/sellers/{seller}/activate` — Activer un vendeur
- `PATCH /api/sellers/{seller}/deactivate` — Désactiver un vendeur

### Articles
- `GET /api/articles` — Liste paginée (`search`, `sku`, `per_page`)
- `POST /api/articles` — Créer un article
- `GET /api/articles/{article}` — Consulter un article
- `PUT/PATCH /api/articles/{article}` — Modifier un article
- `DELETE /api/articles/{article}` — Supprimer un article (si aucune dépendance active)

### Stocks
- `GET /api/stocks` — Liste paginée des stocks (`store_id`, `article_id`, `search`, `per_page`)
- `GET /api/stocks/low-stock` — Liste paginée des stocks sous leur seuil d'alerte (`quantity < low_stock_threshold`)
- `GET /api/stores/{store}/stocks` — Stocks d'un magasin
- `GET /api/stores/{store}/articles/{article}/stock` — Stock d'un article dans un magasin
- `GET /api/articles/{article}/stocks` — Stocks d'un article dans tous les magasins

### Opérations & Historique
- `POST /api/stock-operations/supply` — Enregistrer un approvisionnement
- `POST /api/stock-operations/sale` — Enregistrer une vente
- `POST /api/stock-operations/transfer` — Enregistrer un transfert entre deux magasins
- `GET /api/stock-operations` — Liste paginée des opérations (`type`, `store_id`, `seller_id`, `article_id`, `from`, `to`, `per_page`)
- `GET /api/stock-operations/{stockOperation}` — Détail d'une opération (UUID) et ses mouvements
- `GET /api/stock-movements` — Liste paginée des mouvements (`store_id`, `article_id`, `type`, `from`, `to`, `per_page`)
- `GET /api/stores/{store}/articles/{article}/movements` — Historique paginé d'un article dans un magasin

---

## Exemples de requêtes et réponses JSON

### Enregistrer une vente (`POST /api/stock-operations/sale`)

Requête :
```json
{
  "store_id": 1,
  "article_id": 1,
  "seller_id": 1,
  "quantity": 2,
  "reason": "Vente comptoir"
}
```

Réponse (`201 Created`) :
```json
{
  "data": {
    "id": "01a260e9-40cb-78dd-a062-d54509f9fdf7",
    "type": "sale",
    "seller_id": 1,
    "reason": "Vente comptoir",
    "seller": {
      "id": 1,
      "store_id": 1,
      "first_name": "Camille",
      "last_name": "Laurent",
      "email": "camille.laurent@exemple.fr",
      "is_active": true
    },
    "movements": [
      {
        "id": 18,
        "operation_id": "01a260e9-40cb-78dd-a062-d54509f9fdf7",
        "store_id": 1,
        "article_id": 1,
        "type": "out",
        "quantity": 2,
        "stock_after": 23
      }
    ],
    "created_at": "2026-12-10T18:20:00+00:00"
  }
}
```

### Refus métier (`422 Unprocessable Entity`)

```json
{
  "message": "Stock insuffisant pour cet article dans ce magasin."
}
```

---

## Utilisation de la collection API (Postman)

Les fichiers sont disponibles dans le dossier `postman/` :
- `postman/stock-api.postman_collection.json`
- `postman/stock-api.postman_environment.json`

### Procédure :
1. Réinitialiser la base avec les données de démonstration :
   ```bash
   php artisan migrate:fresh --seed
   ```
2. Démarrer le serveur :
   ```bash
   php artisan serve
   ```
3. Importer la collection et l'environnement dans Postman, sélectionner l'environnement **API Gestion de Stock - Local**, puis lancer le **Collection Runner** sur les requêtes `1a` à `9` dans l'ordre.
   - Les requêtes `1a`, `1b`, `1c` enregistrent automatiquement `created_store_id`, `created_article_id` et `created_seller_id` dans les variables de collection.
   - Les scénarios `5`, `6` et `8` démontrent les cas de refus attendus (`422`).

---

## Mes choix

- **Transactions SQLite en mode `IMMEDIATE` + mises à jour SQL atomiques** : SQLite ne gère pas les verrous de ligne (`SELECT ... FOR UPDATE`). Pour éviter toute perte de mise à jour ou stock négatif en cas d'opérations concurrentes, la connexion SQLite utilise `transaction_mode = IMMEDIATE` avec `busy_timeout = 5000` et `WAL`, combinés à des mises à jour conditionnelles atomiques (`WHERE quantity >= ?` lors des débits et `quantity + ?` lors des crédits) dans `StockService`.
- **Séparation stricte des couches** : validation des entrées et filtres dans des `FormRequest` dédiés, logique transactionnelle isolée dans `App\Services\StockService`, présentation homogène via `JsonResource`, et gestion centralisée des erreurs API dans `bootstrap/app.php`.
- **Prix en centimes entiers (`unsignedInteger`)** : évite les imprécisions liées aux nombres flottants.
- **Seuil d'alerte porté par la table `stocks`** : permet de définir un seuil propre à chaque couple `(store_id, article_id)`. La règle d'alerte retenue est `quantity < low_stock_threshold` (« inférieur au seuil d'alerte »).
- **Suppression protégée des magasins et articles** : la suppression est autorisée uniquement s'il n'existe ni vendeur rattaché, ni stock positif, ni historique de mouvements, afin de préserver l'intégrité de l'audit.

## Limites

- **Authentification non implémentée** : conformément au périmètre choisi, les endpoints ne sont pas protégés par Sanctum/JWT ; l'identité du vendeur est transmise via `seller_id` lors des ventes.
- **Concurrence multi-processus sous SQLite** : bien que sécurisée par `IMMEDIATE` + `WAL` + décrémentation atomique, SQLite reste limité à un seul écrivain simultané ; en cas de forte montée en charge multi-nœuds, une migration vers PostgreSQL ou MySQL serait recommandée.
- **Gestion des devises et remises** : les prix sont stockés en centimes USD sans gestion multi-devises ni lignes de panier multi-articles dans une même vente.
