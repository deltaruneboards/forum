FROM php:8.6-fpm-alpine

COPY --from=ghcr.io/php/pie:bin /pie /usr/local/bin/pie
RUN apk add --no-cache \
		oniguruma \
		libzip && \
	apk add --no-cache --virtual .build-deps \
		$PHPIZE_DEPS \
		autoconf \
		automake \
		libtool \
		m4 \
		oniguruma-dev \
		libzip-dev && \
	docker-php-ext-install -j"$(nproc)" \
		mbstring \
		mysqli \
		zip && \
	pie install --no-interaction apcu/apcu:^5.2 && \
	apk del .build-deps

COPY docker/php.ini ${PHP_INI_DIR}/conf.d/99-custom.ini
RUN rm -f \
	/usr/local/etc/php-fpm.d/docker.conf \
	/usr/local/etc/php-fpm.d/www.conf \
	/usr/local/etc/php-fpm.d/www.conf.default
COPY docker/fpm-pool-regular.ini /usr/local/etc/php-fpm.d/zz-pool-regular.conf
COPY docker/fpm-pool-slow.ini /usr/local/etc/php-fpm.d/zz-pool-slow.conf
RUN sed -i "s|^;error_log = .*|error_log = /proc/self/fd/2|" /usr/local/etc/php-fpm.conf

COPY docker/crontab /etc/crontabs/www-data
RUN chmod 0600 /etc/crontabs/www-data

COPY docker/php-fpm-entrypoint.sh /usr/local/bin/php-fpm-entrypoint
RUN chmod +x /usr/local/bin/php-fpm-entrypoint
ENTRYPOINT ["/usr/local/bin/php-fpm-entrypoint"]

CMD ["php-fpm"]
