import { Link, NavLink, useNavigate } from 'react-router'
import useAuth from '../hooks/useAuth'
import { ShieldIcon } from './icons'

const navLink = ({ isActive }) =>
  `inline-flex min-h-11 items-center rounded-lg px-3 py-2 font-semibold focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300 ${
    isActive ? 'bg-blue-50 text-blue-900' : 'text-slate-900 hover:bg-slate-100'
  }`

export default function Layout({ children }) {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  async function handleLogout() {
    // Leave the page first: otherwise a login-only page would redirect to /masuk
    // (and remember itself as the page to return to) the moment the user is cleared.
    navigate('/', { replace: true })
    await logout()
  }

  return (
    <div className="flex min-h-screen flex-col bg-slate-50 text-base text-slate-900">
      <header className="border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-2xl flex-wrap items-center justify-between gap-x-2 gap-y-1 px-4 py-2">
          <Link to="/" className="flex items-center gap-2 rounded-lg py-1 pr-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300">
            <ShieldIcon className="h-8 w-8 text-blue-700" />
            <span className="text-xl font-bold">AwasTipu</span>
          </Link>
          <nav aria-label="Menu utama" className="flex flex-wrap items-center gap-1">
            <NavLink to="/darurat" className={navLink}>
              Darurat
            </NavLink>
            <NavLink to="/lapor" className={navLink}>
              Lapor
            </NavLink>
            {user ? (
              <>
                {user.is_admin && (
                  <NavLink to="/admin" className={navLink}>
                    Admin
                  </NavLink>
                )}
                <NavLink to="/laporan-saya" className={navLink}>
                  Laporan saya
                </NavLink>
                <button type="button" onClick={handleLogout} className={navLink({ isActive: false })}>
                  Keluar
                </button>
              </>
            ) : (
              <NavLink to="/masuk" className={navLink}>
                Masuk
              </NavLink>
            )}
          </nav>
        </div>
      </header>

      <main className="mx-auto w-full max-w-2xl flex-1 px-4 py-6 sm:py-10">{children}</main>

      <footer className="border-t border-slate-200 bg-white">
        <p className="mx-auto max-w-2xl px-4 py-4 text-sm text-slate-700">
          AwasTipu membantu menilai risiko sebuah pesan, bukan memberi kepastian. Jika ragu, hubungi
          pihak resmi lewat nomor atau aplikasi resminya.
        </p>
      </footer>
    </div>
  )
}
