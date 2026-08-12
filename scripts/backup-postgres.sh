#!/usr/bin/env bash
# Nightly (or on-demand) pg_dump of PropertySystem databases on Contabo.
# Install: sudo cp scripts/backup-postgres.sh /usr/local/sbin/ && sudo chmod 755 ...
# Cron: 15 2 * * * root /usr/local/sbin/backup-postgres.sh >> /var/log/pip-pg-backup.log 2>&1
set -euo pipefail

BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/postgres}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d_%H%M%S)"
DIR="$BACKUP_ROOT/$STAMP"
mkdir -p "$DIR"

# Databases to dump (extend when pmd/tax exist)
DBS=(${BACKUP_DATABASES:-pip})

for db in "${DBS[@]}"; do
  echo "Dumping $db -> $DIR/${db}.sql.gz"
  sudo -u postgres pg_dump --format=plain --no-owner --no-acl "$db" | gzip -c > "$DIR/${db}.sql.gz"
done

# Rotate
find "$BACKUP_ROOT" -mindepth 1 -maxdepth 1 -type d -mtime +"$KEEP_DAYS" -exec rm -rf {} +

echo "Backup complete: $DIR"
ls -lh "$DIR"
