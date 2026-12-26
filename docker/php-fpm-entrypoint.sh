#!/bin/sh
set -e

mkdir -p /run/php
chown www-data:www-data /run/php
chmod 0755 /run/php
rm -f /run/php/regular.sock /run/php/slow.sock

for dir in /var/cache/dumb_minify /var/dumb/avatars
do
	mkdir -p "$dir"
	chown www-data:www-data "$dir"
	chmod 0755 "$dir"
done

exec /usr/local/bin/docker-php-entrypoint "$@"
