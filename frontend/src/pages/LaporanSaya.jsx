import { useEffect, useState } from 'react'
import { Button, ButtonLink } from '../components/Button'
import ErrorMessage from '../components/ErrorMessage'
import LoadingState from '../components/LoadingState'
import StatusBadge from '../components/StatusBadge'
import useDocumentTitle from '../hooks/useDocumentTitle'
import { getMyReports } from '../lib/api'
import { formatDate } from '../lib/format'


export default function LaporanSaya() {
  useDocumentTitle('Laporan saya')
  const [attempt, setAttempt] = useState(0)
  const [state, setState] = useState({ attempt: -1, status: 'loading', reports: [], error: null })

  useEffect(() => {
    let cancelled = false
    getMyReports()
      .then((reports) => !cancelled && setState({ attempt, status: 'ready', reports, error: null }))
      .catch((error) => !cancelled && setState({ attempt, status: 'error', reports: [], error }))
    return () => {
      cancelled = true
    }
  }, [attempt])

  const status = state.attempt === attempt ? state.status : 'loading'

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 className="text-3xl font-bold">Laporan saya</h1>
        <ButtonLink to="/lapor" variant="secondary">
          + Buat laporan
        </ButtonLink>
      </div>

      {status === 'loading' && <LoadingState message="Memuat laporan…" />}

      {status === 'error' && (
        <ErrorMessage title="Laporan belum bisa dimuat" message={state.error?.message} onRetry={() => setAttempt((n) => n + 1)} />
      )}

      {status === 'ready' && state.reports.length === 0 && (
        <div className="flex flex-col items-start gap-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
          <p className="text-lg">Anda belum pernah mengirim laporan.</p>
          <ButtonLink to="/lapor">Laporkan penipuan</ButtonLink>
        </div>
      )}

      {status === 'ready' && state.reports.length > 0 && (
        <ul className="flex flex-col gap-3">
          {state.reports.map((report) => (
            <li key={report.id} className="flex flex-col gap-2 rounded-xl bg-white p-4 ring-1 ring-slate-200">
              <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                  <p className="text-sm font-semibold text-slate-700">
                    {report.entity.type_label}
                    {report.entity.bank_name ? ` · ${report.entity.bank_name}` : ''}
                  </p>
                  <p className="break-all text-lg font-semibold">{report.entity.display}</p>
                </div>
                <StatusBadge status={report.status} label={report.status_label} />
              </div>
              <p className="text-slate-800">
                {report.modus_label} · dikirim {formatDate(report.created_at)} · {report.evidence_count} bukti
              </p>
              {report.status === 'rejected' && report.rejection_reason && (
                <p className="rounded-lg bg-slate-100 p-3">
                  <span className="font-semibold">Alasan ditolak:</span> {report.rejection_reason}
                </p>
              )}
            </li>
          ))}
        </ul>
      )}

      {status === 'ready' && state.reports.length > 0 && (
        <Button variant="secondary" onClick={() => setAttempt((n) => n + 1)} className="sm:self-start">
          Muat ulang
        </Button>
      )}
    </div>
  )
}
