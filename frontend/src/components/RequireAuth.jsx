import { Navigate, useLocation } from 'react-router'
import useAuth from '../hooks/useAuth'
import LoadingState from './LoadingState'

/** Sends guests to the login page and brings them back (with page state) afterwards. */
export default function RequireAuth({ children }) {
  const { user, ready } = useAuth()
  const location = useLocation()

  if (!ready) return <LoadingState message="Memeriksa akun…" />
  if (!user) return <Navigate to="/masuk" replace state={{ from: { pathname: location.pathname, state: location.state } }} />

  return children
}
