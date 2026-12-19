<?php
use App\Controllers\InstallController;
use App\Controllers\PageController;
use App\Controllers\PlayController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\PlayerController;
use App\Controllers\Admin\SystemController;

/** @var App\Core\Router $router */

$router->get('/', [PlayController::class, 'page']);
$router->get('/scan', [PlayController::class, 'scan']);
$router->get('/install', [InstallController::class, 'show']);
$router->post('/install', [InstallController::class, 'run']);
$router->get('/terms', [PageController::class, 'terms']);
$router->get('/privacy', [PageController::class, 'privacy']);
$router->post('/api/state', [PlayController::class, 'state']);
$router->post('/api/register', [PlayController::class, 'register']);
$router->post('/api/again', [PlayController::class, 'again']);
$router->post('/api/spin', [PlayController::class, 'spin']);

// "admin": any signed-in staff. "super": super administrator only.
$router->get('/admin/login', [AuthController::class, 'form']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);
$router->get('/admin/password', [AuthController::class, 'passwordForm'], ['admin']);
$router->post('/admin/password', [AuthController::class, 'password'], ['admin']);

$router->get('/admin', [PlayerController::class, 'dashboard'], ['admin']);
$router->get('/admin/players', [PlayerController::class, 'index'], ['admin']);
$router->get('/admin/players/{id}', [PlayerController::class, 'show'], ['admin']);
$router->post('/admin/players/{id}/redeem', [PlayerController::class, 'redeem'], ['admin']);
$router->post('/admin/players/{id}/delete', [PlayerController::class, 'delete'], ['super']);
$router->post('/admin/export', [PlayerController::class, 'export'], ['super']);

$router->get('/admin/qr', [SystemController::class, 'qr'], ['super']);
$router->get('/admin/qr/download', [SystemController::class, 'qrDownload'], ['super']);

$router->get('/admin/prizes', [SystemController::class, 'prizes'], ['super']);
$router->post('/admin/prizes', [SystemController::class, 'savePrizes'], ['super']);
$router->get('/admin/settings', [SystemController::class, 'settings'], ['super']);
$router->post('/admin/settings', [SystemController::class, 'saveSettings'], ['super']);
$router->get('/admin/staff', [SystemController::class, 'staff'], ['super']);
$router->post('/admin/staff', [SystemController::class, 'staffAction'], ['super']);
$router->get('/admin/logs', [SystemController::class, 'logs'], ['super']);
