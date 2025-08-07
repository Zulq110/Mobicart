<?php
require 'vendor/autoload.php';

//  Load environment variables from .env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

//  Use .env variables to connect to Redis
$redis = new Predis\Client([
    'scheme'   => 'rediss',
    'host'     => $_ENV['REDIS_HOST'],
    'port'     => $_ENV['REDIS_PORT'],
    'password' => $_ENV['REDIS_PASSWORD'],
]);

