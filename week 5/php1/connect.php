<?php
// Reuse the PDO connection you already tested in config.php.
require_once __DIR__ . '/config.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('Database connection not found. Check that config.php creates a PDO connection in $pdo.');
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
