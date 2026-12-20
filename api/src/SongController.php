<?php

declare(strict_types=1);

namespace App;

final readonly class SongController
{
    public function __construct(private SongRepository $songs)
    {
    }

    /**
     * GET /api/songs?search=motown&page=1&per_page=25&sort=rating&direction=asc
     *
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function index(array $query): array
    {
        $search = is_string($query['search'] ?? null) ? trim($query['search']) : '';
        $page = $this->positiveInteger($query, 'page', 1);
        $perPage = $this->positiveInteger($query, 'per_page', 25);

        if ($perPage > 100) {
            throw new ApiException('per_page must be between 1 and 100.', 422);
        }

        $sort = is_string($query['sort'] ?? null) ? strtolower($query['sort']) : 'rating';
        if (!SongRepository::isSortable($sort)) {
            throw new ApiException(
                'sort must be one of: rating, artist, title, label.',
                422,
            );
        }

        $direction = is_string($query['direction'] ?? null)
            ? strtolower($query['direction'])
            : 'asc';
        if (!in_array($direction, ['asc', 'desc'], true)) {
            throw new ApiException('direction must be either asc or desc.', 422);
        }

        return $this->songs->paginate($search, $page, $perPage, $sort, $direction);
    }

    /**
     * GET /api/songs/{id}
     *
     * @return array<string, mixed>
     */
    public function show(int $id): array
    {
        $song = $this->songs->findById($id);

        if ($song === null) {
            throw new ApiException('Song not found.', 404);
        }

        return ['data' => $song];
    }

    /** @param array<string, mixed> $query */
    private function positiveInteger(array $query, string $key, int $default): int
    {
        if (!isset($query[$key]) || $query[$key] === '') {
            return $default;
        }

        $value = filter_var($query[$key], FILTER_VALIDATE_INT);

        if ($value === false || $value < 1) {
            throw new ApiException("{$key} must be a positive integer.", 422);
        }

        return $value;
    }
}
