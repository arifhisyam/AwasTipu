import useAuth from '../hooks/useAuth'
import { ButtonLink } from './Button'
import RequireAuth from './RequireAuth'

/** Admin-only pages. The backend checks the role too; this only keeps the UI tidy. */
export default function RequireAdmin({ children }) {
  const { user } = useAuth()

  return (
    <RequireAuth>
      {user?.is_admin ? (
        children
      ) : (
        <div className="flex flex-col items-start gap-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
          <h1 className="text-2xl font-bold">Halaman khusus admin</h1>
          <p className="text-lg">Akun Anda tidak punya akses ke halaman ini.</p>
          <ButtonLink to="/">Kembali ke beranda</ButtonLink>
        </div>
      )}
    </RequireAuth>
  )
}
