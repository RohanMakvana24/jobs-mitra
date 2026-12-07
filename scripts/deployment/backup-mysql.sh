#!/usr/bin/env bash
set -euo pipefail
umask 077

if [[ $# != 3 || ! $2 =~ ^[A-Za-z0-9_]+$ ]]; then
  echo 'Usage: backup-mysql.sh MYSQL_OPTION_FILE DATABASE OUTPUT.sql.gz' >&2
  exit 2
fi

options=$1
database=$2
output=$3
if [[ ! -r $options || -e $output ]]; then
  echo 'An accessible MySQL option file and a fresh output path are required.' >&2
  exit 2
fi

part=$(mktemp "${output}.partial.XXXXXXXX")
trap 'rm -f -- "$part"' EXIT
mysqldump --defaults-extra-file="$options" --single-transaction --skip-lock-tables \
  --skip-add-drop-table --no-tablespaces --set-gtid-purged=OFF -- "$database" | gzip -c > "$part"
gzip -t -- "$part"
ln -- "$part" "$output"
echo "Backup written to $output"
