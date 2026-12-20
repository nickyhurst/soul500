import { getPageNumbers } from '../utils/pagination.js';

export default function Pagination({ meta, onPageChange }) {
  const { page, total, total_pages: totalPages, from, to } = meta;

  if (total === 0) {
    return <p className="results-summary">Showing 0 to 0 of 0 singles</p>;
  }

  return (
    <div className="pagination-row">
      <p className="results-summary">
        Showing {from} to {to} of {total} singles
      </p>

      <nav className="pagination" aria-label="Song pages">
        <button
          type="button"
          disabled={page <= 1}
          onClick={() => onPageChange(page - 1)}
        >
          Previous
        </button>

        {getPageNumbers(page, totalPages).map((pageNumber, index) =>
          pageNumber === '…' ? (
            <span key={`ellipsis-${index}`} className="pagination-ellipsis" aria-hidden="true">
              …
            </span>
          ) : (
            <button
              key={pageNumber}
              type="button"
              className={pageNumber === page ? 'is-current' : undefined}
              aria-current={pageNumber === page ? 'page' : undefined}
              onClick={() => onPageChange(pageNumber)}
            >
              {pageNumber}
            </button>
          ),
        )}

        <button
          type="button"
          disabled={page >= totalPages}
          onClick={() => onPageChange(page + 1)}
        >
          Next
        </button>
      </nav>
    </div>
  );
}
