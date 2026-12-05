<?php
if (($_GET['t'] ?? '') !== 'UpPathSetup2026x9') {
    http_response_code(403);
    exit('Forbidden');
}

$base = dirname(__DIR__);
$envContent = <<<ENV
APP_NAME="Uptoware Pathology"
APP_ENV=production
APP_KEY=base64:HHIAco/xFx7WnGpGuLjHoGt8uyGmleu7dgFvyNWGoA0=
APP_DEBUG=false
APP_URL=https://pathology.uptoware.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u475003208_pathology
DB_USERNAME=u475003208_pathology
DB_PASSWORD="UpPath#2026!SecureDb9x"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@pathology.uptoware.com"
MAIL_FROM_NAME="\${APP_NAME}"
VITE_APP_NAME="\${APP_NAME}"
ENV;

file_put_contents($base . '/.env', $envContent . "\n");

require $base . '/vendor/autoload.php';
$app = require_once $base . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$kernel->call('migrate', ['--force' => true, '--seed' => true]);
$migrateOut = $kernel->output();

$kernel->call('optimize');
$optOut = $kernel->output();

@unlink(__FILE__);

header('Content-Type: text/plain');
echo "MIGRATE:\n" . $migrateOut . "\nOPTIMIZE:\n" . $optOut . "\nDONE\n";
