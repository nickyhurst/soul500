import { useCallback, useEffect, useState } from 'react';
import { fetchSongs } from '../services/songsApi.js';

const EMPTY_META = {
  page: 1,
  per_page: 25,
  total: 0,
  total_pages: 0,
  from: 0,
  to: 0,
};

/**
 * Owns the API request lifecycle for the song table: loading, errors,
 * cancellation of stale requests, and manual retries.
 */
export function useSongs({ filter, revision, search, page, perPage, sort, direction }) {
  const [songs, setSongs] = useState([]);
  const [meta, setMeta] = useState(EMPTY_META);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState(null);
  const [reloadCount, setReloadCount] = useState(0);

  const reload = useCallback(() => setReloadCount((count) => count + 1), []);

  useEffect(() => {
    const controller = new AbortController();

    async function loadSongs() {
      setIsLoading(true);
      setError(null);

      try {
        const result = await fetchSongs(
          { collection: filter, search, page, perPage, sort, direction },
          controller.signal,
        );
        setSongs(result.data);
        setMeta(result.meta);
      } catch (requestError) {
        if (requestError.name !== 'AbortError') {
          setError(requestError);
        }
      } finally {
        if (!controller.signal.aborted) {
          setIsLoading(false);
        }
      }
    }

    loadSongs();
    return () => controller.abort();
  }, [filter, revision, search, page, perPage, sort, direction, reloadCount]);

  return { songs, meta, isLoading, error, reload };
}
