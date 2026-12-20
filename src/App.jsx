import { useEffect, useState } from 'react';
import AppHeader from './components/AppHeader.jsx';
import Pagination from './components/Pagination.jsx';
import SongTable from './components/SongTable.jsx';
import StatusMessage from './components/StatusMessage.jsx';
import TableToolbar from './components/TableToolbar.jsx';
import { useSongs } from './hooks/useSongs.js';

import CollectionBar, { useCollection } from './components/CollectionBar.jsx';

export default function App() {
  const collection = useCollection();
  return <Chart key={collection.account?.token ?? 'guest'} collection={collection} />;
}

function Chart({ collection }) {
  const [filter, setFilter] = useState('all');
  const [searchInput, setSearchInput] = useState('');
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const [sort, setSort] = useState('rating');
  const [direction, setDirection] = useState('asc');

  // Wait briefly after typing before asking the API for filtered results.
  useEffect(() => {
    const timer = window.setTimeout(() => setSearch(searchInput.trim()), 300);
    return () => window.clearTimeout(timer);
  }, [searchInput]);

  const { songs, meta, isLoading, error, reload } = useSongs({
    filter, revision: filter === "all" ? 0 : collection.account.owned.length,
    search,
    page,
    perPage,
    sort,
    direction,
  });

  // If filtering leaves the current page beyond the last available page,
  // step back to a page that exists.
  useEffect(() => {
    if (page > Math.max(1, meta.total_pages)) {
      setPage(Math.max(1, meta.total_pages));
    }
  }, [meta.total_pages, page]);

  function handleSearchChange(value) {
    setSearchInput(value);
    setPage(1);
  }

  function handlePerPageChange(value) {
    setPerPage(value);
    setPage(1);
  }

  function handleSort(column) {
    setPage(1);
    if (column === sort) {
      setDirection((current) => (current === 'asc' ? 'desc' : 'asc'));
    } else {
      setSort(column);
      setDirection('asc');
    }
  }

  return (
    <main className="app-shell">
      <AppHeader />

      <section className="table-card" aria-label="Northern Soul Top 500 chart">
        <CollectionBar collection={collection} filter={filter} onFilter={value => { setFilter(value); setPage(1); }} />
        <TableToolbar
          search={searchInput}
          onSearchChange={handleSearchChange}
          perPage={perPage}
          onPerPageChange={handlePerPageChange}
        />

        {error ? (
          <StatusMessage error={error} onRetry={reload} />
        ) : (
          <>
            <SongTable collection={collection}
              songs={songs}
              sort={sort}
              direction={direction}
              onSort={handleSort}
              isLoading={isLoading}
              hasSearch={Boolean(search) || filter !== "all"}
            />
            <Pagination meta={meta} onPageChange={(next) => {
              setPage(next);
              document.querySelector(".table-card").scrollIntoView();
            }} />
          </>
        )}
      </section>
      <footer>&#9733; &nbsp; Keep the faith &nbsp; &#9733;</footer>
    </main>
  );
}
