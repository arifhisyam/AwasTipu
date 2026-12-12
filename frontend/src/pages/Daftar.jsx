import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router'
import { Button } from '../components/Button'
import ErrorMessage from '../components/ErrorMessage'
import FormField from '../components/FormField'
import { SpinnerIcon } from '../components/icons'
import useAuth from '../hooks/useAuth'
import useDocumentTitle from '../hooks/useDocumentTitle'

export default function Daftar() {
  useDocumentTitle('Daftar')
  const { user, register } = useAuth()
  const navigate = useNavigate()
  const from = useLocation().state?.from
  const [form, setForm] = useState({ name: '', email: '', password: '', passwordConfirmation: '' })
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  if (user && !loading) return <Navigate to={from?.pathname || '/'} replace state={from?.state} />

  const update = (field) => (e) => setForm((f) => ({ ...f, [field]: e.target.value }))

  async function handleSubmit(event) {
    event.preventDefault()
    setErrors({})
    setError('')
    if (form.password !== form.passwordConfirmation) {
      setErrors({ password_confirmation: ['Ulangi kata sandi tidak sama.'] })
      return
    }
    setLoading(true)
    try {
      await register(form)
      navigate(from?.pathname || '/', { replace: true, state: from?.state })
    } catch (err) {
      setErrors(err.errors || {})
      if (!Object.keys(err.errors || {}).length) setError(err.message)
      setLoading(false)
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1 className="text-3xl font-bold">Daftar akun</h1>
        <p className="mt-2 text-lg">Akun diperlukan untuk mengirim laporan penipuan. Mengecek pesan tetap bisa tanpa akun.</p>
      </div>

      <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4" aria-busy={loading}>
        <FormField id="name" label="Nama" autoComplete="name" value={form.name} onChange={update('name')} error={errors.name?.[0]} required />
        <FormField
          id="email"
          label="Email"
          type="email"
          autoComplete="email"
          inputMode="email"
          value={form.email}
          onChange={update('email')}
          error={errors.email?.[0]}
          required
        />
        <FormField
          id="password"
          label="Kata sandi"
          help="Minimal 8 karakter."
          type="password"
          autoComplete="new-password"
          value={form.password}
          onChange={update('password')}
          error={errors.password?.[0]}
          required
        />
        <FormField
          id="password_confirmation"
          label="Ulangi kata sandi"
          type="password"
          autoComplete="new-password"
          value={form.passwordConfirmation}
          onChange={update('passwordConfirmation')}
          error={errors.password_confirmation?.[0]}
          required
        />
        {error && <ErrorMessage title="Gagal mendaftar" message={error} />}
        <Button type="submit" disabled={loading} className="sm:self-start">
          {loading && <SpinnerIcon className="h-6 w-6" />}
          {loading ? 'Memproses…' : 'Daftar'}
        </Button>
      </form>

      <p className="text-lg">
        Sudah punya akun?{' '}
        <Link to="/masuk" state={{ from }} className="font-semibold text-blue-800 underline underline-offset-4">
          Masuk di sini
        </Link>
      </p>
    </div>
  )
}
