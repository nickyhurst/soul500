const PAGE_SIZE_OPTIONS = [10, 25, 50, 100];

export default function TableToolbar({ search, onSearchChange, perPage, onPerPageChange }) {
  return (
    <div className="table-toolbar">
      <label className="page-size">

        <select
          value={perPage}
          onChange={(event) => onPerPageChange(Number(event.target.value))}
        >
          {PAGE_SIZE_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>
        per page
      </label>

      <label className="search-box">
        <svg viewBox="0 0 24 24" aria-hidden="true" width="21" fill="none" stroke="currentColor" strokeWidth="2">
          <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>
        </svg>
        <input aria-label="Search by artist, song or label"
          type="search"
          value={search}
          placeholder="Search artist, song or label…"
          onChange={(event) => onSearchChange(event.target.value)}
        />
      </label>
    </div>
  );
}
