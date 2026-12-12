import { useEffect, useState } from 'react'

/**
 * Loads data from the API for a given `key` (e.g. "pending:1" or a report id).
 * `load` is called whenever the key changes or `reload()` is used.
 * Results from an earlier key/attempt are ignored, so fast clicking never shows stale data.
 */
export default function useApiData(key, load) {
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState(null)

  useEffect(() => {
    let cancelled = false
    load()
      .then((data) => !cancelled && setState({ key, attempt, status: 'ready', data, error: null }))
      .catch((error) => !cancelled && setState({ key, attempt, status: 'error', data: null, error }))

    return () => {
      cancelled = true
    }
    // `load` is a new function every render; the key decides when to refetch.
  }, [key, attempt]) // eslint-disable-line react-hooks/exhaustive-deps

  const current = state && state.key === key && state.attempt === attempt ? state : null

  return {
    status: current?.status ?? 'loading',
    data: current?.data ?? null,
    error: current?.error ?? null,
    reload: () => setAttempt((n) => n + 1),
    /** Replace the loaded data (e.g. with the API response after approve/reject). */
    setData: (data) => setState({ key, attempt, status: 'ready', data, error: null }),
  }
}
