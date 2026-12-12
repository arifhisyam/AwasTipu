import { Link, useSearchParams } from 'react-router'
import { Button } from '../../components/Button'
import ErrorMessage from '../../components/ErrorMessage'
import LoadingState from '../../components/LoadingState'
import StatusBadge from '../../components/StatusBadge'
import useApiData from '../../hooks/useApiData'
import useDocumentTitle from '../../hooks/useDocumentTitle'
import { getAdminReports, getAdminStats } from '../../lib/api'
import { formatDateTime, formatNumber } from '../../lib/format'

const TABS = [
  { status: 'pending', label: 'Menunggu', statKey: 'pending' },
  { status: 'approved', label: 'Disetujui', statKey: 'approved' },
  { status: 'rejected', label: 'Ditolak', statKey: 'rejected' },
]

const EMPTY_TEXT = {
  pending: 'Tidak ada laporan yang menunggu. Semua sudah diperiksa. 🎉',
  approved: 'Belum ada laporan yang disetujui.',
  rejected: 'Belum ada laporan yang ditolak.',
}

function StatCard({ label, value, tone = 'default' }) {
  const tones = {
    default: 'bg-white ring-slate-200',
    pending: 'bg-amber-50 ring-amber-300',
    high: 'bg-red-50 ring-red-300',
  }

  return (
    <div className={`rounded-xl p-4 ring-1 ${tones[tone]}`}>
      <p className="text-sm font-semibold text-slate-800">{label}</p>
      <p className="mt-1 text-3xl font-bold">{formatNumber(value)}</p>
    </div>
  )
}

function Stats() {
  const { status, data: stats, error, reload } = useApiData('stats', getAdminStats)

  if (status === 'loading') return <LoadingState message="Memuat statistik…" />
  if (status === 'error') return <ErrorMessage title="Statistik belum bisa dimuat" message={error?.message} onRetry={reload} />

  const highChecks = stats.checks.by_risk.find((r) => r.level === 'high')?.total ?? 0

  return (
    <section aria-labelledby="stats-heading" className="flex flex-col gap-3">
      <h2 id="stats-heading" className="text-xl font-bold">
        Ringkasan
      </h2>
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <StatCard label="Menunggu diperiksa" value={stats.reports.pending} tone="pending" />
        <StatCard label="Nomor/rekening/link terverifikasi" value={stats.verified_entities} />
        <StatCard label="Total pengecekan" value={stats.checks.total} />
        <StatCard label="Pengecekan risiko tinggi" value={highChecks} tone="high" />
      </div>
      <p className="text-slate-800">
        Hari ini ada {formatNumber(stats.checks.today)} pengecekan. Laporan disetujui per modus:{' '}
        {stats.approved_by_modus.map((m) => `${m.label} ${formatNumber(m.total)}`).join(' · ')}.
      </p>
    </section>
  )
}

export default function AdminDashboard() {
  useDocumentTitle('Admin · Verifikasi laporan')
  const [params, setParams] = useSearchParams()
  const status = TABS.some((t) => t.status === params.get('status')) ? params.get('status') : 'pending'
  const page = Math.max(1, Number(params.get('page')) || 1)

  const list = useApiData(`${status}:${page}`, () => getAdminReports(status, page))
  const reports = list.data?.data ?? []
  const meta = list.data?.meta

  const goTo = (next) => setParams({ status: next.status ?? status, page: String(next.page ?? 1) })

  return (
    <div className="flex flex-col gap-8">
      <h1 className="text-3xl font-bold">Verifikasi laporan</h1>

      <Stats />

      <section aria-labelledby="queue-heading" className="flex flex-col gap-4">
        <h2 id="queue-heading" className="text-xl font-bold">
          Daftar laporan
        </h2>

        <div role="tablist" aria-label="Status laporan" className="flex gap-2 overflow-x-auto">
          {TABS.map((tab) => (
            <button
              key={tab.status}
              type="button"
              role="tab"
              aria-selected={tab.status === status}
              onClick={() => goTo({ status: tab.status })}
              className={`min-h-11 shrink-0 rounded-lg px-4 py-2 font-semibold ring-1 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300 ${
                tab.status === status ? 'bg-blue-700 text-white ring-blue-700' : 'bg-white text-slate-900 ring-slate-300 hover:bg-slate-100'
              }`}
            >
              {tab.label}
            </button>
          ))}
        </div>

        {list.status === 'loading' && <LoadingState message="Memuat laporan…" />}

        {list.status === 'error' && (
          <ErrorMessage title="Laporan belum bisa dimuat" message={list.error?.message} onRetry={list.reload} />
        )}

        {list.status === 'ready' && reports.length === 0 && (
          <p className="rounded-xl bg-white p-5 text-lg ring-1 ring-slate-200">{EMPTY_TEXT[status]}</p>
        )}

        {list.status === 'ready' && reports.length > 0 && (
          <ul className="flex flex-col gap-3">
            {reports.map((report) => (
              <li key={report.id}>
                <Link
                  to={`/admin/laporan/${report.id}`}
                  className="flex flex-col gap-2 rounded-xl bg-white p-4 ring-1 ring-slate-200 hover:ring-blue-400 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"
                >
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
                  <p className="line-clamp-2 text-slate-800">{report.description}</p>
                  <p className="text-sm text-slate-700">
                    {report.modus_label} · {report.evidence_count} bukti · dikirim {formatDateTime(report.created_at)}
                    {report.entity.verified_report_count > 0 && ` · sudah ${report.entity.verified_report_count} laporan terverifikasi`}
                  </p>
                  <span className="font-semibold text-blue-800">Periksa laporan →</span>
                </Link>
              </li>
            ))}
          </ul>
        )}

        {meta && meta.last_page > 1 && (
          <nav aria-label="Halaman daftar laporan" className="flex items-center justify-between gap-3">
            <Button variant="secondary" disabled={page <= 1} onClick={() => goTo({ page: page - 1 })}>
              ← Sebelumnya
            </Button>
            <span className="font-semibold">
              {meta.current_page} / {meta.last_page}
            </span>
            <Button variant="secondary" disabled={page >= meta.last_page} onClick={() => goTo({ page: page + 1 })}>
              Berikutnya →
            </Button>
          </nav>
        )}
      </section>
    </div>
  )
}
