<?php
use App\Core\Env;

return [
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::get('APP_DEBUG', '0') === '1',
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Colombo'),
    'key' => (string) Env::get('APP_KEY', ''),
    'data_key' => (string) Env::get('DATA_KEY', ''),
    'install_key' => (string) Env::get('INSTALL_KEY', ''),
];
