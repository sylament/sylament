# The served docs kernel. Build context: the repository root, after `composer docs:compile` and
# `pnpm --dir apps/website build`:
#   docker build --platform linux/amd64 -f apps/website/docker/Dockerfile -t sylament-website .
FROM dunglas/frankenphp:1.14.0-php8.5.13-bookworm@sha256:584ba154d93a5fa5d4e24fdd5ded41cfe2f103d577802787fb71c197d582851d AS base

RUN install-php-extensions intl

FROM composer:2.11.3@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer

FROM base AS vendor

COPY --from=composer /usr/bin/composer /usr/bin/composer

# Composer unpacks dist archives with it.
RUN install-php-extensions zip

WORKDIR /app
# The classmap needs the autoloaded directories present, so every package and the website's own
# `src/` come along; the lock is the checkout's own, which CI resolves before building.
COPY composer.json composer.lock ./
COPY packages ./packages
COPY apps/website/src ./apps/website/src

RUN composer install --no-dev --no-scripts --classmap-authoritative --no-interaction

FROM base

WORKDIR /app

COPY --from=vendor /app/vendor ./vendor
COPY packages ./packages
COPY composer.json ./
COPY apps/website/bin ./apps/website/bin
COPY apps/website/config ./apps/website/config
COPY apps/website/src ./apps/website/src
COPY apps/website/templates ./apps/website/templates
COPY apps/website/assets ./apps/website/assets
COPY apps/website/public ./apps/website/public
# Astro's output sits beside `index.php`, so the image serves the whole site.
COPY apps/website/shell/dist/ ./apps/website/public/
COPY docs/public ./docs/public
COPY var/docs/build/example-classes.php ./var/docs/build/example-classes.php

COPY apps/website/docker/php.ini "$PHP_INI_DIR/conf.d/zz-sylament.ini"
COPY apps/website/docker/Caddyfile /etc/frankenphp/Caddyfile

ENV APP_ENV=prod \
    SYLAMENT_DOCS_SOURCE=/app/docs/public \
    SYLAMENT_DOCS_CLASS_MAP=/app/var/docs/build/example-classes.php

# APP_SECRET is never baked in: `prod` has no default for it and warmup never resolves it, so the
# build needs none and a container started without one refuses every live request.
# Dumping the served container, with every previewed page, resource and component as a service, passes
# PHP's default 128 MB; a request loads the dumped container, so only the warmup takes the higher limit.
RUN php -d memory_limit=512M apps/website/bin/docs cache:warmup --env=prod \
    && useradd --system --home-dir /app --shell /usr/sbin/nologin sylament \
    && chown -R sylament:sylament /app/var /config/caddy /data/caddy

USER sylament

EXPOSE 8080

# The base image checks Caddy's admin port, which the Caddyfile turns off, so it would never pass.
HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD curl --fail --silent http://localhost:8080/health || exit 1
