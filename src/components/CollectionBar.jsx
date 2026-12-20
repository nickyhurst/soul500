import { useEffect, useState } from 'react';

export function useCollection() {
  const [account, setAccount] = useState(null);
  const [busy, setBusy] = useState(true);
  const [message, setMessage] = useState('');
  const [mode, setMode] = useState('');
  useEffect(() => {
    const controller = new AbortController();
    update('collection', null, controller.signal);
    return () => controller.abort();
  }, []);

  async function update(path, body, signal) {
    setBusy(true);
    setMessage('');
    try {
      const response = await fetch('/api/' + path, {
        signal, cache: 'no-store',
        ...(body && {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Soul-Chart': '1' },
          body: JSON.stringify({ ...body, token: account?.token }),
        }),
      });
      const result = await response.json();
      if (!response.ok) {
        if (response.status === 401) setAccount(null);
        setMessage(result.error.message);
        return;
      }
      setAccount(result.data);
      setMode('');
    } catch {
      if (!signal?.aborted) setMessage('Collection unavailable. Refresh to check your changes.');
    } finally {
      if (!signal?.aborted) setBusy(false);
    }
  }
  return { account, busy, message, mode, update, open(next) { setMode(next); setMessage(''); } };
}

export default function CollectionBar({ collection, filter, onFilter }) {
  const { account, busy, mode, open, update, message } = collection;
  const register = mode === 'register';
  return (
    <div className="collection-bar">
      {account ? <>
        <div className="collector">
          <strong>{account.username}</strong>
          <progress value={account.owned.length} max="500" aria-label="Collection progress" />
          <span aria-live="polite">{account.owned.length} / 500 singles collected</span>
          <button disabled={busy} onClick={() => update('logout', {})}>Sign out</button>
        </div>
        <div className="filters">
          {Object.entries({all:'All singles', owned:'My collection', missing:'Still needed'}).map(([key, label]) =>
            <button key={key} aria-pressed={filter === key} onClick={() => onFilter(key)}>{label}</button>
          )}
        </div>
      </> : mode ? (
        <form key={mode} method="post" onSubmit={event => {
          event.preventDefault();
          update(mode, Object.fromEntries(new FormData(event.currentTarget)));
        }}>
          <label>Username<input name="username" required autoComplete="username" maxLength={32} /></label>
          <label>Password<input type="password" required name="password" autoComplete={register ? 'new-password' : 'current-password'} /></label>
          <button className="primary" disabled={busy}>{register ? 'Create account' : 'Sign in'}</button>
          <button type="button" disabled={busy} onClick={() => open('')}>Cancel</button>
          {register && <small>Use 3–32 letters, digits, underscores or hyphens for your username and at least 12 characters for your password. Save your login details. There is no password reset yet.</small>}
        </form>
      ) : <div className="collector">
        <strong>Track your 7-inch singles</strong>
        <button disabled={busy} onClick={() => open('login')}>Sign in</button>
        <button className="primary" disabled={busy} onClick={() => open('register')}>Create account</button>
      </div>}
      {message && <p role="alert">{message}</p>}
    </div>
  );
}
