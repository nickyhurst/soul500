export default function SortableHeader({ label, column, sort, direction, onSort }) {
  const isActive = sort === column;
  const ariaSort = isActive ? (direction === 'asc' ? 'ascending' : 'descending') : undefined;
  const indicator = isActive ? (direction === 'asc' ? '▲' : '▼') : '↕';

  return (
    <th aria-sort={ariaSort}>
      <button type="button" className="sort-button" onClick={() => onSort(column)}>
        {label}
        <span className={isActive ? 'sort-indicator is-active' : 'sort-indicator'} aria-hidden="true">
          {indicator}
        </span>
      </button>
    </th>
  );
}
