#!/usr/bin/env bash
# Usage: verify.sh <scrubbed.sql.zst> <counts.before> <counts.after>
# Prints checks for a human to read; exits non-zero if a hard leak pattern matches.
set -uo pipefail

dump="$1"
before="$2"
after="$3"
name=gp-scrub
status=0

mysql_cmd() { docker exec -i "$name" mysql -uroot -pscrub --default-character-set=utf8mb4 "$@" 2>/dev/null; }

echo "== Row counts that changed (should only be dropped tables and the usermeta whitelist) =="
join -t $'\t' -a1 <(sort "$before") <(sort "$after") | awk -F'\t' '$2 != $3 { print $1": "$2" -> "($3 == "" ? "dropped" : $3) }'

echo
echo "== Hard leak patterns in the dump =="
check() {
	local label="$1" pattern="$2" n
	n=$(zstd -dc "$dump" | grep -cE "$pattern" || true)
	printf '%-28s %s matching lines\n' "$label" "$n"
	[ "$n" -eq 0 ] || status=1
}
check "discord webhooks" 'discord(app)?\.com/api/webhooks'
check "IPv4 addresses" '(^|[^0-9.])([0-9]{1,3}\.){3}[0-9]{1,3}([^0-9.]|$)'
check "password/salt columns" '^\s+`(password|salt|email)`'

echo
echo "== Tables and views in the dump vs the expected set =="
expected="characterHistory characters forums forums_heritage forums_pollOptions forums_pollVotes forums_polls forums_postFFGFlips forums_postPollVotes gameHistory games lfg players posts rolls systems threads threads_relPosts userPosts usermeta users"
actual=$(zstd -dc "$dump" | grep -oE '^CREATE TABLE `[^`]+`' | sed -E 's/.*`([^`]+)`/\1/' | sort -u | tr '\n' ' ')
actual=$(echo "$actual" "$(zstd -dc "$dump" | grep -oE 'VIEW `[^`]+`' | sed -E 's/.*`([^`]+)`/\1/')" | tr ' ' '\n' | grep -v '^$' | sort -u | tr '\n' ' ')
unexpected=$(comm -13 <(echo $expected | tr ' ' '\n' | sort) <(echo $actual | tr ' ' '\n' | sort))
missing=$(comm -23 <(echo $expected | tr ' ' '\n' | sort) <(echo $actual | tr ' ' '\n' | sort))
echo "unexpected (should be empty): ${unexpected:-none}"
echo "missing (should be empty):    ${missing:-none}"
[ -z "$unexpected" ] || status=1

echo
echo "== Email-shaped strings (review; the site's own addresses are expected) =="
zstd -dc "$dump" | grep -oE '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}' | sort | uniq -c | sort -rn | head -20

echo
echo "== Remaining free-text and JSON columns (each should be intentional) =="
mysql_cmd gp -e "
	SELECT table_name, column_name, data_type, character_maximum_length AS max_len
	FROM information_schema.columns
	WHERE table_schema = 'gp'
	  AND table_name IN (SELECT table_name FROM information_schema.tables WHERE table_type = 'BASE TABLE')
	  AND (data_type IN ('text', 'mediumtext', 'longtext', 'json', 'blob', 'mediumblob', 'longblob') OR character_maximum_length >= 100)
	ORDER BY table_name, column_name"

echo
echo "== usermeta keys kept =="
mysql_cmd gp -e "SELECT metaKey, COUNT(*) AS n, COUNT(DISTINCT metaValue) AS distinct_values FROM usermeta GROUP BY metaKey ORDER BY n DESC"

exit $status
