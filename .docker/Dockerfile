ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli

RUN set -eux; \
  apt-get update; \
  apt-get install -y --no-install-recommends libonig-dev libzip-dev zlib1g-dev; \
  rm -rf /var/lib/apt/lists/*; \
  docker-php-ext-install -j4 pdo_mysql zip; \
  if ! php -m | grep -qx mbstring; then docker-php-ext-install -j4 mbstring; fi

# The PHP 8.6 image no longer includes the pecl command.
ARG APCU_VERSION=v5.1.28
ARG MEMCACHE_VERSION=8.6
RUN set -eux; \
  for package in "krakjoe/apcu/tar.gz/${APCU_VERSION}" "websupport-sk/pecl-memcache/tar.gz/${MEMCACHE_VERSION}"; do \
    curl -fsSL "https://codeload.github.com/${package}" -o /tmp/ext.tgz; \
    mkdir /tmp/ext; \
    tar -xzf /tmp/ext.tgz -C /tmp/ext --strip-components=1; \
    docker-php-ext-install -j4 /tmp/ext; \
    rm -rf /tmp/ext /tmp/ext.tgz; \
  done

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer

# For consistent mime type file guesser
RUN set -eux; \
  distFilePath=`which file`; \
  \
  mv ${distFilePath} ${distFilePath}.dist; \
  { \
    echo '#! /bin/sh -eu'; \
    echo ''; \
    echo "${distFilePath}"'.dist "$@" | sed -e s,application/x-pie-executable,application/x-executable,g'; \
  } | tee ${distFilePath}; \
  \
  chmod +x ${distFilePath}; \
  \
  file /bin/ls --mime | grep application/x-executable; \
  :;
