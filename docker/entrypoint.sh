#!/bin/bash
set -e

PORT="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/" /etc/apache2/sites-enabled/000-default.conf

mkdir -p /var/www/html/uploads/lab_results /var/www/html/uploads/imaging
chown -R www-data:www-data /var/www/html/uploads

exec "$@"
