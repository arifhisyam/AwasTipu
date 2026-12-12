import { useEffect, useMemo } from 'react'
import { MAX_FILES } from '../lib/evidence'

const formatSize = (bytes) =>
  bytes < 1024 * 1024
    ? `${Math.max(1, Math.round(bytes / 1024)).toLocaleString('id-ID')} KB`
    : `${(bytes / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB`

export default function EvidencePicker({ files, onChange, error, disabled }) {
  const previews = useMemo(() => files.map((file) => ({ file, url: URL.createObjectURL(file) })), [files])

  useEffect(() => () => previews.forEach((p) => URL.revokeObjectURL(p.url)), [previews])

  function handleSelect(event) {
    const selected = Array.from(event.target.files || [])
    onChange([...files, ...selected])
    event.target.value = '' // allow selecting the same file again after removing it
  }

  return (
    <fieldset className="flex flex-col gap-2" aria-describedby={`evidence-help${error ? ' evidence-error' : ''}`}>
      <legend className="text-lg font-semibold">Bukti tangkapan layar</legend>
      <p id="evidence-help" className="text-slate-800">
        Lampirkan 1–{MAX_FILES} gambar (JPG, PNG, atau WEBP, maksimal 5 MB per gambar). Contoh: tangkapan layar chat
        atau bukti transfer.
      </p>

      {files.length < MAX_FILES && (
        <label
          className={`flex min-h-14 cursor-pointer items-center justify-center rounded-xl border-2 border-dashed px-4 py-4 text-lg font-semibold focus-within:ring-4 focus-within:ring-blue-300 ${
            error ? 'border-risk-high text-red-900' : 'border-slate-400 text-blue-800 hover:bg-blue-50'
          } ${disabled ? 'cursor-not-allowed opacity-60' : ''}`}
        >
          + Pilih gambar
          <input
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            onChange={handleSelect}
            disabled={disabled}
            className="sr-only"
          />
        </label>
      )}

      {previews.length > 0 && (
        <ul className="grid grid-cols-1 gap-2 sm:grid-cols-3">
          {previews.map(({ file, url }, index) => (
            <li key={url} className="flex items-center gap-3 rounded-xl bg-white p-2 ring-1 ring-slate-200 sm:flex-col sm:items-stretch">
              <img src={url} alt={`Bukti ${index + 1}`} className="h-20 w-20 rounded-lg object-cover sm:h-32 sm:w-full" />
              <div className="flex min-w-0 flex-1 flex-col gap-1">
                <span className="truncate text-sm">{file.name}</span>
                <span className="text-sm text-slate-700">{formatSize(file.size)}</span>
                <button
                  type="button"
                  onClick={() => onChange(files.filter((_, i) => i !== index))}
                  disabled={disabled}
                  className="min-h-11 self-start rounded-lg px-2 font-semibold text-red-800 hover:bg-red-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-red-200"
                >
                  Hapus
                </button>
              </div>
            </li>
          ))}
        </ul>
      )}

      {error && (
        <p id="evidence-error" role="alert" className="font-semibold text-red-800">
          {error}
        </p>
      )}
    </fieldset>
  )
}
