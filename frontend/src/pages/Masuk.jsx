import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router'
import { Button } from '../components/Button'
import ErrorMessage from '../components/ErrorMessage'
import FormField from '../components/FormField'
import { SpinnerIcon } from '../components/icons'
import useAuth from '../hooks/useAuth'
import useDocumentTitle from '../hooks/useDocumentTitle'

export default function Masuk() {
  useDocumentTitle('Masuk')
  const { user, login } = useAuth()
  const navigate = useNavigate()
  const from = useLocation().state?.from
  const [form, setForm] = useState({ email: '', password: '' })
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  if (user && !loading) return <Navigate to={from?.pathname || '/'} replace state={from?.state} />

  const update = (field) => (e) => setForm((f) => ({ ...f, [field]: e.target.value }))

  async function handleSubmit(event) {
    event.preventDefault()
    setErrors({})
    setError('')
    setLoading(true)
    try {
      await login(form)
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
        <h1 className="text-3xl font-bold">Masuk</h1>
        {from && <p className="mt-2 text-lg">Silakan masuk dulu untuk melanjutkan.</p>}
      </div>

      <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4" aria-busy={loading}>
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
          type="password"
          autoComplete="current-password"
          value={form.password}
          onChange={update('password')}
          error={errors.password?.[0]}
          required
        />
        {error && <ErrorMessage title="Gagal masuk" message={error} />}
        <Button type="submit" disabled={loading} className="sm:self-start">
          {loading && <SpinnerIcon className="h-6 w-6" />}
          {loading ? 'Memproses…' : 'Masuk'}
        </Button>
      </form>

      <p className="text-lg">
        Belum punya akun?{' '}
        <Link to="/daftar" state={{ from }} className="font-semibold text-blue-800 underline underline-offset-4">
          Daftar di sini
        </Link>
      </p>
    </div>
  )
}
