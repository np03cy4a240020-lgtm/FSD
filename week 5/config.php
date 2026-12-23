<?php

if (PHP_SAPI === 'cli-server') {
    $host = '127.0.0.1;port=3307';
} else {
    $host = 'localhost';
}

$dbname = 'np03cy4a240020';
$user = 'np03cy4a240020';
$pass = '5HX6G5IF9AFcDH';

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";