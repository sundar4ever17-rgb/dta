<?php

// Run inside the existing API runtime. Redirect stdout to .navigator.env.
// Reuses Fleetbase's platform-token store; never rotates an existing token.
require '/fleetbase/api/vendor/autoload.php';
$app = require '/fleetbase/api/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Fleetbase\Support\PlatformApi;
use Illuminate\Support\Facades\DB;

if (in_array('--status', $argv, true)) {
    echo json_encode(['configured' => PlatformApi::isConfigured()]) . PHP_EOL;
    exit(0);
}

// The lock also protects first-time setup if two operators run it together.
$database = DB::connection('mysql');
if ((int) $database->selectOne("SELECT GET_LOCK('navigator-platform-token-setup', 10) AS acquired")->acquired !== 1) {
    fwrite(STDERR, "Another Navigator setup is running.\n");
    exit(1);
}
try {
    if (PlatformApi::isConfigured()) {
        fwrite(STDERR, "A platform token already exists. Put its original value in .navigator.env; no token was rotated.\n");
        exit(1);
    }
    echo 'NAVIGATOR_PLATFORM_TOKEN=' . PlatformApi::rotateToken() . PHP_EOL;
} finally {
    $database->select("SELECT RELEASE_LOCK('navigator-platform-token-setup')");
}
