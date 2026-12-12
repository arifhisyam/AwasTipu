import { useEffect, useState } from 'react'
import { getEvidenceUrl } from '../lib/api'
import { SpinnerIcon } from './icons'

/** Evidence image from private storage (fetched with the login token, shown via an object URL). */
export default function EvidenceImage({ evidenceId, index }) {
  const [state, setState] = useState({ id: null, url: null, failed: false })

  useEffect(() => {
    let cancelled = false
    let objectUrl = null

    getEvidenceUrl(evidenceId)
      .then((url) => {
        objectUrl = url
        if (cancelled) URL.revokeObjectURL(url)
        else setState({ id: evidenceId, url, failed: false })
      })
      .catch(() => !cancelled && setState({ id: evidenceId, url: null, failed: true }))

    return () => {
      cancelled = true
      if (objectUrl) URL.revokeObjectURL(objectUrl)
    }
  }, [evidenceId])

  const current = state.id === evidenceId ? state : null
  const label = `Bukti ${index + 1}`

  if (current?.failed) {
    return (
      <div className="flex min-h-40 items-center justify-center rounded-xl bg-slate-100 p-4 text-center ring-1 ring-slate-300">
        {label} tidak bisa dimuat.
      </div>
    )
  }

  if (!current?.url) {
    return (
      <div role="status" className="flex min-h-40 items-center justify-center gap-2 rounded-xl bg-slate-100 ring-1 ring-slate-300">
        <SpinnerIcon className="h-6 w-6 text-blue-700" />
        <span>Memuat {label.toLowerCase()}…</span>
      </div>
    )
  }

  return (
    <a
      href={current.url}
      target="_blank"
      rel="noreferrer"
      className="block overflow-hidden rounded-xl ring-1 ring-slate-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"
    >
      <img src={current.url} alt={`${label} dari pelapor`} className="max-h-[32rem] w-full bg-slate-100 object-contain" />
      <span className="block bg-white px-3 py-2 text-sm font-semibold text-blue-800">{label} · buka ukuran penuh</span>
    </a>
  )
}
