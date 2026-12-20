export default function SongRow({ song, collection }) {
  const { account, busy, update } = collection;
  return (
    <tr>
      <td>{song.rating}</td>
      <td>{song.artist}</td>
      <td>{song.title}</td>
      <td>{song.label}</td>
      {account && <td className="own">
        <label>
          <input type="checkbox" aria-label={'7-inch single in collection: ' + song.artist + ' - ' + song.title}
            checked={account.owned.includes(song.id)} disabled={busy}
            onChange={e => update('collection', { song: song.id, owned: e.target.checked })} />
        </label>
      </td>}
    </tr>
  );
}
