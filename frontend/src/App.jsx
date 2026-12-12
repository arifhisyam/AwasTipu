import { useEffect, useState } from 'react'
import { getHealth } from './lib/api'

// Temporary phase-1 page: shows whether the backend API is reachable.
function App() {
  const [state, setState] = useState({ status: 'loading', data: null })

  useEffect(() => {
    getHealth()
      .then((data) => setState({ status: 'ok', data }))
      .catch(() => setState({ status: 'error', data: null }))
  }, [])

  return (
    <main className="mx-auto flex min-h-screen max-w-xl flex-col justify-center gap-6 p-6 text-base text-slate-900">
      <header>
        <h1 className="text-3xl font-bold">AwasTipu</h1>
        <p className="mt-1 text-lg">Cek dulu sebelum klik atau transfer.</p>
      </header>

      <section aria-live="polite" className="rounded-xl border-2 border-slate-300 bg-white p-5">
        {state.status === 'loading' && <p className="text-xl">⏳ Menghubungkan ke server…</p>}

        {state.status === 'ok' && (
          <div className="flex flex-col gap-1">
            <p className="text-xl font-semibold text-risk-low">✅ API terhubung</p>
            <p>
              Database:{' '}
              {state.data?.database === 'ok' ? 'tersambung' : 'belum tersambung'}
            </p>
          </div>
        )}

        {state.status === 'error' && (
          <div className="flex flex-col gap-1">
            <p className="text-xl font-semibold text-risk-high">❌ API tidak terhubung</p>
            <p>Pastikan backend sudah dijalankan dengan perintah php artisan serve.</p>
          </div>
        )}
      </section>

      <div className="flex gap-2" aria-label="Contoh warna risiko">
        <span className="rounded-lg bg-risk-low px-3 py-2 font-semibold text-white">Rendah</span>
        <span className="rounded-lg bg-risk-medium px-3 py-2 font-semibold text-slate-900">Sedang</span>
        <span className="rounded-lg bg-risk-high px-3 py-2 font-semibold text-white">Tinggi</span>
      </div>
    </main>
  )
}

export default App
