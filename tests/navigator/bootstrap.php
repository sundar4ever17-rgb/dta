<?php

// Allows the production API image + PHPUnit PHAR to run the host tests without
// changing the application's locked dependencies or installing dev packages.
$loader = require '/fleetbase/api/vendor/autoload.php';
$loader->addPsr4('Tests\\', '/fleetbase/api/tests/');
