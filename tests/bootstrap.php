<?php
/**
 * Runs once before PHPUnit executes the test suite.
 * Loads only pure business-logic files without opening a database connection.
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../includes/DataFunction.php';
require __DIR__ . '/../includes/AdminFunction.php';
