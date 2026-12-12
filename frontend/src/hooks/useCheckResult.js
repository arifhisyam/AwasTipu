import { useEffect, useState } from 'react'
import { getCheck } from '../lib/api'

/**
 * Loads a check result. Uses the result passed from the check page when available
 * (no extra request), otherwise fetches it — e.g. when the page is refreshed or shared.
 */
export default function useCheckResult(id, initialResult) {
  const preloaded = initialResult?.id === id ? initialResult : null
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState(() =>
    preloaded ? { id, attempt: 0, status: 'ready', result: preloaded, error: null } : null,
  )

  useEffect(() => {
    if (preloaded && attempt === 0) return undefined

    let cancelled = false
    getCheck(id)
      .then((result) => !cancelled && setState({ id, attempt, status: 'ready', result, error: null }))
      .catch((error) => !cancelled && setState({ id, attempt, status: 'error', result: null, error }))

    return () => {
      cancelled = true
    }
  }, [id, attempt, preloaded])

  // State from another id or an earlier attempt means the current request is still loading.
  const current = state && state.id === id && state.attempt === attempt ? state : null

  return {
    status: current?.status ?? 'loading',
    result: current?.result ?? null,
    error: current?.error ?? null,
    reload: () => setAttempt((n) => n + 1),
  }
}
