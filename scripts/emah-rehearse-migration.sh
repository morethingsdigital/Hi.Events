#!/usr/bin/env bash
#
# EMAH: rehearse the production upgrade (fork v0.8.0-beta.3 -> v2.x) on a COPY of a database backup.
#
#   scripts/emah-rehearse-migration.sh /path/to/backup.dump   # pg_dump -Fc
#   scripts/emah-rehearse-migration.sh /path/to/backup.sql    # plain SQL
#
# What it does, all on a throwaway Postgres in a temp directory (never touches the real DB):
#   1. starts Postgres on 127.0.0.1:$PORT and restores the backup
#   2. snapshots row counts and money sums on the OLD schema
#   3. runs `php artisan migrate --force` from this checkout
#   4. snapshots the same figures on the NEW schema, diffs them and runs integrity checks
#
# Env overrides: PGBIN (Postgres >= 13 bin dir), PHP (PHP 8.5 binary), PORT, KEEP=1 (keep DB running afterwards)
set -euo pipefail

BACKUP=${1:?"usage: $0 <backup.dump|backup.sql>"}
PGBIN=${PGBIN:-/Users/Shared/DBngin/postgresql/17.0/bin}
PHP=${PHP:-"$HOME/Library/Application Support/Herd/bin/php85"}
PORT=${PORT:-54329}
DB=emah_rehearsal
BACKEND_DIR="$(cd "$(dirname "$0")/../backend" && pwd)"
WORK=$(mktemp -d /tmp/emah-rehearsal.XXXXXX)

q() { "$PGBIN/psql" -h 127.0.0.1 -p "$PORT" -U postgres -d "$DB" -At -v ON_ERROR_STOP=1 "$@"; }

cleanup() {
    if [[ "${KEEP:-0}" != "1" ]]; then
        "$PGBIN/pg_ctl" -D "$WORK/pgdata" stop -m fast >/dev/null 2>&1 || true
        rm -rf "$WORK"
    else
        echo "KEEP=1: Postgres still running on port $PORT, data in $WORK"
    fi
}
trap cleanup EXIT

echo "==> Starting throwaway Postgres ($("$PGBIN/postgres" --version)) on port $PORT"
"$PGBIN/initdb" -D "$WORK/pgdata" -U postgres --auth=trust -E UTF8 --locale=C >/dev/null
"$PGBIN/pg_ctl" -D "$WORK/pgdata" -o "-p $PORT -c unix_socket_directories='' -c listen_addresses=127.0.0.1" -l "$WORK/pg.log" start >/dev/null
sleep 2
"$PGBIN/createdb" -h 127.0.0.1 -p "$PORT" -U postgres "$DB"

echo "==> Restoring $BACKUP"
if [[ "$BACKUP" == *.sql ]]; then
    q -q -f "$BACKUP" >/dev/null
else
    "$PGBIN/pg_restore" -h 127.0.0.1 -p "$PORT" -U postgres -d "$DB" --no-owner --no-privileges "$BACKUP"
fi

snapshot() {
    local tickets=$1 prices=$2
    q -c "select 'orders', status, payment_status, count(*), coalesce(sum(total_gross),0) from orders where deleted_at is null group by 2,3 order by 2,3" \
      -c "select 'attendees', status, count(*) from attendees where deleted_at is null group by 2 order by 2" \
      -c "select 'check_ins', count(*) from attendee_check_ins where deleted_at is null" \
      -c "select 'stripe_payments', count(*), coalesce(sum(amount_received),0) from stripe_payments" \
      -c "select 'tickets', type, count(*) from $tickets where deleted_at is null group by 2 order by 2" \
      -c "select 'ticket_prices', count(*), coalesce(sum(price),0) from $prices where deleted_at is null" \
      -c "select 'events', count(*) from events where deleted_at is null" \
      -c "select 'users', count(*) from users where deleted_at is null"
}

echo "==> Snapshot BEFORE (old schema)"
snapshot tickets ticket_prices | tee "$WORK/before.txt"

echo "==> Running migrations from $BACKEND_DIR"
(
    cd "$BACKEND_DIR"
    DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT="$PORT" DB_DATABASE="$DB" DB_USERNAME=postgres DB_PASSWORD= \
    DATABASE_URL="postgresql://postgres@127.0.0.1:$PORT/$DB" \
    CACHE_STORE=array CACHE_DRIVER=array QUEUE_CONNECTION=sync MAIL_MAILER=array LOG_CHANNEL=stderr \
    APP_KEY="base64:$(openssl rand -base64 32)" JWT_SECRET="$(openssl rand -hex 32)" \
    "$PHP" artisan migrate --force
)

echo "==> Snapshot AFTER (new schema)"
snapshot products product_prices | tee "$WORK/after.txt"

echo "==> Diff (empty = identical)"
if diff "$WORK/before.txt" "$WORK/after.txt"; then
    echo "OK: all counts and sums identical"
else
    echo "WARNING: figures differ, see diff above"
fi

echo "==> Integrity checks (all should be 0)"
q -c "select 'attendees without occurrence', count(*) from attendees where event_occurrence_id is null and deleted_at is null" \
  -c "select 'order_items without occurrence', count(*) from order_items where event_occurrence_id is null and deleted_at is null" \
  -c "select 'events without occurrence', count(*) from events e where deleted_at is null and not exists (select 1 from event_occurrences o where o.event_id = e.id)" \
  -c "select 'attendees without product', count(*) from attendees a where a.deleted_at is null and not exists (select 1 from products p where p.id = a.product_id)" \
  -c "select 'check-ins without attendee', count(*) from attendee_check_ins c where not exists (select 1 from attendees a where a.id = c.attendee_id)"

echo "==> Done"
