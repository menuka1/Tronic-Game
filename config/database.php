<?php
use App\Core\Env;

return [
    'host' => Env::get('DB_HOST', '127.0.0.1'),
    'port' => (int) Env::get('DB_PORT', '3306'),
    'name' => Env::get('DB_NAME', 'techquest'),
    'user' => Env::get('DB_USER', 'root'),
    'pass' => (string) Env::get('DB_PASS', ''),
];
