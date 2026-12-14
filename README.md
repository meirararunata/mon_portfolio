# Mon Portfolio

Site portfolio développé avec Symfony.
## Technologies

- PHP / Symfony
- Twig
- Doctrine ORM
- Docker Compose
- PHPUnit

## Prérequis

- PHP et Composer
- Docker et Docker Compose

## Installation

```bash
git clone https://github.com/meirararunata/mon_portfolio.git
cd mon_portfolio
composer install
cp .env .env.local
symfony server:start
```

Le site est ensuite accessible sur http://localhost:8000.

## Tests

```bash
php bin/phpunit
```

## Structure du projet

- `src/` : code PHP (contrôleurs, entités, formulaires)
- `templates/` : vues Twig
- `translations/` : fichiers de traduction
- `assets/` : JavaScript et CSS
- `migrations/` : migrations de base de données
- `config/` : configuration de Symfony

## Auteur

Manal Ferdaouii