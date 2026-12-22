#!/bin/sh
set -eu
if [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" != /gallery ] || ! mountpoint -q /gallery; then
    echo 'Attach a persistent Railway volume at /gallery before starting.' >&2
    exit 1
fi
port=${PORT:-8080}
case "$port" in ''|*[!0-9]*) exit 1 ;; esac
# mod_php requires prefork. Enforce this in the running filesystem as well
# as the base image, before Apache reads its enabled module list.
a2dismod -f mpm_event mpm_worker
a2enmod mpm_prefork
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf
chmod 711 /gallery
install -d -o www-data -g www-data -m 700 /gallery/data /gallery/private
install -d -o www-data -g www-data -m 755 /gallery/uploads
install -m 644 /opt/gallery/uploads.htaccess /gallery/uploads/.htaccess
runuser -u www-data -- php /opt/gallery/seed.php
apache2ctl configtest
echo "Starting Apache on port $port"
exec apache2-foreground
