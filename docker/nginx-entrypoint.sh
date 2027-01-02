#!/bin/sh
set -e

rm -f /run/nginx/nginx.sock
rm -f /run/nginx/.htpasswd
rm -f /etc/nginx/conf.d/zz-basic-auth.conf

if [ -n "${BASIC_AUTH:-}" ]
then
	# Username: dumb, password: sansdeltarune
	# No, this is not meant to be secret. It's just a first-level protection
	# against scrapers.
	printf '%s\n' 'dumb:$apr1$5GWIoS01$MpvPCYEZbRmmuI3cdTQoZ1' > /run/nginx/.htpasswd
	chmod 0644 /run/nginx/.htpasswd
	printf 'auth_basic "Restricted";\nauth_basic_user_file /run/nginx/.htpasswd;\n' > /etc/nginx/conf.d/zz-basic-auth.conf
fi
umask 0000

exec /docker-entrypoint.sh "$@"
