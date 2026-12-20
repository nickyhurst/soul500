<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

final readonly class Collector
{
    public function __construct(private PDO $db) {}

    public static function start(): void
    {
        header('Cache-Control: private, no-store');
        session_name('soul500');
        if (!session_start([
            'use_strict_mode' => 1, 'use_only_cookies' => 1,
            'cookie_httponly' => 1, 'cookie_secure' => 1,
            'cookie_samesite' => 'Lax', 'cookie_path' => '/api',
        ])) {
            throw new ApiException('Unable to start your session.', 503);
        }
    }

    private function throttle(): void
    {
        $client = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
        $this->db->exec('DELETE FROM collector_limits WHERE expires_at <= NOW() LIMIT 100');
        $this->db->prepare('INSERT INTO collector_limits VALUES (?, 1, NOW() + INTERVAL 10 MINUTE)
            ON DUPLICATE KEY UPDATE attempts = attempts + 1')->execute([$client]);
        $q = $this->db->prepare('SELECT attempts FROM collector_limits WHERE client = ?');
        $q->execute([$client]);
        if ((int)$q->fetchColumn() > 20) {
            throw new ApiException('Too many attempts. Try again in 10 minutes.', 429);
        }
    }

    public function authenticate(array $input, bool $register): void
    {
        $this->throttle();
        $name = $input['username'] ?? null;
        $pass = $input['password'] ?? null;
        if (!is_string($name) || !preg_match('/^[A-Za-z0-9_-]{3,32}$/D', $name)) {
            throw new ApiException('Use 3–32 letters, digits, underscores or hyphens for your username.');
        }
        if (!is_string($pass) || strlen($pass) > 72 || str_contains($pass, chr(0))
            || preg_match('/^.{12,72}$/usD', $pass) !== 1) {
            throw new ApiException('Use at least 12 characters and at most 72 bytes for your password.');
        }
        if ($register) {
            try {
                $this->db->prepare('INSERT INTO collectors (username, password_hash) VALUES (?, ?)')
                    ->execute([$name, password_hash($pass, PASSWORD_DEFAULT)]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 1062) {
                    throw new ApiException('That username is taken.', 409);
                }
                throw $e;
            }
            $id = (int)$this->db->lastInsertId();
        } else {
            $q = $this->db->prepare('SELECT * FROM collectors WHERE username = ?');
            $q->execute([$name]);
            $row = $q->fetch();
            if (!$row || !password_verify($pass, $row['password_hash'])) {
                throw new ApiException('Incorrect username or password.', 401);
            }
            $id = (int)$row['id'];
            $name = $row['username'];
        }
        if (!session_regenerate_id(true)) {
            throw new ApiException('Could not create a new session.', 503);
        }
        $_SESSION = ['id' => $id, 'username' => $name, 'token' => bin2hex(random_bytes(32))];
    }

    public function handle(string $path, string $method): never
    {
        self::start();
        if ($method === 'POST') {
            if (($_SERVER['HTTP_X_SOUL_CHART'] ?? '') !== '1'
                || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
                throw new ApiException('Use the chart to make changes.', 403);
            }
            $input = json_decode(file_get_contents('php://input', false, null, 0, 4096), true);
            if (!is_array($input)) {
                throw new ApiException('Invalid request.');
            }
            if ($path === '/login' || $path === '/register') {
                $this->authenticate($input, $path === '/register');
            } else {
                if (!isset($_SESSION['id']) || !is_string($input['token'] ?? null)
                    || !hash_equals($_SESSION['token'], $input['token'])) {
                    throw new ApiException('Your session changed. Sign in again.', 401);
                }
                if ($path === '/logout') {
                    $_SESSION = [];
                    session_destroy();
                    JsonResponse::send(['data' => null]);
                }
                $id = $input['song'] ?? null;
                if ($path !== '/collection' || !is_int($id) || $id < 1 || !is_bool($input['owned'] ?? null)) {
                    throw new ApiException('Invalid collection change.');
                }
                $check = $this->db->prepare('SELECT id FROM songs WHERE id = ?');
                $check->execute([$id]);
                if (!$check->fetchColumn()) {
                    throw new ApiException('Song not found.', 404);
                }
                $sql = $input['owned']
                    ? 'INSERT INTO collection_items (collector_id, song_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE song_id = song_id'
                    : 'DELETE FROM collection_items WHERE collector_id = ? AND song_id = ?';
                $this->db->prepare($sql)->execute([$_SESSION['id'], $id]);
            }
        } elseif ($path !== '/collection') {
            throw new ApiException('Method not allowed.', 405);
        }
        if (!isset($_SESSION['id'])) {
            JsonResponse::send(['data' => null]);
        }
        $q = $this->db->prepare('SELECT song_id FROM collection_items WHERE collector_id = ?');
        $q->execute([$_SESSION['id']]);
        JsonResponse::send(['data' => [
            'username' => $_SESSION['username'], 'token' => $_SESSION['token'],
            'owned' => array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN)),
        ]]);
    }
}
