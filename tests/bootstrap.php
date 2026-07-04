<?php
declare(strict_types=1);

/**
 * PHPUnit bootstrap — loads pure-PHP modules under test (no DB session).
 */
$root = dirname(__DIR__);

require_once $root . '/includes/ml-knn.php';
require_once $root . '/includes/ml-sample-data.php';
require_once $root . '/includes/specialties.php';
require_once $root . '/includes/ml-cardio-service.php';
