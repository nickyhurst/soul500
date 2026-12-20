export default function StatusMessage({ error, onRetry }) {
  return (
    <div className="status-message" role="alert">
      <p>
        <strong>Couldn’t load the songs.</strong>
      </p>
      <p>{error.message}</p>
      
      <button type="button" onClick={onRetry}>
        Try again
      </button>
    </div>
  );
}
