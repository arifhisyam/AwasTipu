import { useCallback, useEffect, useMemo, useState } from 'react'
import { AuthContext } from '../context/authContext'
import * as api from '../lib/api'

export default function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  // With a saved token we must ask the server who we are before deciding.
  const [ready, setReady] = useState(() => !api.getToken())

  useEffect(() => {
    api.setUnauthorizedHandler(() => setUser(null))
    if (!api.getToken()) return

    api
      .getMe()
      .then(setUser)
      .catch(() => setUser(null))
      .finally(() => setReady(true))
  }, [])

  const login = useCallback(async (credentials) => setUser(await api.login(credentials)), [])
  const register = useCallback(async (data) => setUser(await api.register(data)), [])
  const logout = useCallback(async () => {
    try {
      await api.logout()
    } catch {
      // Even if the server is unreachable, the local token is already removed.
    }
    setUser(null)
  }, [])

  const value = useMemo(() => ({ user, ready, login, register, logout }), [user, ready, login, register, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
