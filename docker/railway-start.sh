#!/bin/sh
set -e
cd /var/www/html

# Persistent uploads: the Railway volume is mounted at /data. Point every folder the
# app writes user files to at the volume so they survive redeploys:
#   storage/app                   -> client logos (public disk), JSON backups
#   public/car-images, public/signature-car-images, public/signature-images
#                                 -> MediaUploader "uploads" disk (root = public/)
if [ -d /data ]; then
  mkdir -p /data/storage-app/public
  if [ ! -L storage/app ]; then
    rm -rf storage/app
    ln -s /data/storage-app storage/app
  fi
  for d in car-images signature-car-images signature-images; do
    mkdir -p "/data/public/$d"
    if [ ! -L "public/$d" ]; then
      rm -rf "public/$d"
      ln -s "/data/public/$d" "public/$d"
    fi
  done
  # volume is mounted root-owned; Apache (www-data) must be able to write to it
  find /data ! -user www-data -exec chown www-data:www-data {} +
  echo "Uploads on volume: $(ls -l public storage | grep -- '->' | awk '{print $(NF-2)}' | tr '\n' ' ')"
fi

# make sure Laravel's runtime dirs exist (storage/ is gitignored)
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force >/dev/null 2>&1 || true

# Railway's runtime can re-enable mpm_event after the build (known platform issue,
# "AH00534: More than one MPM loaded"), so enforce prefork-only at every start.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod -q mpm_prefork >/dev/null 2>&1 || true
echo "Apache MPMs enabled: $(ls /etc/apache2/mods-enabled/ | grep mpm_ | tr '\n' ' ')"

# Migrations are opt-in: the base schema is not in database/migrations,
# so only enable this once the database already holds the schema.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
fi

# Laravel scheduler (app/Console/Kernel.php: task generation, car tracking, attendance checks
# every minute). Opt-in so it never runs alongside the old server's cron: enable with
# RUN_SCHEDULER=true only once Railway is production. Runs as www-data so files it creates
# (cache locks, exports, logs) stay writable by Apache; restarted if it ever exits.
if [ "${RUN_SCHEDULER:-false}" = "true" ]; then
  echo "Starting Laravel scheduler (RUN_SCHEDULER=true)"
  ( while true; do
      su -s /bin/sh www-data -c "php artisan schedule:work" || true
      echo "scheduler exited; restarting in 5s" >&2
      sleep 5
    done ) &
fi

# Queue worker for QUEUE_CONNECTION=database (FCM pushes, exports, ETA jobs), like the old
# server's worker: a failing push is retried in the background instead of failing the request.
if [ "${RUN_QUEUE_WORKER:-false}" = "true" ]; then
  echo "Starting queue worker (RUN_QUEUE_WORKER=true)"
  ( while true; do
      su -s /bin/sh www-data -c "php artisan queue:work --sleep=3 --tries=3 --timeout=110 --max-time=3600" || true
      echo "queue worker exited; restarting in 5s" >&2
      sleep 5
    done ) &
fi

exec apache2-foreground
