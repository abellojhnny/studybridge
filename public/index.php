<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Public Front Controller
 * Every web request enters through this file.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
require_once APP_PATH . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'App.php';

$app = new App();
$app->run();