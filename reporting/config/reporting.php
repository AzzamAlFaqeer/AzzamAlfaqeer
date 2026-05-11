<?php

return [
    'jasperstarter_bin' => getenv('JASPERSTARTER_BIN') ?: 'jasperstarter',
    'templates_path' => __DIR__ . '/../templates',
    'compiled_path' => __DIR__ . '/../compiled',
    'output_path' => __DIR__ . '/../output',
    'images_path' => __DIR__ . '/../images',
    'default_format' => 'pdf',
    'db' => [
        'host' => defined('DB_HOST') ? DB_HOST : 'localhost',
        'port' => defined('DB_PORT') ? DB_PORT : '5433',
        'name' => defined('DB_NAME') ? DB_NAME : 'car_detailing_db',
        'user' => defined('DB_USERNAME') ? DB_USERNAME : 'postgres',
        'password' => defined('DB_PASSWORD') ? DB_PASSWORD : '',
    ],
];

