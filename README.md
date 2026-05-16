# Task Management - Laravel API

Laravel 10+ service for the Task & Project Management System. Owns authentication (Sanctum),
projects, tasks, and member status updates.

## Requirements

- PHP 8.2+
- Composer 2.x
- MySQL 8.0+

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Sanctum

Sanctum is wired in via `config/sanctum.php`. The personal access tokens migration
ships with this project at `database/migrations/2024_01_01_000000_create_personal_access_tokens_table.php`.

## Testing

Run the Laravel test runner after dependencies are installed:

```bash
php artisan test
```

## Notes on this skeleton

This skeleton was scaffolded manually because `composer create-project` was not available
in the environment that initialized the project. Run `composer install` once on a machine
with Composer to materialize `vendor/`. The directory layout matches the standard Laravel 10
template; deviation is limited to the inclusion of `giorgiosironi/eris` in `require-dev`
as required by the spec.
