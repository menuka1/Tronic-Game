<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\UserError;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), geolocation=(), microphone=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
if (str_starts_with((string) config('app.url'), 'https://')) {
    header('Strict-Transport-Security: max-age=31536000');
}

try {
    Session::start();
    header('Cache-Control: no-store');

    // A body larger than post_max_size arrives empty; say so instead of failing the CSRF check.
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && !str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        throw new HttpException(413, 'The upload is too large.');
    }

    $router = new Router();
    require BASE_PATH . '/routes/web.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());
} catch (UserError $e) {
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 422);
    }
    flash('error', $e->getMessage());
    Session::flashInput($_POST);
    back(str_starts_with(current_path(), '/admin') ? '/admin' : '/');
} catch (Throwable $e) {
    $status = $e instanceof HttpException ? $e->status : 500;
    $message = $e instanceof HttpException ? $e->getMessage() : 'Something went wrong on our side. Please try again.';
    if ($status === 500) {
        error_log((string) $e);
        if (config('app.debug')) {
            $message = $e->getMessage();
        }
    }
    if (wants_json()) {
        json_out(['ok' => false, 'error' => $message], $status);
    }
    http_response_code($status);
    echo view('errors/error', ['status' => $status, 'message' => $message], 'layouts/plain');
}
