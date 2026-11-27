# Accounting software — Laravel 13 + MariaDB in Docker

Fresh Laravel 13 application (`src/`) served by nginx at **http://localhost:8020**.
phpMyAdmin is available at **http://localhost:8021**.

All containers use `restart: "no"`.

## Run

```sh
docker compose up -d --build
```

Migrations run automatically during setup; to re-run them manually:

```sh
docker compose exec app php artisan migrate
```

## Database

| Item     | Value       |
|----------|-------------|
| Host     | `db`        |
| Database | `db_accounting` |
| User     | `laravel`   |
| Password | `secret`    |
| Root     | `rootsecret`|

Log in to phpMyAdmin with either the `laravel` or `root` credentials above.

## Auth and permissions

- **Authentication:** Laravel Breeze (Blade stack) — login, registration, password reset, email verification, and profile pages.
- **Authorization:** `spatie/laravel-permission` v8 — database-backed roles and permissions.

Seed roles and permissions:

```sh
docker compose exec app php artisan db:seed
```

Seeded roles: `admin`, `accountant`, `manager`, `viewer`.  
Permission names are defined in `src/app/Support/Permissions.php`.

The default seeded user is `test@example.com` / `password` with the `viewer` role (**development only**). Promote a user to admin with:

```sh
docker compose exec app php artisan tinker
>>> App\Models\User::where('email', 'test@example.com')->first()->assignRole('admin');
```

Protect routes with the registered middleware aliases:

```php
Route::middleware(['auth', 'permission:view reports'])->group(function () {
    // ...
});
```

## Useful commands

```sh
docker compose ps                          # container status
docker compose logs -f app nginx           # follow app/web logs
docker compose exec app php artisan tinker # Laravel REPL
docker compose exec app composer require vendor/package
docker compose down                        # stop containers (data is kept)
docker compose down -v                     # stop containers and delete the DB volume
```

## Layout

- `src/` — Laravel application (bind-mounted into the containers)
- `docker/nginx/default.conf` — nginx site configuration
- `Dockerfile` — PHP 8.4-FPM with `pdo_mysql` and `bcmath`
- `docker-compose.yml` — app, nginx, MariaDB, phpMyAdmin
