import { Link } from 'react-router'
import { ButtonLink } from './Button'
import { AlertTriangleIcon } from './icons'

/**
 * Entry point to the emergency guide (/darurat).
 * `prominent` is used on high-risk results: a red box near the top of the page.
 */
export default function EmergencyLink({ prominent = false }) {
  if (prominent) {
    return (
      <section aria-labelledby="emergency-title" className="flex flex-col gap-3 rounded-xl border-2 border-risk-high bg-red-50 p-4">
        <div className="flex items-start gap-3">
          <AlertTriangleIcon className="mt-0.5 h-7 w-7 shrink-0 text-risk-high" />
          <div>
            <h2 id="emergency-title" className="text-xl font-bold text-red-950">
              Sudah terlanjur transfer atau memberi kode OTP?
            </h2>
            <p className="mt-1 text-lg text-red-950">Segera hubungi bank Anda. Lihat langkah-langkahnya di sini.</p>
          </div>
        </div>
        <ButtonLink to="/darurat" variant="danger" className="sm:self-start">
          Buka panduan darurat
        </ButtonLink>
      </section>
    )
  }

  return (
    <p className="rounded-xl bg-white p-4 text-lg ring-1 ring-slate-200">
      Sudah terlanjur transfer?{' '}
      <Link
        to="/darurat"
        className="rounded font-semibold text-blue-800 underline underline-offset-2 hover:text-blue-950 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300"
      >
        Lihat panduan darurat
      </Link>
    </p>
  )
}
