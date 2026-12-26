<?php

if (PHP_SAPI === 'cli-server') {
    // Local PHP server connected through the SSH tunnel.
    $host = '127.0.0.1;port=3307';
} else {
    // Student server.
    $host = 'localhost';
}

$db = '<your_username>';
$user = '<your_username>';
$pass = '<your_password>';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
