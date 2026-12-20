<?php

declare(strict_types=1);

use App\ApiException;
use App\Config;
use App\Collector;
use App\Database;
use App\JsonResponse;
use App\SongController;
use App\SongRepository;

$apiDirectory = dirname(__DIR__);

// Use Composer's autoloader when available. The fallback keeps this small
// API runnable on shared hosting where Composer may not be available.
$composerAutoloader = $apiDirectory . '/vendor/autoload.php';
if (is_file($composerAutoloader)) {
    require $composerAutoloader;
} else {
    spl_autoload_register(static function (string $class) use ($apiDirectory): void {
        if (!str_starts_with($class, 'App\\')) {
            return;
        }

        $file = $apiDirectory . '/src/' . substr($class, 4) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

if (PHP_VERSION_ID < 80400) {
    JsonResponse::error('This API requires PHP 8.4 or newer.', 500);
}

$config = Config::fromEnvironment($apiDirectory);

// CORS: only the configured React origin may read API responses.
$origin = $_SERVER['HTTP_ORIGIN'] ?? null;
if (is_string($origin) && ($config->corsAllowedOrigin === '*' || $origin === $config->corsAllowedOrigin)) {
    header('Access-Control-Allow-Origin: ' . $config->corsAllowedOrigin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Accept, Content-Type');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($requestPath) ? '/' . trim($requestPath, '/') : '/';

// Accept both /api/songs (same-domain deployment) and /songs
// (when the API has its own subdomain/document root).
if (preg_match('#(?:^|/)api(/.*)?$#', $path, $matches) === 1) {
    $path = $matches[1] ?? '/';
    if ($path === '') {
        $path = '/';
    }
}

try {
    if (in_array($path, ['/login', '/register', '/logout', '/collection'], true)
        && in_array($method, ['GET', 'POST'], true)) {
        (new Collector(Database::connect($config)))->handle($path, $method);
    }
    if ($method !== 'GET') {
        JsonResponse::error('Method not allowed.', 405);
    }
    if ($path === '/' || $path === '/health') {
        JsonResponse::send([
            'data' => [
                'status' => 'ok',
                'php_version' => PHP_VERSION,
                'endpoints' => [
                    'GET /api/health',
                    'GET /api/songs?search=&page=1&per_page=25&sort=rating&direction=asc',
                    'GET /api/songs/{id}',
                ],
            ],
        ]);
    }

    $controller = new SongController(
        new SongRepository(Database::connect($config)),
    );

    if ($path === '/songs') {
        JsonResponse::send($controller->index($_GET));
    }

    if (preg_match('#^/songs/([1-9][0-9]*)$#', $path, $matches) === 1) {
        JsonResponse::send($controller->show((int) $matches[1]));
    }

    JsonResponse::error('Route not found.', 404);
} catch (ApiException $exception) {
    JsonResponse::error($exception->getMessage(), $exception->status);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    JsonResponse::error(
        'The server could not complete the request. Please try again.',
        500,
    );
}
