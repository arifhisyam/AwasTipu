import { useState } from 'react'
import { useLocation } from 'react-router'
import { Button, ButtonLink } from '../components/Button'
import ErrorMessage from '../components/ErrorMessage'
import EvidencePicker from '../components/EvidencePicker'
import FormField from '../components/FormField'
import { SpinnerIcon } from '../components/icons'
import StatusBadge from '../components/StatusBadge'
import useDocumentTitle from '../hooks/useDocumentTitle'
import { createReport } from '../lib/api'
import { validateFiles } from '../lib/evidence'

const TYPES = [
  { value: 'phone', label: 'Nomor HP / WhatsApp', field: 'Nomor HP', placeholder: 'Contoh: 0812-3456-7890', inputMode: 'tel' },
  { value: 'account', label: 'Nomor rekening', field: 'Nomor rekening', placeholder: 'Contoh: 1234567890', inputMode: 'numeric' },
  { value: 'link', label: 'Link / alamat situs', field: 'Link', placeholder: 'Contoh: bit.ly/hadiah-palsu', inputMode: 'url' },
]

const MODUS = [
  { value: 'hadiah', label: 'Hadiah / undian palsu' },
  { value: 'belanja', label: 'Belanja online' },
  { value: 'investasi', label: 'Investasi bodong' },
  { value: 'lainnya', label: 'Lainnya' },
]

const OTHER = 'other'

function fromEntity(entity) {
  return {
    entityType: entity.type,
    entityValue: entity.display,
    bankName: entity.bank_name || '',
  }
}

function RadioCard({ name, value, checked, onChange, children, disabled }) {
  return (
    <label
      className={`flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 bg-white px-4 py-3 text-lg focus-within:ring-4 focus-within:ring-blue-300 ${
        checked ? 'border-blue-700 bg-blue-50' : 'border-slate-300'
      }`}
    >
      <input type="radio" name={name} value={value} checked={checked} onChange={onChange} disabled={disabled} className="h-5 w-5 accent-blue-700" />
      <span>{children}</span>
    </label>
  )
}

