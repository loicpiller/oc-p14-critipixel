<img src="assets/images/logo.png" alt="CritiPixel" width="200" />

# CritiPixel

## Pré-requis
* PHP >= 8.2
* Composer
* Extension PHP Xdebug
* Symfony (binaire)

## Installation

### Composer
Dans un premier temps, installer les dépendances :
```bash
composer install
```

### Docker (optionnel)
Si vous souhaitez utiliser Docker Compose, il vous suffit de lancer la commande suivante :
```bash
docker compose up -d --build
```

Le conteneur `php` fournit PHP, Composer et le binaire Symfony. Aucune installation locale de PHP n'est nécessaire :
```bash
docker compose exec php composer install
docker compose restart php
```

Les autres commandes de ce fichier s'exécutent en les préfixant par `docker compose exec php`. Exemple :
```bash
docker compose exec php symfony console doctrine:fixtures:load -n --purge-with-truncate
```

Pour les tests, utiliser `php` directement, car `symfony php` force l'environnement `dev` quand le serveur tourne :
```bash
docker compose exec php php bin/phpunit
```

Le site est accessible sur http://localhost:8000, sans lancer `symfony serve`.

## Configuration

### Base de données
Actuellement, le fichier `.env` est configuré pour la base de données PostgreSQL mise en place dans `docker-compose.yml`.
Cependant, vous pouvez créer un fichier `.env.local` si nécessaire pour configurer l'accès à la base de données.
Exemple :
```dotenv
DATABASE_URL=mysql://root:Password123!@host:3306/criti-pixel
```

### PHP (optionnel)
Vous pouvez surcharger la configuration PHP en créant un fichier `php.local.ini`.

De même pour la version de PHP que vous pouvez spécifier dans un fichier `.php-version`.

## Usage

### Base de données

#### Supprimer la base de données
```bash
symfony console doctrine:database:drop --force --if-exists
```

#### Créer la base de données
```bash
symfony console doctrine:database:create
```

#### Exécuter les migrations
```bash
symfony console doctrine:migrations:migrate -n
```

#### Charger les fixtures
```bash
symfony console doctrine:fixtures:load -n --purge-with-truncate
```

*Note : Vous pouvez exécuter ces commandes avec l'option `--env=test` pour les exécuter dans l'environnement de test.*

### SASS

#### Compiler les fichiers SASS
```bash
symfony console sass:build
```
*Note : le fichier `.symfony.local.yaml` est configuré pour surveiller les fichiers SASS et les compiler automatiquement quand vous lancez le serveur web de Symfony.*

### Tests
```bash
symfony php bin/phpunit
```

*Note : Charger les fixtures dans l'environnement de test avant la première exécution, puis après chaque modification des fixtures ou des migrations :*
```bash
composer db-test
```

DamaDoctrineTestBundle annule les écritures en base après chaque test, il est donc inutile de recharger les fixtures entre deux exécutions.

#### Tests unitaires
Ils ne nécessitent ni base de données ni fixtures :
```bash
symfony php bin/phpunit tests/Unit
```

### Qualité du code

#### PHPStan
Analyse statique au niveau 9, avec les extensions Symfony, Doctrine et PHPUnit :
```bash
composer phpstan
```

*Note : PHPStan lit le conteneur compilé de l'environnement `dev`. S'il est absent ou périmé, le régénérer avec `symfony console cache:warmup`.*

#### PHP_CodeSniffer
Vérification du standard de code Symfony, puis correction automatique :
```bash
composer phpcs
composer phpcbf
```

### Intégration continue
Le workflow GitHub Actions `.github/workflows/ci.yml` s'exécute à chaque push sur `main` ou `develop` et sur chaque pull request :
* **Quality** : PHP_CodeSniffer et PHPStan
* **Tests** : PHPUnit, avec une base de données PostgreSQL et les fixtures de test

### Serveur web
```bash
symfony serve
```