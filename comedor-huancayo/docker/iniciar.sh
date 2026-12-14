#!/bin/sh
set -e
if [ -z "$APP_KEY" ]; then
    [ -f storage/app/clave ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/clave
    APP_KEY=$(cat storage/app/clave)
    export APP_KEY
fi
exec apache2-foreground
