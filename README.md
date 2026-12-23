# Uptime Monitor

Checks websites, sends alerts and hosts status pages.

Laravel 13, PostgreSQL 18, Redis and Horizon, running in Docker (Laravel Sail images).

## Requirements

Docker with Compose, and Node.js for the frontend assets. PHP and Composer run in containers.

## First-time setup

Commands are for PowerShell, from the project root.

```powershell
Copy-Item .env.example .env
docker run --rm -v "${PWD}:/app" -w /app composer:2 composer install --ignore-platform-reqs --no-scripts
docker compose build laravel.test
docker compose up -d
docker compose exec -u sail laravel.test php artisan key:generate
docker compose exec -u sail laravel.test php artisan migrate
docker compose restart horizon scheduler reverb
npm install
npm run build
```

Composer must run before the build: the Dockerfile is in `vendor/laravel/sail`.

### Linux (Linux Mint, Ubuntu)

Install Docker with the Compose plugin and add your user to the `docker` group (log out and back in
afterwards):

```bash
sudo apt install docker.io docker-compose-v2
sudo usermod -aG docker $USER
```

Install Node.js with nvm or the NodeSource repository. Then, from the project root:

```bash
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 composer install --ignore-platform-reqs --no-scripts
docker compose build laravel.test
docker compose up -d
docker compose exec -u sail laravel.test php artisan key:generate
docker compose exec -u sail laravel.test php artisan migrate
docker compose restart horizon scheduler reverb
npm install
npm run build
```

`-u "$(id -u):$(id -g)"` keeps `vendor/` owned by you instead of root. `WWWUSER` and `WWWGROUP` in
`.env` must match `id -u` and `id -g` (both `1000` by default), or the containers cannot write to
`storage/`. The daily commands below work the same in bash, and `./vendor/bin/sail` also works on
Linux (for example `./vendor/bin/sail artisan migrate`).

## Local addresses

| Service | Address |
| --- | --- |
| App | http://localhost:8000 |
| Horizon | http://localhost:8000/horizon |
| Reverb (WebSockets) | `ws://localhost:8081` |
| Mailpit (caught email) | http://localhost:8026 |
| PostgreSQL | `127.0.0.1:54320`, database `uptime`, user `sail`, password `password` |
| Redis | `127.0.0.1:63790` |

Change the ports in `.env` (`APP_PORT`, `FORWARD_*`). Keep `APP_URL` in step with `APP_PORT`.

## Daily commands

```powershell
docker compose up -d                                             # start
docker compose stop                                              # stop, keep data
docker compose exec -u sail laravel.test php artisan test        # tests (separate "testing" database)
docker compose exec -u sail laravel.test ./vendor/bin/pint       # format code
docker compose restart horizon                                   # after changing job code
docker compose logs -f horizon scheduler                         # worker and scheduler output
npm run dev                                                      # assets with hot reload
```

The `horizon`, `scheduler` and `reverb` containers start with the stack, so queued jobs, scheduled
tasks and live updates run without extra terminals. Open the app at `localhost`, not `127.0.0.1`:
Reverb only accepts connections from the host in `APP_URL`.

## Deployment

See [docs/deployment.md](docs/deployment.md).
