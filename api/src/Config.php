<?php

declare(strict_types=1);

namespace App;

final readonly class Config
{
    public function __construct(
        public string $databaseHost,
        public int $databasePort,
        public string $databaseName,
        public string $databaseUser,
        public string $databasePassword,
        public string $corsAllowedOrigin,
    ) {
    }

    public static function fromEnvironment(string $apiDirectory): self
    {
        $values = self::readEnvFile($apiDirectory . '/.env');

        $get = static function (string $key, string $default = '') use ($values): string {
            $environmentValue = getenv($key);

            if ($environmentValue !== false && $environmentValue !== '') {
                return $environmentValue;
            }

            return $values[$key] ?? $default;
        };

        return new self(
            databaseHost: $get('DB_HOST', '127.0.0.1'),
            databasePort: (int) $get('DB_PORT', '3306'),
            databaseName: $get('DB_NAME', 'nickyhur_soul500'),
            databaseUser: $get('DB_USER', 'root'),
            databasePassword: $get('DB_PASSWORD'),
            corsAllowedOrigin: $get('CORS_ALLOWED_ORIGIN', 'http://localhost:5173'),
        );
    }

    /**
     * A deliberately small .env reader, so the API has no Composer
     * dependencies. Real environment variables take precedence.
     *
     * @return array<string, string>
     */
    private static function readEnvFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $values = [];
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $values[trim($key)] = trim(trim($value), "\"'");
        }

        return $values;
    }
}
