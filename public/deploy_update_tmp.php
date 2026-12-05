<?php
if (($_GET['t'] ?? '') !== 'UpPathDeploy2026x9') {
    http_response_code(403);
    exit('Forbidden');
}
set_time_limit(300);
ini_set('memory_limit', '1024M');
header('Content-Type: text/plain');
$base = dirname(__DIR__);
$step = $_GET['step'] ?? 'migrate';

if ($step === 'composer') {
    $pharPath = $base . '/composer.phar';
    if (!file_exists($pharPath)) {
        file_put_contents($pharPath, file_get_contents('https://getcomposer.org/composer-stable.phar'));
    }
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
    $app = new Composer\Console\Application();
    $app->setAutoExit(false);
    $code = $app->run($input, $output);
    echo $output->fetch() . "\nCOMPOSER_EXIT:$code\n";
    @unlink($pharPath);
    exit;
}

require $base . '/vendor/autoload.php';
$app = require_once $base . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$kernel->call('migrate', ['--force' => true]);
echo "MIGRATE:\n" . $kernel->output() . "\n";

// Assign branch_id = 1 to tech & desk if still null
$mainBranch = \App\Models\Branch::where('is_central', true)->first() ?? \App\Models\Branch::first();
if ($mainBranch) {
    \App\Models\User::whereIn('email', ['tech@pathology.uptoware.com', 'desk@pathology.uptoware.com'])
        ->whereNull('branch_id')
        ->update(['branch_id' => $mainBranch->id]);
}

$kernel->call('optimize:clear');
$kernel->call('optimize');
echo "OPTIMIZE:\n" . $kernel->output() . "\n";

@unlink(__FILE__);
echo "DEPLOY_DONE\n";
