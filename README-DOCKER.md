# Docker Deployment

## Project analysis

- **Framework/runtime:** Laravel Framework 13.44.1 is locked in `composer.lock`; `composer.json` requires PHP `^8.3`. The locked Symfony ErrorHandler 8.2.0 requires PHP `>=8.4.1`, so the image uses PHP 8.5, which satisfies both constraints.
- **PHP extensions:** The locked dependencies require PDO, `pdo_mysql`, `mbstring`, `fileinfo`, `dom`, and XML support, along with PHP's core `ctype`, `filter`, `hash`, `openssl`, `session`, `tokenizer`, and JSON support. The runtime also enables OPcache and PCNTL. The application uses Symfony Process to invoke FFmpeg for image/video compression.
- **Database and state:** `.env.example` selects MySQL. The application defaults to database-backed sessions, cache, and queue; migrations define the required tables.
- **Queue and scheduler:** A database queue worker is included. `routes/console.php` defines no scheduled tasks, so no scheduler container is added.
- **Redis:** Redis configuration exists, but no current default uses Redis and no Redis client dependency is installed. No Redis service is included.
- **Frontend:** Vite 8, Tailwind CSS 4, and the Laravel Vite plugin build assets with Node.js. There is no npm lockfile, so the image installs from `package.json` using the repository's `ignore-scripts` setting.
- **Storage and web server:** Laravel writes uploads and logs beneath `storage`; uploads are persisted in a named volume shared with Nginx. The repo has Apache `.htaccess`, but no existing Nginx configuration.
- **Environment/cache/logging:** `.env.example` supplies the Laravel environment keys. Docker uses a separate, ignored `.env.docker` file so an existing local `.env` is not overwritten. Docker defaults to production mode, database-backed sessions/cache/queues, and stderr logging.
- **Application health:** `bootstrap/app.php` already registers Laravel's `/up` health endpoint; no application route or business logic change is needed.

## Architecture

Compose runs:

- **Nginx** as an unprivileged web server, publishing host port `8081` to container port `8080`.
- **PHP-FPM** with the application's runtime dependencies, compiled PHP extensions, OPcache, and FFmpeg.
- **MySQL 8.4** with persistent database storage and an authenticated SQL health check.
- **A one-shot migration service** that waits for MySQL readiness and completes before PHP-FPM starts.
- **A database queue worker** that starts after the app is healthy.

Nginx and PHP-FPM communicate over the Compose bridge network. MySQL and PHP-FPM ports are not published to the host. A named volume persists Laravel uploads/logs; another persists MySQL data. No Redis or scheduler service is needed by the current application configuration.

## Prerequisites and first startup

Prerequisites: Docker Engine and the Docker Compose v2 plugin.

1. Copy the Docker environment template without replacing an existing project `.env`:

   ```sh
   cp .env.docker.example .env.docker
   ```

2. Set `APP_KEY` to a new Laravel key (`base64:` followed by the output of `openssl rand -base64 32`). Set strong, unique values for `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`, and set `MYSQL_PASSWORD` to the same value as `DB_PASSWORD`. Set a strong `ADMIN_PASSWORD` before seeding the initial administrator.
3. Build and start the application:

   ```sh
   docker compose up -d --build
   ```

   On a VPS, set `APP_URL` in `.env.docker` to `http://<VPS-IP>:8081` before startup. Compose waits for MySQL to accept authenticated SQL, runs outstanding migrations, and then starts the app and web server.
4. Open <http://localhost:8081> locally, or `http://<VPS-IP>:8081` from another machine. The initial database is migrated but **not seeded**. To create the administrator and default roles/permissions, first ensure `ADMIN_PASSWORD` is set, then run:

   ```sh
   docker compose exec app php artisan db:seed --force
   ```

Do not use the example credentials as production secrets. The existing root `.env` is deliberately left alone; Compose reads `.env.docker`.

## Health checks and verification

```sh
docker compose ps
curl -i http://localhost:8081/up
```

The PHP-FPM health check requests its configured FastCGI ping endpoint. Nginx's health check requests `/up` through PHP-FPM. MySQL's health check connects as the configured application database user and runs `SELECT 1`. Compose dependencies wait for database readiness and migration completion before starting dependent services.

## Useful commands

```sh
docker compose logs -f
docker compose logs -f app nginx db queue
docker compose restart
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan storage:link
docker compose exec app sh -lc 'test -w storage && test -w bootstrap/cache'
docker compose down
```

Application logs go to container stderr and can be inspected with `docker compose logs`. `docker compose down` stops and removes the containers but preserves named volumes.

**Destructive cleanup:** `docker compose down -v` also deletes the named `mysql-data` and `laravel-storage` volumes. This permanently deletes the Compose database and uploaded files unless they have been backed up.

## Troubleshooting

- **Compose reports a missing env file:** Copy `.env.docker.example` to `.env.docker` and populate the required keys.
- **Laravel reports a missing application key:** Set `APP_KEY` in `.env.docker`, then recreate the app containers with `docker compose up -d`.
- **MySQL does not become healthy:** Check `docker compose logs db`; confirm `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, and `MYSQL_ROOT_PASSWORD` are non-empty and that `DB_PASSWORD` matches `MYSQL_PASSWORD`.
- **Migrations fail:** Inspect `docker compose logs migrate`. Correct the DB settings and retry with `docker compose up -d`.
- **Uploads or logs are not writable:** Check `docker compose exec app sh -lc 'id && ls -ld storage bootstrap/cache'`; the image runs PHP as `www-data` and initializes the named storage volume with writable directories.
- **Static files or uploads return 404:** Confirm the Vite build completed and inspect `docker compose logs nginx app`; uploads served from `/storage` require the shared `laravel-storage` volume.
- **Port 8081 is occupied:** Stop the conflicting process or change the host-side port in `docker-compose.yml`; keep the container-side port at `8080`.

## Production considerations

The Compose stack is production-aware for a single-host deployment, but it does not replace production operations. Direct port `8081` access uses HTTP; for production, prefer a reverse proxy with HTTPS and keep the app port private. Also use a managed secrets mechanism, scheduled database and upload backups, pinned image digests, resource limits, monitoring, and a tested restore process. The Compose migration job is designed for one deployment instance; coordinate migrations separately before scaling app replicas. Commit a package lockfile to make frontend dependency resolution reproducible.

The current Composer root PHP constraint (`^8.3`) is wider than the locked dependency set's effective PHP minimum. Keep the runtime at PHP 8.5 unless the lockfile is regenerated for PHP 8.3 or the root constraint is aligned with the resolved packages.
