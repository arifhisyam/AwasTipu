import { useLocation, useParams } from 'react-router'
import { ButtonLink } from '../components/Button'
import EmergencyLink from '../components/EmergencyLink'
import ErrorMessage from '../components/ErrorMessage'
import FoundItems from '../components/FoundItems'
import { ArrowLeftIcon } from '../components/icons'
import LoadingState from '../components/LoadingState'
import RiskCard from '../components/RiskCard'
import useCheckResult from '../hooks/useCheckResult'
import useDocumentTitle from '../hooks/useDocumentTitle'

function Section({ id, title, children }) {
  return (
    <section aria-labelledby={id} className="flex flex-col gap-3">
      <h2 id={id} className="text-2xl font-bold">
        {title}
      </h2>
      {children}
    </section>
  )
}

export default function Hasil() {
  const { id } = useParams()
  const location = useLocation()
  const { status, result, error, reload } = useCheckResult(id, location.state?.result)
  useDocumentTitle(result ? result.risk_label : 'Hasil pengecekan')

  if (status === 'loading') {
    return <LoadingState message="Memuat hasil pengecekan…" />
  }

  if (status === 'error') {
    const notFound = error?.status === 404
    return (
      <div className="flex flex-col gap-4">
        <ErrorMessage
          title={notFound ? 'Hasil tidak ditemukan' : 'Hasil belum bisa dimuat'}
          message={
            notFound ? 'Link hasil ini salah atau sudah tidak berlaku. Silakan cek ulang pesan Anda.' : error?.message
          }
          onRetry={notFound ? undefined : reload}
        />
        <ButtonLink to="/" variant="secondary" className="sm:self-start">
          <ArrowLeftIcon className="h-5 w-5" />
          Cek pesan
        </ButtonLink>
      </div>
    )
  }

  return (
    <div className="flex flex-col gap-8">
      <div className="flex flex-col gap-2">
        <h1 className="text-2xl font-bold">Hasil pengecekan</h1>
        <RiskCard level={result.risk_level} label={result.risk_label} sourceLabel={result.source_label} />
      </div>

      {result.risk_level === 'high' && <EmergencyLink prominent />}

      <Section id="advice-title" title="Yang sebaiknya Anda lakukan">
        <ol className="flex flex-col gap-2">
          {result.advice.map((item, index) => (
            <li key={item} className="flex gap-3 rounded-xl bg-white p-4 text-lg ring-1 ring-slate-200">
              <span
                aria-hidden="true"
                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-700 font-bold text-white"
              >
                {index + 1}
              </span>
              <span>{item}</span>
            </li>
          ))}
        </ol>
      </Section>

      <Section id="reasons-title" title="Alasannya">
        <ul className="flex list-disc flex-col gap-2 pl-6 text-lg">
          {result.reasons.map((reason) => (
            <li key={reason}>{reason}</li>
          ))}
        </ul>
        {result.signals?.length > 0 && (
          <div>
            <p className="font-semibold">Tanda mencurigakan yang terlihat:</p>
            <ul className="mt-2 flex flex-wrap gap-2">
              {result.signals.map((signal) => (
                <li key={signal} className="rounded-full bg-amber-100 px-3 py-1 font-medium text-amber-950 ring-1 ring-amber-300">
                  {signal}
                </li>
              ))}
            </ul>
          </div>
        )}
      </Section>

      <Section id="found-title" title="Yang kami temukan di pesan">
        <FoundItems entities={result.entities} />
      </Section>

      <details className="rounded-xl bg-white p-4 ring-1 ring-slate-200">
        <summary className="cursor-pointer text-lg font-semibold">Lihat pesan yang dicek</summary>
        <p className="mt-3 whitespace-pre-wrap break-words text-slate-800">{result.input_text}</p>
      </details>

      <section aria-labelledby="report-title" className="flex flex-col gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200">
        <h2 id="report-title" className="text-xl font-bold">
          Tahu ini penipuan?
        </h2>
        <p className="text-lg">Laporkan agar orang lain yang mengecek nomor atau link yang sama lebih waspada.</p>
        <ButtonLink to="/lapor" state={{ entities: result.entities, checkId: result.id }} className="sm:self-start">
          Laporkan
        </ButtonLink>
      </section>

      {result.risk_level !== 'high' && <EmergencyLink />}

      <ButtonLink to="/" variant="secondary" className="sm:self-start">
        Cek pesan lain
      </ButtonLink>
    </div>
  )
}
