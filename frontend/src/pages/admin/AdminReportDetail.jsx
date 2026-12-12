import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Button, ButtonLink } from '../../components/Button'
import ErrorMessage from '../../components/ErrorMessage'
import EvidenceImage from '../../components/EvidenceImage'
import LoadingState from '../../components/LoadingState'
import StatusBadge from '../../components/StatusBadge'
import { ArrowLeftIcon } from '../../components/icons'
import useApiData from '../../hooks/useApiData'
import useDocumentTitle from '../../hooks/useDocumentTitle'
import { approveReport, getAdminReport, rejectReport } from '../../lib/api'
import { formatDateTime } from '../../lib/format'

function Row({ label, children }) {
  return (
    <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-3">
      <dt className="font-semibold text-slate-700 sm:w-40 sm:shrink-0">{label}</dt>
      <dd className="min-w-0 break-words">{children}</dd>
    </div>
  )
}

function ReviewActions({ report, onReviewed }) {
  const [mode, setMode] = useState('idle') // idle | confirm-approve | reject
  const [reason, setReason] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function run(action) {
    setBusy(true)
    setError(null)
    try {
      onReviewed(await action())
    } catch (err) {
      setError(err.errors?.reason?.[0] || err.errors?.status?.[0] || err.message)
    } finally {
      setBusy(false)
    }
  }

  function submitReject(event) {
    event.preventDefault()
    if (reason.trim().length < 5) {
      setError('Tuliskan alasan penolakan (minimal 5 karakter).')
      return
    }
    run(() => rejectReport(report.id, reason.trim()))
  }

  return (
    <section aria-labelledby="review-heading" className="flex flex-col gap-4 rounded-xl bg-white p-4 ring-2 ring-blue-200 sm:p-5">
      <h2 id="review-heading" className="text-xl font-bold">
        Keputusan
      </h2>
      <p>
        Setujui hanya jika bukti jelas menunjukkan penipuan. Setelah disetujui, setiap orang yang mengecek{' '}
        <strong>{report.entity.display}</strong> akan langsung melihat <strong>Risiko Tinggi</strong>. Keputusan tidak
        bisa diubah.
      </p>

      {error && (
        <p role="alert" className="rounded-lg bg-red-50 p-3 font-semibold text-red-900 ring-1 ring-red-300">
          {error}
        </p>
      )}

      {mode === 'idle' && (
        <div className="flex flex-col gap-3 sm:flex-row">
          <Button onClick={() => setMode('confirm-approve')} variant="success">
            ✅ Setujui
          </Button>
          <Button variant="secondary" onClick={() => setMode('reject')}>
            ✖️ Tolak
          </Button>
        </div>
      )}

      {mode === 'confirm-approve' && (
        <div className="flex flex-col gap-3 rounded-lg bg-green-50 p-4 ring-1 ring-green-300">
          <p className="font-semibold">Yakin menyetujui laporan ini?</p>
          <div className="flex flex-col gap-3 sm:flex-row">
            <Button disabled={busy} onClick={() => run(() => approveReport(report.id))} variant="success">
              {busy ? 'Menyimpan…' : 'Ya, setujui'}
            </Button>
            <Button variant="secondary" disabled={busy} onClick={() => setMode('idle')}>
              Batal
            </Button>
          </div>
        </div>
      )}

      {mode === 'reject' && (
        <form onSubmit={submitReject} noValidate className="flex flex-col gap-3">
          <label htmlFor="reason" className="text-lg font-semibold">
            Alasan penolakan
          </label>
          <p id="reason-help" className="text-slate-800">
            Alasan ini akan dilihat oleh pelapor. Tulis dengan sopan, misalnya &quot;Gambar bukti tidak terbaca&quot;.
          </p>
          <textarea
            id="reason"
            value={reason}
            onChange={(e) => {
              setReason(e.target.value)
              setError(null)
            }}
            rows={3}
            maxLength={500}
            aria-describedby="reason-help"
            className="w-full rounded-xl border-2 border-slate-400 bg-white px-4 py-3 text-lg focus:border-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200"
          />
          <div className="flex flex-col gap-3 sm:flex-row">
            <Button type="submit" disabled={busy} variant="dark">
              {busy ? 'Menyimpan…' : 'Tolak laporan'}
            </Button>
            <Button variant="secondary" disabled={busy} onClick={() => setMode('idle')}>
              Batal
            </Button>
          </div>
        </form>
      )}
    </section>
  )
}

