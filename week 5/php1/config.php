<?php

if (PHP_SAPI === 'cli-server') {

    // Local computer: through SSH tunnel
    $host = '127.0.0.1;port=3307';

} else {

    // College server
    $host = 'localhost';

}

$pdo = new PDO(
    "mysql:host=$host;dbname=np03cy4a240080;charset=utf8mb4",
    'np03cy4a240080',
    'K5Nykm2bcszJyg'
);