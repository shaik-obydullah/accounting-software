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
