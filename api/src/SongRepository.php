<?php

declare(strict_types=1);

namespace App;

use PDO;

final readonly class SongRepository
{
    /** Columns the API is allowed to sort by. Never interpolate user input directly. */
    private const SORTABLE_COLUMNS = [
        'rating' => 'rating',
        'artist' => 'artist',
        'band' => 'artist',
        'title' => 'title',
        'song' => 'title',
        'label' => 'label',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public static function isSortable(string $column): bool
    {
        return isset(self::SORTABLE_COLUMNS[$column]);
    }

    /**
     * @return array{
     *     data: list<array{id: int, rating: int, artist: string, title: string, label: string}>,
     *     meta: array{page: int, per_page: int, total: int, total_pages: int, from: int, to: int}
     * }
     */
    public function paginate(
        string $search,
        int $page,
        int $perPage,
        string $sort,
        string $direction,
    ): array {
        [$whereSql, $parameters] = $this->searchClause($search);
        $filter = $_GET['collection'] ?? 'all';
        if ($filter !== 'all') {
            if (!in_array($filter, ['owned', 'missing'], true)) {
                throw new ApiException('Unknown collection filter.');
            }
            Collector::start();
            if (!isset($_SESSION['id'])) {
                throw new ApiException('Sign in again to view your collection.', 401);
            }
            $whereSql .= $whereSql === '' ? ' WHERE ' : ' AND ';
            $whereSql .= $filter === 'missing' ? 'NOT EXISTS' : 'EXISTS';
            $whereSql .= ' (SELECT 1 FROM collection_items WHERE collector_id = :collector AND song_id = songs.id)';
            $parameters[':collector'] = (string) $_SESSION['id'];
        }

        $countStatement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM songs {$whereSql}",
        );
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();

        $sortColumn = self::SORTABLE_COLUMNS[$sort];
        $sortDirection = $direction === 'desc' ? 'DESC' : 'ASC';
        $offset = ($page - 1) * $perPage;

        // A stable secondary sort keeps pages consistent when the chosen
        // column contains duplicate artists, titles or labels.
        $statement = $this->pdo->prepare(
            "SELECT id, rating, artist, title, label
             FROM songs
             {$whereSql}
             ORDER BY {$sortColumn} {$sortDirection}, rating ASC
             LIMIT :limit OFFSET :offset",
        );

        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $songs = array_map(
            static fn (array $song): array => self::normaliseSong($song),
            $statement->fetchAll(),
        );

        return [
            'data' => $songs,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total === 0 ? 0 : (int) ceil($total / $perPage),
                'from' => $songs === [] ? 0 : $offset + 1,
                'to' => $songs === [] ? 0 : $offset + count($songs),
            ],
        ];
    }

    /** @return array{id: int, rating: int, artist: string, title: string, label: string}|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, rating, artist, title, label FROM songs WHERE id = :id',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $song = $statement->fetch();

        return $song === false ? null : self::normaliseSong($song);
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private function searchClause(string $search): array
    {
        $search = trim($search);

        if ($search === '') {
            return ['', []];
        }

        // Escape LIKE wildcards in the user's search term. '!' is used as
        // the escape character because it behaves consistently in MySQL.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        $pattern = '%' . $escaped . '%';

        return [
            "WHERE (
                CAST(rating AS CHAR) LIKE :search_rating ESCAPE '!'
                OR artist LIKE :search_artist ESCAPE '!'
                OR title LIKE :search_title ESCAPE '!'
                OR label LIKE :search_label ESCAPE '!'
            )",
            [
                ':search_rating' => $pattern,
                ':search_artist' => $pattern,
                ':search_title' => $pattern,
                ':search_label' => $pattern,
            ],
        ];
    }

    /**
     * PDO/MySQL may return integer columns as strings depending on the
     * driver settings, so the API normalises them before encoding JSON.
     *
     * @param array<string, mixed> $song
     * @return array{id: int, rating: int, artist: string, title: string, label: string}
     */
    private static function normaliseSong(array $song): array
    {
        return [
            'id' => (int) $song['id'],
            'rating' => (int) $song['rating'],
            'artist' => (string) $song['artist'],
            'title' => (string) $song['title'],
            'label' => (string) $song['label'],
        ];
    }
}
