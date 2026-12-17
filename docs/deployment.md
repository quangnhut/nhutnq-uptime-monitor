# Deployment

Everything runs on one Linux server with Docker: the app, Horizon, the scheduler, Reverb,
PostgreSQL and Redis. Caddy, built into the web container, gets the HTTPS certificate.

## What you need

- A server with 2 GB of memory or more, and Docker with Compose 2.24 or newer.
- A domain with a DNS record that points to the server.
- Ports 80 and 443 open. Nothing else needs to be public except SSH.
- An account with a mail provider that supports SMTP.

Put any additional firewall rules in the provider's control panel. Docker bypasses `ufw` for
published ports.

## First deployment

```bash
git clone https://github.com/quangnhut/nhutnq-uptime-monitor.git
cd nhutnq-uptime-monitor
cp .env.production.example .env.production
chmod 600 .env.production
alias prod='docker compose -f compose.production.yaml --env-file .env.production'
```

Fill in `.env.production`. Generate the secrets on the server:

```bash
echo "APP_KEY=base64:$(openssl rand -base64 32)"
openssl rand -hex 24    # DB_PASSWORD
openssl rand -hex 16    # REVERB_APP_KEY
openssl rand -hex 32    # REVERB_APP_SECRET
```

`DB_PASSWORD` is only used when the database is created. Changing it later needs an
`ALTER USER` in PostgreSQL too.

```bash
prod build
prod up -d --wait
prod ps
```

Then open the site, register the account listed in `HORIZON_ALLOWED_EMAILS`, and check that
`/horizon` opens.

## Update

```bash
git pull
prod build
prod up -d --wait
```

Migrations run first. If they fail, the app containers do not start, and the error is in
`prod logs migrate`. The site is unavailable for some seconds while the containers restart.

## Backups

Back up two things, and keep copies outside the server:

1. `.env.production`. Without `APP_KEY`, the alert settings cannot be decrypted.
2. The database:

```bash
prod exec -T pgsql sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > uptime-$(date +%F).dump
```

Test a restore into a separate database from time to time:

```bash
prod exec -T pgsql sh -c 'createdb -U "$POSTGRES_USER" restore_test \
  && pg_restore -U "$POSTGRES_USER" -d restore_test --no-owner' < uptime-2026-01-31.dump
prod exec -T pgsql sh -c 'dropdb -U "$POSTGRES_USER" restore_test'
```

## Watch the monitor

This app cannot report that its own server is down. Let a separate service, hosted somewhere
else, check `https://your-domain/up`.

## Logs

```bash
prod logs -f web horizon scheduler
```

## Before opening registration to the public

- Verify the email address of new accounts.
- Confirm alert addresses with a link, so nobody can send alerts to strangers.
