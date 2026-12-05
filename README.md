# CinéTech

Application Symfony de catalogue de films : fiches films, avis utilisateurs, accès administrateur
et liste de favoris personnelle (« Watchlist / À voir plus tard »).

**Stack :** Symfony 8.1 · PHP ≥ 8.4 · Doctrine ORM 3 · Twig 3 · SecurityBundle · PHPUnit 13.

---

## 1. Prérequis

| Outil | Version / Remarque |
| --- | --- |
| **PHP CLI** | **≥ 8.4** (testé avec 8.5) avec les extensions `ctype`, `iconv` et `pdo_sqlite` |
| **Composer** | 2.x |
| **Serveur web** | [Symfony CLI](https://symfony.com/download) (`symfony`) recommandé, ou tout serveur PHP (`php -S`) |
| **Base de données** | **SQLite** (aucun serveur à installer — dialecte des migrations du dépôt, voir §3) |

Vérification rapide :

```bash
php -v
composer --version
php -m | findstr /I "pdo_sqlite"   # Windows PowerShell : php -m | Select-String pdo_sqlite
```

---

## 2. Récupérer le projet et installer les dépendances

```bash
git clone https://github.com/lotfichabane50-crypto/cinetech-tma.git
cd cinetech-tma
composer install
```

---

## 3. Configurer la base de données (`.env.local`)

Le dépôt fournit `DATABASE_URL="postgresql://..."` en valeur par défaut dans `.env`.
Pour un démarrage **zéro configuration**, utilisez **SQLite** en surchargeant la variable dans un fichier
local non versionné.

> **⚠️ Dialecte des migrations.** Les migrations Doctrine versionnées dans `migrations/` sont écrites en
> **dialecte SQLite** (`AUTOINCREMENT`, `CLOB`, `INTEGER PRIMARY KEY`). Il faut donc **conserver SQLite**
> dans `.env.local` **et** `.env.test.local` : un `DATABASE_URL` PostgreSQL/MySQL ferait échouer
> `php bin/console doctrine:migrations:migrate`.
>
> **Clé d'application.** Définissez aussi une valeur pour **`APP_SECRET`** dans `.env.local`
> (chaîne aléatoire, utilisée pour les jetons CSRF et les sessions).

### 3.1 Environnement de développement — `.env.local`

Créez un fichier `.env.local` à la racine :

```dotenv
# .env.local
APP_SECRET="changez-moi-par-une-chaine-aleatoire"
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"
```

### 3.2 Environnement de test — `.env.test.local`

Symfony n'utilise **pas** `.env.local` lorsque `APP_ENV=test`. Créez donc un second fichier
`.env.test.local` à la racine :

```dotenv
# .env.test.local
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_test.db"
```

> **PostgreSQL/MySQL** : non compatibles avec les migrations SQLite du dépôt telles quelles.
> Changer de SGBD nécessiterait de régénérer les migrations (`php bin/console make:migration`).

---

## 4. Créer la base, jouer les migrations et charger les fixtures

### 4.1 Environnement de développement

```bash
# Crée le fichier SQLite (si absent) et applique toutes les migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Charge les fixtures (catégories, films, avis, comptes de test)
php bin/console doctrine:fixtures:load --no-interaction
```

> **SQLite** : le fichier de base (`var/data_dev.db`) est **créé automatiquement** par la commande
> de migration. La commande `php bin/console doctrine:database:create` ne s'applique qu'à
> PostgreSQL/MySQL (non supportée par SQLite).

### 4.2 Environnement de test

```bash
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/console doctrine:fixtures:load --env=test --no-interaction
```

---

## 5. Lancer l'application

```bash
symfony serve -d        # http://localhost:8000
# ou, sans la Symfony CLI :
php -S localhost:8000 -t public
```

### Comptes de test

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| `ROLE_ADMIN` | `admin@cinetech.fr` | `admin1234` |
| `ROLE_USER` | `user@cinetech.fr` | `user1234` |

---

## 6. Lancer les tests

```bash
php bin/phpunit
```

Résultat attendu :

```text
PHPUnit 13.4.7 by Sebastian Bergmann and contributors.

................................                                  32 / 32 (100%)

OK (32 tests, 61 assertions)
```

---

## 7. Audit de sécurité des dépendances (optionnel)

```bash
composer audit
```

Résultat attendu : `No security vulnerability advisories found.`
