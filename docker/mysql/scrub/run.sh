#!/usr/bin/env bash
# Usage: run.sh <backup.sql.zst> <output.sql.zst>
# Restores the backup into a throwaway MySQL 8.4 container, scrubs it, dumps it, and verifies the dump.
set -euo pipefail

if [ $# -ne 2 ]; then
	echo "usage: $0 <backup.sql.zst> <output.sql.zst>" >&2
	exit 1
fi

here="$(cd "$(dirname "$0")" && pwd)"
backup="$(realpath "$1")"
out="$(realpath -m "$2")"
name=gp-scrub
volume=gp-scrub-data
work="$(mktemp -d)"

mysql_cmd() { docker exec -i "$name" mysql -uroot -pscrub --default-character-set=utf8mb4 "$@" 2>/dev/null; }

row_counts() {
	local tables
	tables=$(mysql_cmd -N gp -e "SELECT table_name FROM information_schema.tables WHERE table_schema = 'gp' AND table_type = 'BASE TABLE' ORDER BY 1")
	for t in $tables; do
		printf '%s\t%s\n' "$t" "$(mysql_cmd -N gp -e "SELECT COUNT(*) FROM \`$t\`")"
	done
}

docker rm -f "$name" >/dev/null 2>&1 || true
docker volume rm "$volume" >/dev/null 2>&1 || true
docker run -d --name "$name" -e MYSQL_ROOT_PASSWORD=scrub -e MYSQL_DATABASE=gp \
	-v "$volume":/var/lib/mysql mysql:8.4 \
	--skip-log-bin --max-allowed-packet=256M --character-set-server=utf8mb4 >/dev/null

echo "Waiting for MySQL..."
# The image's init server has networking off, so a TCP connection only works once the real server is up.
until docker exec "$name" mysql -uroot -pscrub -h127.0.0.1 -e 'SELECT 1' >/dev/null 2>&1; do sleep 2; done

echo "Restoring $backup..."
zstd -dc "$backup" | mysql_cmd gp

row_counts > "$work/counts.before"

echo "Scrubbing..."
mysql_cmd gp < "$here/scrub.sql"

echo "Dumping to $out..."
docker exec "$name" mysqldump -uroot -pscrub --single-transaction --set-gtid-purged=OFF \
	--no-tablespaces --default-character-set=utf8mb4 gp 2>/dev/null \
	| sed 's/\sDEFINER=`[^`]*`@`[^`]*`//g' \
	| zstd -q -f -o "$out"

row_counts > "$work/counts.after"

"$here/verify.sh" "$out" "$work/counts.before" "$work/counts.after"

echo
echo "Done. When finished with the scratch DB, run: $here/cleanup.sh"
