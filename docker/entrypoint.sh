#!/bin/sh
set -e

PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan hanya mpm_prefork yang aktif untuk mod_php
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

# Pastikan folder storage di dalam Railway Volume siap & writable oleh Apache
mkdir -p /var/www/html/storage/payment-proofs \
         /var/www/html/storage/student-documents \
         /var/www/html/storage/generated-letters \
         /var/www/html/storage/print-batches \
         /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage
chmod -R 750 /var/www/html/storage

exec apache2-foreground