export default function AdminReportDetail() {
  const { id } = useParams()
  useDocumentTitle(`Admin · Laporan #${id}`)
  const { status, data: report, error, reload, setData } = useApiData(id, () => getAdminReport(id))

  const back = (
    <Link to="/admin" className="inline-flex min-h-11 items-center gap-2 self-start rounded-lg font-semibold text-blue-800 hover:underline focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300">
      <ArrowLeftIcon className="h-5 w-5" />
      Kembali ke daftar
    </Link>
  )

  if (status === 'loading') return <LoadingState message="Memuat laporan…" />
  if (status === 'error') {
    return (
      <div className="flex flex-col gap-4">
        {back}
        <ErrorMessage title="Laporan belum bisa dimuat" message={error?.message} onRetry={error?.status === 404 ? undefined : reload} />
      </div>
    )
  }

  const { entity } = report

  return (
    <div className="flex flex-col gap-6">
      {back}

      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="font-semibold text-slate-700">
            Laporan #{report.id} · {entity.type_label}
            {entity.bank_name ? ` · ${entity.bank_name}` : ''}
          </p>
          <h1 className="break-all text-3xl font-bold">{entity.display}</h1>
        </div>
        <StatusBadge status={report.status} label={report.status_label} />
      </div>

      <dl className="flex flex-col gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:p-5">
        <Row label="Modus">{report.modus_label}</Row>
        <Row label="Dikirim">{formatDateTime(report.created_at)}</Row>
        <Row label="Pelapor">
          {report.reporter.name} ({report.reporter.email})
          <span className="block text-sm text-slate-700">Hanya terlihat oleh admin, tidak pernah ditampilkan ke publik.</span>
        </Row>
        {entity.domain && entity.domain !== entity.value && <Row label="Alamat situs">{entity.domain}</Row>}
        <Row label="Semua laporan data ini">
          {entity.verified_report_count} terverifikasi · {entity.pending_report_count ?? 0} menunggu ·{' '}
          {entity.rejected_report_count ?? 0} ditolak
        </Row>
        {report.reviewed_at && (
          <Row label="Diperiksa">
            {formatDateTime(report.reviewed_at)}
            {report.reviewer ? ` oleh ${report.reviewer.name}` : ''}
          </Row>
        )}
        {report.status === 'rejected' && report.rejection_reason && <Row label="Alasan ditolak">{report.rejection_reason}</Row>}
      </dl>

      <section aria-labelledby="desc-heading" className="flex flex-col gap-2">
        <h2 id="desc-heading" className="text-xl font-bold">
          Cerita pelapor
        </h2>
        <p className="whitespace-pre-line rounded-xl bg-white p-4 text-lg ring-1 ring-slate-200">{report.description}</p>
      </section>

      <section aria-labelledby="evidence-heading" className="flex flex-col gap-3">
        <h2 id="evidence-heading" className="text-xl font-bold">
          Bukti tangkapan layar ({report.evidences.length})
        </h2>
        {report.evidences.length === 0 ? (
          <p className="rounded-xl bg-white p-4 ring-1 ring-slate-200">Laporan ini tidak memiliki bukti.</p>
        ) : (
          <div className="grid gap-3 sm:grid-cols-2">
            {report.evidences.map((evidence, index) => (
              <EvidenceImage key={evidence.id} evidenceId={evidence.id} index={index} />
            ))}
          </div>
        )}
      </section>

      {report.status === 'pending' ? (
        <ReviewActions report={report} onReviewed={setData} />
      ) : (
        <div role="status" className="flex flex-col items-start gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200">
          <p className="text-lg font-semibold">
            {report.status === 'approved'
              ? 'Laporan ini sudah disetujui. Pengecekan berikutnya untuk data ini akan berisiko tinggi.'
              : 'Laporan ini sudah ditolak dan tidak memengaruhi hasil pengecekan.'}
          </p>
          <ButtonLink to="/admin">Periksa laporan berikutnya</ButtonLink>
        </div>
      )}
    </div>
  )
}