export default function Lapor() {
  useDocumentTitle('Laporkan penipuan')
  const found = useLocation().state?.entities || []

  const [choice, setChoice] = useState(found.length ? 0 : OTHER)
  const [form, setForm] = useState(() => ({
    entityType: 'phone',
    entityValue: '',
    bankName: '',
    ...(found[0] ? fromEntity(found[0]) : {}),
    modus: '',
    description: '',
  }))
  const [files, setFiles] = useState([])
  const [errors, setErrors] = useState({})
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)
  const [sent, setSent] = useState(null)

  const FIELD_ERRORS = { entityType: 'entity_type', entityValue: 'entity_value', bankName: 'bank_name', modus: 'modus', description: 'description' }
  const set = (patch) => {
    setForm((f) => ({ ...f, ...patch }))
    setErrors((e) => {
      const next = { ...e }
      Object.keys(patch).forEach((key) => delete next[FIELD_ERRORS[key]])
      return next
    })
  }
  const type = TYPES.find((t) => t.value === form.entityType) || TYPES[0]
  const fileError =
    errors.evidences?.[0] || Object.entries(errors).find(([key]) => key.startsWith('evidences.'))?.[1]?.[0]

  function choose(index) {
    setChoice(index)
    setErrors({})
    set(index === OTHER ? { entityType: 'phone', entityValue: '', bankName: '' } : fromEntity(found[index]))
  }

  function validate() {
    const next = {}
    if (!form.entityValue.trim()) next.entity_value = [`Isi ${type.field.toLowerCase()} yang dilaporkan.`]
    if (!form.modus) next.modus = ['Pilih jenis penipuan.']
    if (form.description.trim().length < 20) next.description = ['Ceritakan kejadiannya minimal 20 karakter.']
    if (!files.length) next.evidences = ['Lampirkan minimal 1 tangkapan layar sebagai bukti.']
    else if (validateFiles(files)) next.evidences = [validateFiles(files)]
    return next
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setError('')
    const clientErrors = validate()
    setErrors(clientErrors)
    if (Object.keys(clientErrors).length) return

    setLoading(true)
    try {
      setSent(
        await createReport({
          ...form,
          bankName: form.entityType === 'account' ? form.bankName.trim() : '',
          entityValue: form.entityValue.trim(),
          description: form.description.trim(),
          evidences: files,
        }),
      )
      window.scrollTo(0, 0)
    } catch (err) {
      setErrors(err.errors || {})
      if (!Object.keys(err.errors || {}).length) setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  if (sent) {
    return (
      <div className="flex flex-col gap-6">
        <section role="status" className="rounded-2xl border-4 border-risk-low bg-green-50 p-5">
          <h1 className="text-2xl font-bold text-green-950">Terima kasih, laporan Anda sudah terkirim</h1>
          <p className="mt-3 text-lg text-green-950">
            {sent.entity.type_label} <strong className="break-all">{sent.entity.display}</strong>
          </p>
          <p className="mt-3">
            <StatusBadge status={sent.status} label={sent.status_label} />
          </p>
          <p className="mt-3 text-lg text-green-950">
            Admin akan memeriksa laporan dan buktinya. Setelah disetujui, laporan ini membantu orang lain yang mengecek
            nomor atau link yang sama. Identitas Anda tidak ditampilkan ke publik.
          </p>
        </section>
        <div className="flex flex-col gap-3 sm:flex-row">
          <ButtonLink to="/laporan-saya">Lihat laporan saya</ButtonLink>
          <ButtonLink to="/" variant="secondary">
            Cek pesan lain
          </ButtonLink>
        </div>
      </div>
    )
  }

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1 className="text-3xl font-bold">Laporkan penipuan</h1>
        <p className="mt-2 text-lg text-slate-800">
          Laporan Anda akan diperiksa admin dulu. Setelah disetujui, laporan ini membantu orang lain lebih waspada.
        </p>
      </div>

      <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-6" aria-busy={loading}>
        {found.length > 0 && (
          <fieldset className="flex flex-col gap-2">
            <legend className="mb-1 text-lg font-semibold">Pilih yang ingin dilaporkan</legend>
            {found.map((entity, index) => (
              <RadioCard key={`${entity.type}-${entity.value}`} name="found" value={index} checked={choice === index} onChange={() => choose(index)} disabled={loading}>
                <span className="block text-sm font-semibold text-slate-700">{entity.type_label}</span>
                <span className="break-all font-semibold">{entity.display}</span>
              </RadioCard>
            ))}
            <RadioCard name="found" value={OTHER} checked={choice === OTHER} onChange={() => choose(OTHER)} disabled={loading}>
              Isi sendiri
            </RadioCard>
          </fieldset>
        )}

        {choice === OTHER && (
          <fieldset className="flex flex-col gap-2">
            <legend className="mb-1 text-lg font-semibold">Apa yang ingin dilaporkan?</legend>
            {TYPES.map((t) => (
              <RadioCard key={t.value} name="entity_type" value={t.value} checked={form.entityType === t.value} onChange={() => set({ entityType: t.value })} disabled={loading}>
                {t.label}
              </RadioCard>
            ))}
            {errors.entity_type && <p className="font-semibold text-red-800">{errors.entity_type[0]}</p>}
          </fieldset>
        )}

        <FormField
          id="entity_value"
          label={type.field}
          placeholder={type.placeholder}
          inputMode={type.inputMode}
          value={form.entityValue}
          onChange={(e) => set({ entityValue: e.target.value })}
          readOnly={choice !== OTHER}
          disabled={loading}
          error={errors.entity_value?.[0]}
        />

        {form.entityType === 'account' && (
          <FormField
            id="bank_name"
            label="Nama bank (jika tahu)"
            placeholder="Contoh: BRI, BCA, Mandiri"
            value={form.bankName}
            onChange={(e) => set({ bankName: e.target.value })}
            disabled={loading}
            error={errors.bank_name?.[0]}
          />
        )}

        <fieldset className="flex flex-col gap-2">
          <legend className="mb-1 text-lg font-semibold">Jenis penipuan</legend>
          {MODUS.map((m) => (
            <RadioCard key={m.value} name="modus" value={m.value} checked={form.modus === m.value} onChange={() => set({ modus: m.value })} disabled={loading}>
              {m.label}
            </RadioCard>
          ))}
          {errors.modus && (
            <p role="alert" className="font-semibold text-red-800">
              {errors.modus[0]}
            </p>
          )}
        </fieldset>

        <div className="flex flex-col gap-1">
          <label htmlFor="description" className="text-lg font-semibold">
            Ceritakan kejadiannya
          </label>
          <p id="description-help" className="text-slate-800">
            Misalnya: bagaimana Anda dihubungi, apa yang diminta, dan apakah sudah transfer. Jangan tulis PIN, kode OTP, atau
            kata sandi.
          </p>
          <textarea
            id="description"
            rows={5}
            maxLength={2000}
            value={form.description}
            onChange={(e) => set({ description: e.target.value })}
            disabled={loading}
            aria-invalid={errors.description ? 'true' : undefined}
            aria-describedby={`description-help${errors.description ? ' description-error' : ''}`}
            className={`w-full rounded-xl border-2 bg-white p-4 text-lg focus:outline-none focus:ring-4 ${
              errors.description ? 'border-risk-high focus:ring-red-200' : 'border-slate-400 focus:border-blue-700 focus:ring-blue-200'
            }`}
          />
          {errors.description && (
            <p id="description-error" className="font-semibold text-red-800">
              {errors.description[0]}
            </p>
          )}
        </div>

        <EvidencePicker
          files={files}
          onChange={(next) => {
            setFiles(next)
            setErrors((e) => ({ ...e, evidences: validateFiles(next) ? [validateFiles(next)] : undefined }))
          }}
          error={fileError}
          disabled={loading}
        />

        {error && <ErrorMessage title="Laporan gagal dikirim" message={error} />}

        <Button type="submit" disabled={loading} className="text-xl sm:self-start">
          {loading && <SpinnerIcon className="h-6 w-6" />}
          {loading ? 'Mengirim laporan…' : 'Kirim Laporan'}
        </Button>
      </form>
    </div>
  )
}
