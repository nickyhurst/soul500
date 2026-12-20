const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL ?? '/api').replace(/\/$/, '');

/**
 * Fetch one page of songs from the PHP API.
 *
 * @param {{search: string, page: number, perPage: number,
 *          sort: string, direction: 'asc'|'desc'}} params
 * @param {AbortSignal} [signal]
 */
export async function fetchSongs({ collection, search, page, perPage, sort, direction }, signal) {
  const query = new URLSearchParams({
    collection,
    page: String(page),
    per_page: String(perPage),
    sort,
    direction,
  });

  if (search.trim()) {
    query.set('search', search.trim());
  }

  const response = await fetch(`${API_BASE_URL}/songs?${query}`, {
    headers: { Accept: 'application/json' },
    signal,
  });

  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    throw new Error(payload?.error?.message ?? `The API returned HTTP ${response.status}.`);
  }

  if (!Array.isArray(payload?.data)) {
    throw new Error('The songs API did not return a song list. Check PHP and routing at /api/health.');
  }

  return payload;
}
