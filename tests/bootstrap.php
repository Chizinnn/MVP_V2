<?php
/**
 * Chạy 1 lần trước khi PHPUnit chạy test.
 * Chỉ nạp các file chứa hàm logic của app - KHÔNG kết nối database.
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../includes/DataFunction.php';
require __DIR__ . '/../includes/AdminFunction.php';
