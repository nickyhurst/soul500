import SongRow from './SongRow.jsx';
import SortableHeader from './SortableHeader.jsx';

const COLUMNS = [
  { label: 'Rank', column: 'rating' },
  { label: 'Artist', column: 'artist' },
  { label: 'Song', column: 'title' },
  { label: 'Label', column: 'label' },
];

export default function SongTable({ collection, songs, sort, direction, onSort, isLoading, hasSearch }) {
  return (
    <div className="table-wrapper" aria-busy={isLoading}>
      <table className={collection.account ? "song-table tracking" : "song-table"}>
        <thead>
          <tr>
            {COLUMNS.map(({ label, column }) => (
              <SortableHeader
                key={column}
                label={label}
                column={column}
                sort={sort}
                direction={direction}
                onSort={onSort}
              />
            ))}
            {collection.account && <th scope="col">Owned</th>}
          </tr>
        </thead>
        <tbody>
          {songs.map((song) => (
            <SongRow key={song.id} song={song} collection={collection} />
          ))}

          {songs.length === 0 && !isLoading && (
            <tr>
              <td className="empty-state" colSpan={collection.account ? 5 : 4}>
                {hasSearch ? 'No matching singles found.' : 'No singles found.'}
              </td>
            </tr>
          )}

          {songs.length === 0 && isLoading && (
            <tr>
              <td className="empty-state" colSpan={collection.account ? 5 : 4}>
                Loading…
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}
