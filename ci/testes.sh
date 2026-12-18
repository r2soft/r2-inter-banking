#!/usr/bin/env bash
# Roda os testes numa versão do PHP: bash ci/testes.sh 8.1
# Com Docker: imagem php:<versão>-cli + composer. Sem Docker: usa o PHP da máquina.
set -euo pipefail
PHP="${1:-8.5}"
CACHE="${CACHE_DIR:-$PWD/cache}"
mkdir -p "$CACHE/composer"

if command -v docker >/dev/null 2>&1 && docker info >/dev/null 2>&1; then
    IMAGEM="inter-banking-ci:php$PHP"
    docker build -q --build-arg PHP="$PHP" -t "$IMAGEM" ci/ >/dev/null
    docker run --rm -u "$(id -u):$(id -g)" \
        -e HOME=/tmp -e COMPOSER_HOME=/cache/composer \
        -v "$PWD":/w -v "$CACHE":/cache -w /w "$IMAGEM" \
        bash -c 'php -v | head -1 && composer install -q --no-progress && vendor/bin/phpunit'
else
    php -v | head -1
    COMPOSER_HOME="$CACHE/composer" composer install -q --no-progress
    vendor/bin/phpunit
fi
