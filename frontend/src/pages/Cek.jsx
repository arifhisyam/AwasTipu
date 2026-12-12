import { useState } from 'react'
import { useNavigate } from 'react-router'
import { Button } from '../components/Button'
import ErrorMessage from '../components/ErrorMessage'
import EmergencyLink from '../components/EmergencyLink'
import { ClipboardIcon, SpinnerIcon } from '../components/icons'
import useDocumentTitle from '../hooks/useDocumentTitle'
import { createCheck } from '../lib/api'

const MAX_LENGTH = 5000
const MIN_LENGTH = 3
const canReadClipboard = typeof navigator !== 'undefined' && !!navigator.clipboard?.readText

export default function Cek() {
  useDocumentTitle(null)
  const navigate = useNavigate()
  const [text, setText] = useState('')
  const [fieldError, setFieldError] = useState('')
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  async function handlePaste() {
    try {
      const pasted = await navigator.clipboard.readText()
      if (pasted) {
        setText(pasted.slice(0, MAX_LENGTH))
        setFieldError('')
      }
    } catch {
      setFieldError('Tidak bisa menempel otomatis. Tekan lama di kotak, lalu pilih "Tempel".')
    }
  }

  async function handleSubmit(event) {
    event.preventDefault()
    const trimmed = text.trim()

    if (trimmed.length < MIN_LENGTH) {
      setFieldError('Tempel pesan, link, nomor HP, atau nomor rekening yang ingin dicek.')
      return
    }

    setFieldError('')
    setError('')
    setLoading(true)
    try {
      const result = await createCheck(trimmed)
      navigate(`/hasil/${result.id}`, { state: { result } })
    } catch (err) {
      if (err.errors?.text?.[0]) {
        setFieldError(err.errors.text[0])
      } else {
        setError(err.message)
      }
      setLoading(false)
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1 className="text-3xl font-bold leading-tight sm:text-4xl">Cek dulu sebelum klik atau transfer</h1>
        <p className="mt-2 text-lg text-slate-800">
          Dapat pesan yang mencurigakan? Tempel di bawah ini. Kami bantu menilai risikonya.
        </p>
      </div>

      <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4" aria-busy={loading}>
        <div className="flex flex-col gap-2">
          <div className="flex items-end justify-between gap-2">
            <label htmlFor="message" className="text-xl font-semibold">
              Tempel pesan di sini
            </label>
            {canReadClipboard && (
              <button
                type="button"
                onClick={handlePaste}
                disabled={loading}
                className="inline-flex min-h-11 items-center gap-1 rounded-lg px-3 py-2 font-semibold text-blue-800 hover:bg-blue-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"
              >
                <ClipboardIcon className="h-5 w-5" />
                Tempel
              </button>
            )}
          </div>
          <p id="message-help" className="text-slate-800">
            Boleh berupa isi pesan WhatsApp/SMS, link, nomor HP, atau nomor rekening.
          </p>
          <textarea
            id="message"
            name="text"
            rows={8}
            maxLength={MAX_LENGTH}
            value={text}
            onChange={(e) => {
              setText(e.target.value)
              if (fieldError) setFieldError('')
            }}
            disabled={loading}
            aria-describedby={`message-help message-count${fieldError ? ' message-error' : ''}`}
            aria-invalid={fieldError ? 'true' : undefined}
            placeholder="Contoh: Selamat! Anda menang undian Rp10 juta. Transfer biaya admin ke rek BRI 12345678…"
            className={`w-full rounded-xl border-2 bg-white p-4 text-lg leading-relaxed placeholder:text-slate-500 focus:outline-none focus:ring-4 disabled:bg-slate-100 ${
              fieldError ? 'border-risk-high focus:ring-red-200' : 'border-slate-400 focus:border-blue-700 focus:ring-blue-200'
            }`}
          />
          <div className="flex justify-between gap-2 text-sm">
            <span id="message-error" className="font-semibold text-red-800" role={fieldError ? 'alert' : undefined}>
              {fieldError}
            </span>
            <span id="message-count" className="shrink-0 text-slate-700">
              {text.length.toLocaleString('id-ID')}/{MAX_LENGTH.toLocaleString('id-ID')}
            </span>
          </div>
        </div>

        {error && <ErrorMessage title="Pengecekan gagal" message={error} />}

        <Button type="submit" disabled={loading} className="text-xl sm:self-start">
          {loading ? (
            <>
              <SpinnerIcon className="h-6 w-6" />
              Sedang mengecek…
            </>
          ) : (
            'Cek Sekarang'
          )}
        </Button>
        {loading && (
          <p role="status" className="text-slate-800">
            Mohon tunggu, biasanya hanya beberapa detik.
          </p>
        )}
      </form>

      <section className="rounded-xl bg-blue-50 p-4 text-blue-950" aria-labelledby="tips-title">
        <h2 id="tips-title" className="text-lg font-semibold">
          Ingat selalu
        </h2>
        <ul className="mt-2 list-disc space-y-1 pl-5">
          <li>Jangan pernah memberi kode OTP atau PIN kepada siapa pun, termasuk yang mengaku petugas bank.</li>
          <li>Hadiah asli tidak meminta Anda transfer &quot;biaya admin&quot; lebih dulu.</li>
        </ul>
      </section>

      <EmergencyLink />
    </div>
  )
}
