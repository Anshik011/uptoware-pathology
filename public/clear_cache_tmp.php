<?php
if (($_GET['t'] ?? '') !== 'UpPathCache2026x9') {
    http_response_code(403);
    exit('Forbidden');
}
$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';
$app = require_once $base . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->call('view:clear');
$kernel->call('view:cache');
@unlink(__FILE__);
echo "CACHE_REFRESHED\n";
