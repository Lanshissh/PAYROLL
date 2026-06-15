#!/bin/bash
set -e
docker-php-entrypoint --config /app/Caddyfile --adapter caddyfile 2>&1
