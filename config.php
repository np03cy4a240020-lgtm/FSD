<?php

if (PHP_SAPI === 'cli-server') {
    // Local computer: connect through SSH tunnel
    $host = '127.0.0.1;port=3307';
} else {
    // Herald server
    $host = 'localhost';
}

$dbname = 'np03cy4a240020';
$user   = 'np03cy4a240020';
$pass   = '5HX6G5tF9AFcDH';

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";