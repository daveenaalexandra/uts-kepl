#!/bin/sh
set -eu
cd /var/www/html
php artisan package:discover --no-ansi
if [ "${P12_EXISTING_DB:-0}" != "1" ]; then php artisan migrate --force; fi
exec php-fpm -F
