#!/usr/bin/env bash
set -euo pipefail

if [[ $# != 3 || ! $2 =~ ^jobsmitra_restore_[A-Za-z0-9_]+$ ]]; then
  echo 'Usage: restore-mysql.sh MYSQL_OPTION_FILE jobsmitra_restore_SUFFIX BACKUP.sql.gz' >&2
  exit 2
fi

options=$1
database=$2
backup=$3
if [[ ! -r $options || ! -r $backup ]]; then
  echo 'MySQL option file and backup must be readable.' >&2
  exit 2
fi

gzip -t -- "$backup"
mysql_client=(mysql --defaults-extra-file="$options" --batch --skip-column-names --database="$database")
objects=$("${mysql_client[@]}" -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')
if [[ $objects != 0 ]]; then
  echo 'Restore target already contains tables. Use a fresh isolated schema.' >&2
  exit 2
fi
gzip -dc -- "$backup" | "${mysql_client[@]}" --binary-mode
echo "Restored backup into $database"
