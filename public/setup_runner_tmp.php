<?php
if (($_GET['t'] ?? '') !== 'UpPathSetup2026x9') {
    http_response_code(403);
    exit('Forbidden');
}

set_time_limit(300);
ini_set('memory_limit', '1024M');
header('Content-Type: text/plain');

$base = dirname(__DIR__);
echo "PHP: " . PHP_VERSION . "\n";

if (!file_exists($base . '/vendor/autoload.php')) {
    $pharPath = $base . '/composer.phar';
    if (!file_exists($pharPath)) {
        echo "Downloading composer.phar...\n";
        $pharData = file_get_contents('https://getcomposer.org/composer-stable.phar');
        if (!$pharData) {
            exit("Failed to download composer.phar\n");
        }
        file_put_contents($pharPath, $pharData);
    }

    echo "Running composer install --no-dev...\n";
    putenv('COMPOSER_HOME=' . $base . '/storage/composer');
    @mkdir($base . '/storage/composer', 0755, true);
    chdir($base);

    require 'phar://' . $pharPath . '/vendor/autoload.php';
    $input = new Symfony\Component\Console\Input\ArrayInput([
        'command' => 'install',
        '--no-dev' => true,
        '--optimize-autoloader' => true,
        '--no-interaction' => true,
        '--no-scripts' => true,
    ]);
    $output = new Symfony\Component\Console\Output\BufferedOutput();
    $application = new Composer\Console\Application();
    $application->setAutoExit(false);
    $exitCode = $application->run($input, $output);
    echo $output->fetch() . "\nComposer exit: $exitCode\n";
    if ($exitCode !== 0 || !file_exists($base . '/vendor/autoload.php')) {
        exit("Composer failed.\n");
    }
    @unlink($pharPath);
}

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
echo "MIGRATE:\n" . $kernel->output() . "\n";

$kernel->call('optimize');
echo "OPTIMIZE:\n" . $kernel->output() . "\n";

@unlink(__FILE__);
echo "DONE\n";
